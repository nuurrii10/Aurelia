<?php
require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$data = Validator::post();

try {
    if ($action === 'register') {
        $required = ['salutation', 'firstname', 'lastname', 'address', 'zip', 'city', 'email', 'username', 'password', 'password_repeat', 'payment_type', 'card_holder', 'card_number'];
        $missing = Validator::required($data, $required);
        if ($missing) Response::error('Pflichtfelder fehlen: ' . implode(', ', $missing));
        if (!Validator::email($data['email'])) Response::error('Ungültige E-Mail-Adresse.');
        if (!Validator::password($data['password'])) Response::error('Passwort muss mindestens 6 Zeichen haben.');
        if ($data['password'] !== $data['password_repeat']) Response::error('Passwörter stimmen nicht überein.');

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$data['email'], $data['username']]);
        if ($stmt->fetch()) Response::error('E-Mail oder Benutzername ist bereits vergeben.');

        $db->beginTransaction();
        $userId = User::create($data);
        $last4 = substr(preg_replace('/\D/', '', $data['card_number']), -4);
        $stmt = $db->prepare('INSERT INTO payment_methods (user_id, payment_type, card_holder, card_last4) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $data['payment_type'], $data['card_holder'], $last4 ?: '0000']);
        $db->commit();

        Response::json(true, ['message' => 'Registrierung erfolgreich. Bitte einloggen.']);
    }

    if ($action === 'login') {
        $login = trim($data['login'] ?? '');
        $password = $data['password'] ?? '';
        $remember = !empty($data['remember']);
        $user = User::findByLogin($login);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Login-Daten sind ungültig.', 401);
        }
        $_SESSION['user_id'] = (int)$user['id'];
        if ($remember) Auth::createRememberToken((int)$user['id']);
        Response::json(true, ['message' => 'Login erfolgreich.', 'user' => Auth::user()]);
    }

    if ($action === 'logout') {
        Auth::logout();
        Response::json(true, ['message' => 'Logout erfolgreich.']);
    }

    if ($action === 'status') {
        Response::json(true, ['user' => Auth::user(), 'cartCount' => array_sum($_SESSION['cart'] ?? [])]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}
