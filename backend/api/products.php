<?php
/**
 * products.php
 * ----------------------------------------------------------------------------
 * Öffentlicher API-Endpunkt für die Produktanzeige (kein Login nötig):
 *  - categories : alle Kategorien
 *  - list       : Produkte, optional nach Kategorie gefiltert und/oder gesucht
 *  - detail     : Einzelprodukt nach id
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'list';

try {
    // Alle Kategorien für die Auswahlbox liefern.
    if ($action === 'categories') {
        $db = Database::getConnection();
        $rows = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
        Response::json(true, ['categories' => $rows]);
    }

    // Produktliste: category_id und search sind optional.
    // Wird auch von der Live-Suche (Continuous Search) genutzt.
    if ($action === 'list') {
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $search = trim($_GET['search'] ?? '');
        Response::json(true, ['products' => Product::all($categoryId, $search)]);
    }

    // Einzelnes Produkt für die Detailseite.
    if ($action === 'detail') {
        $product = Product::find((int)($_GET['id'] ?? 0));
        if (!$product) Response::error('Produkt nicht gefunden.', 404);
        Response::json(true, ['product' => $product]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
