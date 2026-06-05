<?php
require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$db = Database::getConnection();
Auth::requireAdmin();

try {
    if ($action === 'products') {
        $rows = $db->query('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll();
        Response::json(true, ['products' => $rows]);
    }

    if ($action === 'saveProduct') {
        $id = (int)($_POST['id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $rating = (float)($_POST['rating'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        if (!$categoryId || $name === '' || $description === '' || $price <= 0) Response::error('Produktdaten sind unvollständig.');

        $imagePath = $_POST['old_image'] ?? 'default-product.svg';
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
            $mime = mime_content_type($_FILES['image']['tmp_name']);
            if (!isset($allowed[$mime])) Response::error('Nur JPG, PNG, WEBP oder SVG erlaubt.');
            $imagePath = uniqid('product_', true) . '.' . $allowed[$mime];
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../productpictures/' . $imagePath);
        }

        if ($id > 0) {
            $stmt = $db->prepare('UPDATE products SET category_id=?, name=?, description=?, rating=?, price=?, image_path=? WHERE id=?');
            $stmt->execute([$categoryId, $name, $description, $rating, $price, $imagePath, $id]);
        } else {
            $stmt = $db->prepare('INSERT INTO products (category_id, name, description, rating, price, image_path) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $rating, $price, $imagePath]);
        }
        Response::json(true, ['message' => 'Produkt gespeichert.']);
    }

    if ($action === 'deleteProduct') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([(int)$data['id']]);
        Response::json(true, ['message' => 'Produkt gelöscht/deaktiviert.']);
    }

    if ($action === 'customers') {
        $rows = $db->query('SELECT id, firstname, lastname, email, username, is_active, created_at FROM users WHERE role = "customer" ORDER BY lastname')->fetchAll();
        Response::json(true, ['customers' => $rows]);
    }

    if ($action === 'setCustomerActive') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE users SET is_active = ? WHERE id = ? AND role = "customer"');
        $stmt->execute([(int)$data['is_active'], (int)$data['id']]);
        Response::json(true, ['message' => 'Kundenstatus aktualisiert.']);
    }

    if ($action === 'orders') {
        $rows = $db->query('SELECT o.*, CONCAT(u.firstname, " ", u.lastname) AS customer_name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.order_date DESC')->fetchAll();
        Response::json(true, ['orders' => $rows]);
    }

    if ($action === 'setOrderStatus') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$data['status'], (int)$data['id']]);
        Response::json(true, ['message' => 'Bestellstatus geändert.']);
    }

    if ($action === 'removeOrderItem') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE order_items SET is_visible = 0 WHERE id = ?');
        $stmt->execute([(int)$data['id']]);
        Response::json(true, ['message' => 'Produkt aus Bestellung entfernt.']);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
