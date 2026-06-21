<?php
/**
 * vouchers.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für Gutscheine:
 *  - public    : aktuell gültige Gutscheine (öffentlich)
 *  - adminList : alle Gutscheine inkl. Status (nur Admin)
 *  - create    : neuen Gutschein mit Zufallscode anlegen (nur Admin)
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'list';
$data = Validator::post();
$db = Database::getConnection();

/**
 * Erzeugt einen 5-stelligen alphanumerischen Gutscheincode (A-Z, 0-9).
 */
function generateVoucherCode(): string {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

try {
    // Öffentlich nutzbare, noch gültige Gutscheine.
    if ($action === 'public') {
        $rows = $db->query('SELECT code, remaining_value, valid_until
                            FROM vouchers
                            WHERE remaining_value > 0 AND valid_until >= CURDATE()
                            ORDER BY valid_until ASC')->fetchAll();
        Response::json(true, ['vouchers' => $rows]);
    }

    // Admin-Übersicht: alle Gutscheine inkl. berechnetem Status-Text.
    if ($action === 'adminList') {
        Auth::requireAdmin();
        $rows = $db->query('SELECT *,
                                   CASE WHEN remaining_value <= 0 THEN "eingelöst"
                                        WHEN valid_until < CURDATE() THEN "abgelaufen"
                                        ELSE "gültig" END AS status
                            FROM vouchers ORDER BY created_at DESC')->fetchAll();
        Response::json(true, ['vouchers' => $rows]);
    }

    // Neuen Gutschein anlegen (eindeutiger Zufallscode, Wert, Ablaufdatum).
    if ($action === 'create') {
        Auth::requireAdmin();
        $missing = Validator::required($data, ['value', 'valid_until']);
        if ($missing) Response::error('Wert und Ablaufdatum sind erforderlich.');
        // Wert muss positiv sein.
        if ((float)$data['value'] <= 0) {
            Response::error('Der Gutscheinwert muss groesser als 0 sein.');
        }
        // Ablaufdatum darf nicht in der Vergangenheit liegen.
        if ($data['valid_until'] < date('Y-m-d')) {
            Response::error('Das Ablaufdatum darf nicht in der Vergangenheit liegen.');
        }
        // Code so lange neu würfeln, bis er eindeutig ist.
        do {
            $code = generateVoucherCode();
            $stmt = $db->prepare('SELECT id FROM vouchers WHERE code = ?');
            $stmt->execute([$code]);
        } while ($stmt->fetch());
        $value = (float)$data['value'];
        $stmt = $db->prepare('INSERT INTO vouchers (code, value, remaining_value, valid_until)
                              VALUES (?, ?, ?, ?)');
        $stmt->execute([$code, $value, $value, $data['valid_until']]);
        Response::json(true, ['message' => 'Gutschein erstellt.', 'code' => $code]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
