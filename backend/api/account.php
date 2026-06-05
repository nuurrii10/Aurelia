<?php
require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'profile';
$data = Validator::post();
$user = Auth::requireLogin();
$db = Database::getConnection();

try {
    if ($action === 'profile') {
        $profile = User::publicProfile((int)$user['id']);
        Response::json(true, ['profile' => $profile]);
    }

    if ($action === 'updateProfile') {
        $missing = Validator::required($data, ['firstname', 'lastname', 'address', 'zip', 'city', 'email', 'password_confirm']);
        if ($missing) Response::error('Pflichtfelder fehlen.');
        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $current = $stmt->fetch();
        if (!$current || !password_verify($data['password_confirm'], $current['password_hash'])) {
            Response::error('Passwortbestätigung ist falsch.', 401);
        }
        $stmt = $db->prepare('UPDATE users SET firstname=?, lastname=?, address=?, zip=?, city=?, email=? WHERE id=?');
        $stmt->execute([$data['firstname'], $data['lastname'], $data['address'], $data['zip'], $data['city'], $data['email'], $user['id']]);
        Response::json(true, ['message' => 'Profil wurde aktualisiert.']);
    }

    if ($action === 'payments') {
        $stmt = $db->prepare('SELECT id, payment_type, card_holder, CONCAT("**** **** **** ", card_last4) AS masked_card FROM payment_methods WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        Response::json(true, ['payments' => $stmt->fetchAll()]);
    }

    if ($action === 'addPayment') {
        $missing = Validator::required($data, ['payment_type', 'card_holder', 'card_number']);
        if ($missing) Response::error('Zahlungsdaten fehlen.');
        $last4 = substr(preg_replace('/\D/', '', $data['card_number']), -4);
        $stmt = $db->prepare('INSERT INTO payment_methods (user_id, payment_type, card_holder, card_last4) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $data['payment_type'], $data['card_holder'], $last4 ?: '0000']);
        Response::json(true, ['message' => 'Zahlungsmethode wurde hinzugefügt.']);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
