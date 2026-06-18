<?php
/**
 * cart.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für den Warenkorb. Der Warenkorb wird in der Session als
 * Array [produkt_id => menge] gehalten und funktioniert auch ohne Login.
 * Aktionen: add | remove | update | get
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'get';
$data = Validator::post();
$_SESSION['cart'] = $_SESSION['cart'] ?? [];

/**
 * Baut aus dem Session-Warenkorb eine vollständige Liste mit Produktdaten,
 * Zeilensumme, Gesamtsumme und Gesamtanzahl auf.
 */
function cartItems(): array {
    $items = [];
    $total = 0;
    foreach ($_SESSION['cart'] as $productId => $qty) {
        $product = Product::find((int)$productId);
        if (!$product) continue; // z. B. zwischenzeitlich gelöschtes Produkt überspringen
        $lineTotal = (float)$product['price'] * (int)$qty;
        $items[] = ['product' => $product, 'quantity' => (int)$qty, 'lineTotal' => $lineTotal];
        $total += $lineTotal;
    }
    return ['items' => $items, 'total' => round($total, 2), 'count' => array_sum($_SESSION['cart'])];
}

try {
    // Produkt hinzufügen (Menge +1). Wird per AJAX ohne Reload aufgerufen.
    if ($action === 'add') {
        $productId = (int)($data['product_id'] ?? 0);
        if (!Product::find($productId)) Response::error('Produkt nicht gefunden.', 404);
        $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
        Response::json(true, cartItems());
    }

    // Produkt komplett aus dem Warenkorb entfernen.
    if ($action === 'remove') {
        unset($_SESSION['cart'][(int)($data['product_id'] ?? 0)]);
        Response::json(true, cartItems());
    }

    // Menge eines Produkts setzen (0 = entfernen).
    if ($action === 'update') {
        $productId = (int)($data['product_id'] ?? 0);
        $qty = max(0, (int)($data['quantity'] ?? 0));
        if ($qty === 0) unset($_SESSION['cart'][$productId]);
        else $_SESSION['cart'][$productId] = $qty;
        Response::json(true, cartItems());
    }

    // Aktuellen Warenkorb-Inhalt zurückgeben.
    if ($action === 'get') {
        Response::json(true, cartItems());
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
