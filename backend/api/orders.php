<?php
/**
 * orders.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für Bestellungen des eingeloggten Kunden:
 *  - checkout : Warenkorb in eine Bestellung umwandeln (inkl. Gutschein)
 *  - myOrders : eigene Bestellungen auflisten
 *  - details  : eine eigene Bestellung mit Positionen ansehen
 *  - invoice  : Rechnung (mit Rechnungsnummer) erzeugen/abrufen
 *
 * Alle Aktionen erfordern einen Login.
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$data = Validator::post();
$user = Auth::requireLogin();
$db = Database::getConnection();

/**
 * Liefert den aktuellen Warenkorb mit Produktdaten und Gesamtsumme.
 */
function currentCartTotal(): array {
    $items = [];
    $total = 0;
    foreach ($_SESSION['cart'] ?? [] as $productId => $qty) {
        $product = Product::find((int)$productId);
        if (!$product) continue;
        $lineTotal = (float)$product['price'] * (int)$qty;
        $items[] = ['product' => $product, 'quantity' => (int)$qty, 'lineTotal' => $lineTotal];
        $total += $lineTotal;
    }
    return ['items' => $items, 'total' => round($total, 2)];
}

try {
    // ------------------------------------------------------------------
    // Checkout: erzeugt aus dem Warenkorb eine Bestellung.
    // Zahlung per hinterlegter Zahlungsmethode und/oder Gutschein.
    // ------------------------------------------------------------------
    if ($action === 'checkout') {
        $cart = currentCartTotal();
        if (!$cart['items']) Response::error('Der Warenkorb ist leer.');

        $paymentId = (int)($data['payment_method_id'] ?? 0);
        $voucherCode = strtoupper(trim($data['voucher_code'] ?? ''));
        $voucherId = null;
        $total = $cart['total'];

        // Es muss mindestens eine Zahlungsart ODER ein Gutschein gewählt sein.
        if ($paymentId <= 0 && $voucherCode === '') {
            Response::error('Bitte Zahlungsmethode oder Gutschein auswählen.');
        }

        $db->beginTransaction();

        // Gutschein einlösen (Restwert bleibt bei nur teilweiser Nutzung erhalten).
        if ($voucherCode !== '') {
            $stmt = $db->prepare('SELECT * FROM vouchers WHERE code = ? FOR UPDATE');
            $stmt->execute([$voucherCode]);
            $voucher = $stmt->fetch();
            if (!$voucher) Response::error('Gutschein wurde nicht gefunden.');
            if ($voucher['valid_until'] < date('Y-m-d') || (float)$voucher['remaining_value'] <= 0) {
                Response::error('Gutschein ist ungültig oder abgelaufen.');
            }
            $voucherId = (int)$voucher['id'];
            $used = min($total, (float)$voucher['remaining_value']); // höchstens den Bestellwert verbrauchen
            $total -= $used;
            $newRemaining = (float)$voucher['remaining_value'] - $used;
            $stmt = $db->prepare('UPDATE vouchers SET remaining_value = ? WHERE id = ?');
            $stmt->execute([$newRemaining, $voucherId]);
        }

        // Zahlungsmethode prüfen (muss dem aktuellen User gehören).
        if ($paymentId > 0) {
            $stmt = $db->prepare('SELECT id FROM payment_methods WHERE id = ? AND user_id = ?');
            $stmt->execute([$paymentId, $user['id']]);
            if (!$stmt->fetch()) Response::error('Zahlungsmethode ist ungültig.');
        } else {
            $paymentId = null;
        }

        // Deckt der Gutschein den Betrag NICHT vollständig, bleibt ein Restbetrag
        // offen. Dann muss zwingend eine Zahlungsmethode gewählt sein, sonst wäre
        // die Bestellung unbezahlt (vgl. Angabe 5c/5d). Andernfalls abbrechen,
        // Transaktion zurückrollen und die Produkte im Warenkorb belassen.
        if ($total > 0.005 && !$paymentId) {
            $db->rollBack();
            Response::error('Der Gutschein deckt den Betrag nicht vollständig ab (offen: '
                . number_format($total, 2, ',', '.') . ' €). Bitte zusätzlich eine Zahlungsmethode auswählen.');
        }

        // Bestellkopf speichern.
        $stmt = $db->prepare('INSERT INTO orders (user_id, total_amount, voucher_id, payment_method_id)
                              VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $total, $voucherId, $paymentId]);
        $orderId = (int)$db->lastInsertId();

        // Positionen speichern (Name/Preis werden mitgespeichert, damit die
        // Bestellung auch nach späterer Produktänderung korrekt bleibt).
        $stmt = $db->prepare('INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity)
                              VALUES (?, ?, ?, ?, ?)');
        foreach ($cart['items'] as $item) {
            $p = $item['product'];
            $stmt->execute([$orderId, $p['id'], $p['name'], $p['price'], $item['quantity']]);
        }

        $_SESSION['cart'] = []; // Warenkorb nach erfolgreicher Bestellung leeren
        $db->commit();
        Response::json(true, ['message' => 'Bestellung wurde gespeichert.', 'orderId' => $orderId]);
    }

    // ------------------------------------------------------------------
    // Eigene Bestellungen auflisten (nach Datum aufsteigend).
    // ------------------------------------------------------------------
    if ($action === 'myOrders') {
        $stmt = $db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY order_date ASC');
        $stmt->execute([$user['id']]);
        Response::json(true, ['orders' => $stmt->fetchAll()]);
    }

    // ------------------------------------------------------------------
    // Details einer eigenen Bestellung (nur sichtbare Positionen).
    // ------------------------------------------------------------------
    if ($action === 'details') {
        $orderId = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$orderId, $user['id']]);
        $order = $stmt->fetch();
        if (!$order) Response::error('Bestellung nicht gefunden.', 404);
        $stmt = $db->prepare('SELECT * FROM order_items WHERE order_id = ? AND is_visible = 1');
        $stmt->execute([$orderId]);
        Response::json(true, ['order' => $order, 'items' => $stmt->fetchAll()]);
    }

    // ------------------------------------------------------------------
    // Rechnung: erzeugt beim ersten Aufruf eine Rechnungsnummer und liefert
    // Bestellkopf + Anschrift + Positionen für die Druckansicht.
    // ------------------------------------------------------------------
    if ($action === 'invoice') {
        $orderId = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT o.*, u.firstname, u.lastname, u.address, u.zip, u.city
                              FROM orders o JOIN users u ON u.id = o.user_id
                              WHERE o.id = ? AND o.user_id = ?');
        $stmt->execute([$orderId, $user['id']]);
        $order = $stmt->fetch();
        if (!$order) Response::error('Rechnung nicht gefunden.', 404);

        // Rechnungsnummer nur einmal erzeugen und dauerhaft speichern.
        if (!$order['invoice_number']) {
            $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
            $stmt = $db->prepare('UPDATE orders SET invoice_number = ? WHERE id = ?');
            $stmt->execute([$invoice, $orderId]);
            $order['invoice_number'] = $invoice;
        }
        $stmt = $db->prepare('SELECT * FROM order_items WHERE order_id = ? AND is_visible = 1');
        $stmt->execute([$orderId]);
        Response::json(true, ['order' => $order, 'items' => $stmt->fetchAll()]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
