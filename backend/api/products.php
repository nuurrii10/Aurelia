<?php
require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'categories') {
        $db = Database::getConnection();
        $rows = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
        Response::json(true, ['categories' => $rows]);
    }

    if ($action === 'list') {
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $search = trim($_GET['search'] ?? '');
        Response::json(true, ['products' => Product::all($categoryId, $search)]);
    }

    if ($action === 'detail') {
        $product = Product::find((int)($_GET['id'] ?? 0));
        if (!$product) Response::error('Produkt nicht gefunden.', 404);
        Response::json(true, ['product' => $product]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
