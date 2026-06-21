<?php

require_once __DIR__ . '/../logic/bootstrap.php';

/*
 * Sämtliche Funktionen in dieser Datei dürfen nur von
 * Administratoren ausgeführt werden.
 */
$action = $_GET['action'] ?? '';
$db = Database::getConnection();

Auth::requireAdmin();

try {
    /*
     * Liefert alle Produkte für die Verwaltungsansicht.
     * Auch deaktivierte Produkte werden angezeigt.
     */
    if ($action === 'products') {
        $sql = '
            SELECT
                p.*,
                c.name AS category_name
            FROM products p
            INNER JOIN categories c
                ON c.id = p.category_id
            ORDER BY p.id DESC
        ';

        $products = $db->query($sql)->fetchAll();

        Response::json(true, [
            'products' => $products
        ]);
    }

    /*
     * Erstellt ein neues Produkt oder aktualisiert ein vorhandenes.
     * Bei id > 0 wird ein UPDATE durchgeführt.
     */
    if ($action === 'saveProduct') {
        $id = (int)($_POST['id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $rating = (float)($_POST['rating'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);

        if (
            $categoryId <= 0 ||
            $name === '' ||
            $description === '' ||
            $price <= 0
        ) {
            Response::error(
                'Produktdaten sind unvollständig.'
            );
        }

        if ($rating < 0 || $rating > 5) {
            Response::error(
                'Die Bewertung muss zwischen 0 und 5 liegen.'
            );
        }

        /*
         * Wenn kein neues Bild gewählt wurde,
         * bleibt der bisherige Bildpfad erhalten.
         */
        $imagePath =
            trim($_POST['old_image'] ?? '')
            ?: 'default-product.svg';

        if (!empty($_FILES['image']['name'])) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                Response::error(
                    'Das Bild konnte nicht hochgeladen werden.'
                );
            }

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/svg+xml' => 'svg'
            ];

            $mimeType =
                mime_content_type($_FILES['image']['tmp_name']);

            if (!isset($allowedTypes[$mimeType])) {
                Response::error(
                    'Nur JPG, PNG, WEBP oder SVG sind erlaubt.'
                );
            }

            $imagePath =
                uniqid('product_', true) .
                '.' .
                $allowedTypes[$mimeType];

            $targetPath =
                __DIR__ .
                '/../productpictures/' .
                $imagePath;

            if (
                !move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $targetPath
                )
            ) {
                Response::error(
                    'Das Bild konnte nicht gespeichert werden.'
                );
            }
        }

        if ($id > 0) {
            $sql = '
                UPDATE products
                SET
                    category_id = ?,
                    name = ?,
                    description = ?,
                    rating = ?,
                    price = ?,
                    image_path = ?
                WHERE id = ?
            ';

            $statement = $db->prepare($sql);

            $statement->execute([
                $categoryId,
                $name,
                $description,
                $rating,
                $price,
                $imagePath,
                $id
            ]);

            Response::json(true, [
                'message' => 'Produkt wurde aktualisiert.',
                'id' => $id
            ]);
        }

        $sql = '
            INSERT INTO products
            (
                category_id,
                name,
                description,
                rating,
                price,
                image_path
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ';

        $statement = $db->prepare($sql);

        $statement->execute([
            $categoryId,
            $name,
            $description,
            $rating,
            $price,
            $imagePath
        ]);

        Response::json(true, [
            'message' => 'Produkt wurde angelegt.',
            'id' => (int)$db->lastInsertId()
        ]);
    }

    /*
     * Produkte werden nicht vollständig gelöscht.
     * Dadurch bleiben alte Bestellungen nachvollziehbar.
     */
    if ($action === 'deleteProduct') {
        $data = Validator::post();
        $productId = (int)($data['id'] ?? 0);

        if ($productId <= 0) {
            Response::error('Ungültige Produkt-ID.');
        }

        $statement = $db->prepare(
            'UPDATE products SET is_active = 0 WHERE id = ?'
        );

        $statement->execute([$productId]);

        Response::json(true, [
            'message' => 'Produkt wurde deaktiviert.'
        ]);
    }

    /*
     * Liefert alle registrierten Kunden.
     */
    if ($action === 'customers') {
        $sql = '
            SELECT
                id,
                firstname,
                lastname,
                email,
                username,
                is_active,
                created_at
            FROM users
            WHERE role = "customer"
            ORDER BY lastname, firstname
        ';

        $customers = $db->query($sql)->fetchAll();

        Response::json(true, [
            'customers' => $customers
        ]);
    }

    /*
     * Aktiviert oder deaktiviert einen Kunden.
     */
    if ($action === 'setCustomerActive') {
        $data = Validator::post();

        $customerId = (int)($data['id'] ?? 0);

        $isActive =
            (int)($data['is_active'] ?? 0) === 1
            ? 1
            : 0;

        if ($customerId <= 0) {
            Response::error('Ungültige Kunden-ID.');
        }

        $statement = $db->prepare(
            'UPDATE users
             SET is_active = ?
             WHERE id = ?
             AND role = "customer"'
        );

        $statement->execute([
            $isActive,
            $customerId
        ]);

        Response::json(true, [
            'message' => 'Kundenstatus wurde aktualisiert.'
        ]);
    }

    /*
     * Liefert alle Bestellungen oder nur die Bestellungen
     * eines bestimmten Kunden.
     */
    if ($action === 'orders') {
        $customerId =
            (int)($_GET['customer_id'] ?? 0);

        $baseSql = '
            SELECT
                o.*,
                u.id AS customer_id,
                CONCAT(
                    u.firstname,
                    " ",
                    u.lastname
                ) AS customer_name,
                u.email AS customer_email
            FROM orders o
            INNER JOIN users u
                ON u.id = o.user_id
        ';

        if ($customerId > 0) {
            $statement = $db->prepare(
                $baseSql .
                ' WHERE u.id = ?
                  ORDER BY o.order_date DESC'
            );

            $statement->execute([$customerId]);

            $orders = $statement->fetchAll();
        } else {
            $orders = $db->query(
                $baseSql .
                ' ORDER BY o.order_date DESC'
            )->fetchAll();
        }

        Response::json(true, [
            'orders' => $orders
        ]);
    }

    /*
     * Liefert die Daten einer Bestellung sowie
     * alle sichtbaren Bestellpositionen.
     */
    if ($action === 'orderDetails') {
        $orderId = (int)($_GET['id'] ?? 0);

        if ($orderId <= 0) {
            Response::error('Ungültige Bestell-ID.');
        }

        $sql = '
            SELECT
                o.*,
                u.id AS customer_id,
                u.firstname,
                u.lastname,
                u.email,
                u.address,
                u.zip,
                u.city
            FROM orders o
            INNER JOIN users u
                ON u.id = o.user_id
            WHERE o.id = ?
        ';

        $statement = $db->prepare($sql);
        $statement->execute([$orderId]);

        $order = $statement->fetch();

        if (!$order) {
            Response::error(
                'Bestellung wurde nicht gefunden.',
                404
            );
        }

        $sql = '
            SELECT
                id,
                order_id,
                product_id,
                product_name,
                product_price,
                quantity
            FROM order_items
            WHERE order_id = ?
            AND is_visible = 1
            ORDER BY id
        ';

        $statement = $db->prepare($sql);
        $statement->execute([$orderId]);

        $items = $statement->fetchAll();

        Response::json(true, [
            'order' => $order,
            'items' => $items
        ]);
    }

    /*
     * Ändert den Status einer Bestellung.
     * Nur gültige ENUM-Werte werden akzeptiert.
     */
    if ($action === 'setOrderStatus') {
        $data = Validator::post();

        $orderId = (int)($data['id'] ?? 0);
        $status = trim($data['status'] ?? '');

        $allowedStatuses = [
            'offen',
            'bezahlt',
            'versendet',
            'storniert'
        ];

        if (
            $orderId <= 0 ||
            !in_array(
                $status,
                $allowedStatuses,
                true
            )
        ) {
            Response::error(
                'Ungültige Bestellung oder ungültiger Status.'
            );
        }

        $statement = $db->prepare(
            'UPDATE orders
             SET status = ?
             WHERE id = ?'
        );

        $statement->execute([
            $status,
            $orderId
        ]);

        Response::json(true, [
            'message' => 'Bestellstatus wurde geändert.'
        ]);
    }

    /*
     * Entfernt eine Bestellposition logisch.
     * Die Position bleibt in der Datenbank bestehen,
     * wird aber für Kunde und Rechnung ausgeblendet.
     */
    if ($action === 'removeOrderItem') {
        $data = Validator::post();

        $itemId = (int)($data['id'] ?? 0);

        if ($itemId <= 0) {
            Response::error(
                'Ungültige Bestellposition.'
            );
        }

        $db->beginTransaction();

        /*
         * Position (inkl. Bestell-ID und Positionswert) laden -
         * nur wenn sie aktuell noch sichtbar ist.
         */
        $statement = $db->prepare(
            'SELECT order_id, product_price, quantity
             FROM order_items
             WHERE id = ?
             AND is_visible = 1'
        );

        $statement->execute([$itemId]);
        $item = $statement->fetch();

        if (!$item) {
            $db->rollBack();
            Response::error(
                'Bestellposition wurde nicht gefunden.',
                404
            );
        }

        /*
         * Position logisch ausblenden.
         */
        $statement = $db->prepare(
            'UPDATE order_items
             SET is_visible = 0
             WHERE id = ?'
        );

        $statement->execute([$itemId]);

        /*
         * Gesamtsumme der Bestellung um den Positionswert verringern.
         * Ein eventueller Gutscheinrabatt bleibt dabei automatisch erhalten,
         * da nur der Bruttowert der entfernten Position abgezogen wird.
         * Die Summe kann nie unter 0 fallen.
         */
        $lineValue =
            (float)$item['product_price'] *
            (int)$item['quantity'];

        $statement = $db->prepare(
            'UPDATE orders
             SET total_amount = GREATEST(total_amount - ?, 0)
             WHERE id = ?'
        );

        $statement->execute([
            $lineValue,
            (int)$item['order_id']
        ]);

        $db->commit();

        Response::json(true, [
            'message' =>
                'Produkt wurde aus der Bestellung entfernt.'
        ]);
    }

    Response::error(
        'Unbekannte Aktion.',
        404
    );

} catch (Throwable $exception) {
    Response::error(
        'Serverfehler: ' .
        $exception->getMessage(),
        500
    );
}