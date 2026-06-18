<?php
/**
 * admin.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für alle Administrator-Funktionen des Webshops:
 *  - Produkte auflisten / anlegen / bearbeiten / löschen
 *  - Kunden auflisten und aktiv/inaktiv schalten
 *  - Bestellungen auflisten, Details einsehen, Status ändern,
 *    einzelne Positionen aus einer Bestellung entfernen
 *
 * Alle Aktionen werden über den GET-Parameter ?action=... gesteuert.
 * Zugriff ist ausschließlich für eingeloggte Admins erlaubt (requireAdmin()).
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$db = Database::getConnection();

// Schützt ALLE folgenden Aktionen: nur Admins dürfen hier weitermachen.
Auth::requireAdmin();

try {
    // ------------------------------------------------------------------
    // Produkte für die Admin-Übersicht laden (inkl. inaktive Produkte).
    // ------------------------------------------------------------------
    if ($action === 'products') {
        $rows = $db->query('SELECT p.*, c.name AS category_name
                            FROM products p
                            JOIN categories c ON c.id = p.category_id
                            ORDER BY p.id DESC')->fetchAll();
        Response::json(true, ['products' => $rows]);
    }

    // ------------------------------------------------------------------
    // Produkt anlegen ODER bearbeiten.
    // Ist eine id > 0 vorhanden, wird ein vorhandenes Produkt aktualisiert,
    // sonst ein neues angelegt. Daten kommen als multipart/form-data, weil
    // optional ein Bild hochgeladen wird.
    // ------------------------------------------------------------------
    if ($action === 'saveProduct') {
        $id          = (int)($_POST['id'] ?? 0);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $rating      = (float)($_POST['rating'] ?? 0);
        $price       = (float)($_POST['price'] ?? 0);

        // Serverseitige Pflichtfeld-Prüfung.
        if (!$categoryId || $name === '' || $description === '' || $price <= 0) {
            Response::error('Produktdaten sind unvollständig.');
        }

        // Standardbild bzw. bisheriges Bild beibehalten, wenn kein neues kommt.
        $imagePath = $_POST['old_image'] ?? 'default-product.svg';
        if ($imagePath === '') {
            $imagePath = 'default-product.svg';
        }

        // Falls ein Bild hochgeladen wurde: Typ prüfen und sicher speichern.
        if (!empty($_FILES['image']['name'])) {
            $allowed = [
                'image/jpeg'    => 'jpg',
                'image/png'     => 'png',
                'image/webp'    => 'webp',
                'image/svg+xml' => 'svg'
            ];
            $mime = mime_content_type($_FILES['image']['tmp_name']);
            if (!isset($allowed[$mime])) {
                Response::error('Nur JPG, PNG, WEBP oder SVG erlaubt.');
            }
            // Eindeutiger Dateiname, damit nichts überschrieben wird.
            $imagePath = uniqid('product_', true) . '.' . $allowed[$mime];
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../productpictures/' . $imagePath);
        }

        if ($id > 0) {
            // UPDATE eines bestehenden Produkts.
            $stmt = $db->prepare('UPDATE products
                                  SET category_id=?, name=?, description=?, rating=?, price=?, image_path=?
                                  WHERE id=?');
            $stmt->execute([$categoryId, $name, $description, $rating, $price, $imagePath, $id]);
            Response::json(true, ['message' => 'Produkt aktualisiert.']);
        } else {
            // INSERT eines neuen Produkts.
            $stmt = $db->prepare('INSERT INTO products (category_id, name, description, rating, price, image_path)
                                  VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $rating, $price, $imagePath]);
            Response::json(true, ['message' => 'Produkt gespeichert.']);
        }
    }

    // ------------------------------------------------------------------
    // Produkt löschen (Soft-Delete: is_active = 0, damit alte Bestellungen
    // weiterhin gültig bleiben).
    // ------------------------------------------------------------------
    if ($action === 'deleteProduct') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([(int)$data['id']]);
        Response::json(true, ['message' => 'Produkt gelöscht/deaktiviert.']);
    }

    // ------------------------------------------------------------------
    // Alle Kunden auflisten (keine Admins).
    // ------------------------------------------------------------------
    if ($action === 'customers') {
        $rows = $db->query('SELECT id, firstname, lastname, email, username, is_active, created_at
                            FROM users
                            WHERE role = "customer"
                            ORDER BY lastname')->fetchAll();
        Response::json(true, ['customers' => $rows]);
    }

    // ------------------------------------------------------------------
    // Kunde aktiv/inaktiv schalten. Inaktive Kunden können sich nicht mehr
    // einloggen und nichts mehr bestellen.
    // ------------------------------------------------------------------
    if ($action === 'setCustomerActive') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE users SET is_active = ? WHERE id = ? AND role = "customer"');
        $stmt->execute([(int)$data['is_active'], (int)$data['id']]);
        Response::json(true, ['message' => 'Kundenstatus aktualisiert.']);
    }

    // ------------------------------------------------------------------
    // Alle Bestellungen auflisten (mit Kundenname für die Übersicht).
    // ------------------------------------------------------------------
    if ($action === 'orders') {
        $rows = $db->query('SELECT o.*, CONCAT(u.firstname, " ", u.lastname) AS customer_name
                            FROM orders o
                            JOIN users u ON u.id = o.user_id
                            ORDER BY o.order_date DESC')->fetchAll();
        Response::json(true, ['orders' => $rows]);
    }

    // ------------------------------------------------------------------
    // Detailansicht einer einzelnen Bestellung für den Admin:
    // Bestellkopf inkl. Kundenadresse + alle (sichtbaren) Positionen.
    // Wird für "Bestelldetails einsehen" und "Bestellung bearbeiten" genutzt.
    // ------------------------------------------------------------------
    if ($action === 'orderDetails') {
        $orderId = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare('SELECT o.*,
                                     CONCAT(u.firstname, " ", u.lastname) AS customer_name,
                                     u.address, u.zip, u.city, u.email
                              FROM orders o
                              JOIN users u ON u.id = o.user_id
                              WHERE o.id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            Response::error('Bestellung nicht gefunden.', 404);
        }
        // Nur sichtbare Positionen (entfernte Positionen haben is_visible = 0).
        $stmt = $db->prepare('SELECT * FROM order_items WHERE order_id = ? AND is_visible = 1');
        $stmt->execute([$orderId]);
        Response::json(true, ['order' => $order, 'items' => $stmt->fetchAll()]);
    }

    // ------------------------------------------------------------------
    // Bestellstatus ändern (offen / bezahlt / versendet / storniert).
    // ------------------------------------------------------------------
    if ($action === 'setOrderStatus') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$data['status'], (int)$data['id']]);
        Response::json(true, ['message' => 'Bestellstatus geändert.']);
    }

    // ------------------------------------------------------------------
    // Einzelne Position aus einer Bestellung entfernen (Soft-Delete:
    // is_visible = 0). Die Position ist danach auch für den Kunden
    // unsichtbar, bleibt aber für die Nachvollziehbarkeit in der DB.
    // ------------------------------------------------------------------
    if ($action === 'removeOrderItem') {
        $data = Validator::post();
        $stmt = $db->prepare('UPDATE order_items SET is_visible = 0 WHERE id = ?');
        $stmt->execute([(int)$data['id']]);
        Response::json(true, ['message' => 'Produkt aus Bestellung entfernt.']);
    }

    // Keine passende Aktion gefunden.
    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}