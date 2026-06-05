<?php
require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$data = Validator::post();
$user = Auth::requireLogin();
$db = Database::getConnection();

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
    if ($action === 'checkout') {
        $cart = currentCartTotal();
        if (!$cart['items']) Response::error('Der Warenkorb ist leer.');
        $paymentId = (int)($data['payment_method_id'] ?? 0);
        $voucherCode = strtoupper(trim($data['voucher_code'] ?? ''));
        $voucherId = null;
        $total = $cart['total'];

        if ($paymentId <= 0 && $voucherCode === '') Response::error('Bitte Zahlungsmethode oder Gutschein auswählen.');

        $db->beginTransaction();
        if ($voucherCode !== '') {
            $stmt = $db->prepare('SELECT * FROM vouchers WHERE code = ? FOR UPDATE');
            $stmt->execute([$voucherCode]);
            $voucher = $stmt->fetch();
            if (!$voucher) Response::error('Gutschein wurde nicht gefunden.');
            if ($voucher['valid_until'] < date('Y-m-d') || (float)$voucher['remaining_value'] <= 0) Response::error('Gutschein ist ungültig oder abgelaufen.');
            $voucherId = (int)$voucher['id'];
            $used = min($total, (float)$voucher['remaining_value']);
            $total -= $used;
            $newRemaining = (float)$voucher['remaining_value'] - $used;
            $stmt = $db->prepare('UPDATE vouchers SET remaining_value = ? WHERE id = ?');
            $stmt->execute([$newRemaining, $voucherId]);
        }

        if ($paymentId > 0) {
            $stmt = $db->prepare('SELECT id FROM payment_methods WHERE id = ? AND user_id = ?');
            $stmt->execute([$paymentId, $user['id']]);
            if (!$stmt->fetch()) Response::error('Zahlungsmethode ist ungültig.');
        } else {
            $paymentId = null;
        }

        $stmt = $db->prepare('INSERT INTO orders (user_id, total_amount, voucher_id, payment_method_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $total, $voucherId, $paymentId]);
        $orderId = (int)$db->lastInsertId();

        $stmt = $db->prepare('INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity) VALUES (?, ?, ?, ?, ?)');
        foreach ($cart['items'] as $item) {
            $p = $item['product'];
            $stmt->execute([$orderId, $p['id'], $p['name'], $p['price'], $item['quantity']]);
        }
        $_SESSION['cart'] = [];
        $db->commit();
        Response::json(true, ['message' => 'Bestellung wurde gespeichert.', 'orderId' => $orderId]);
    }

    if ($action === 'myOrders') {
        $stmt = $db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY order_date ASC');
        $stmt->execute([$user['id']]);
        Response::json(true, ['orders' => $stmt->fetchAll()]);
    }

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

    if ($action === 'invoice') {
        $orderId = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT o.*, u.firstname, u.lastname, u.address, u.zip, u.city FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.user_id = ?');
        $stmt->execute([$orderId, $user['id']]);
        $order = $stmt->fetch();
        if (!$order) Response::error('Rechnung nicht gefunden.', 404);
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
