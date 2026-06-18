<?php
/**
 * auth.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für Registrierung, Login, Logout und Status-Abfrage.
 * Aktionen werden über ?action=register|login|logout|status gesteuert.
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? '';
$data = Validator::post();

try {
    // ------------------------------------------------------------------
    // Registrierung eines neuen Kunden inkl. erster Zahlungsmethode.
    // ------------------------------------------------------------------
    if ($action === 'register') {
        // Basis-Pflichtfelder. Die Kartennummer wird nur bei Karten verlangt,
        // PayPal hat keine (-> weiter unten bedingt ergänzt).
        $required = ['salutation', 'firstname', 'lastname', 'address', 'zip', 'city',
                     'email', 'username', 'password', 'password_repeat',
                     'payment_type', 'card_holder'];
        if (($data['payment_type'] ?? '') !== 'PayPal') {
            $required[] = 'card_number';
        }

        $missing = Validator::required($data, $required);
        if ($missing) Response::error('Pflichtfelder fehlen: ' . implode(', ', $missing));
        if (!Validator::email($data['email'])) Response::error('Ungültige E-Mail-Adresse.');
        if (!Validator::password($data['password'])) Response::error('Passwort muss mindestens 6 Zeichen haben.');
        // Beide Passwörter müssen übereinstimmen (zweite serverseitige Prüfung).
        if ($data['password'] !== $data['password_repeat']) Response::error('Passwörter stimmen nicht überein.');

        $db = Database::getConnection();
        // E-Mail/Benutzername dürfen nicht doppelt vergeben sein.
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$data['email'], $data['username']]);
        if ($stmt->fetch()) Response::error('E-Mail oder Benutzername ist bereits vergeben.');

        // User + Zahlungsmethode gemeinsam in einer Transaktion anlegen.
        $db->beginTransaction();
        $userId = User::create($data);

        // Bei PayPal gibt es keine Kartennummer -> Platzhalter 0000.
        if (($data['payment_type'] ?? '') === 'PayPal') {
            $last4 = '0000';
        } else {
            $last4 = substr(preg_replace('/\D/', '', $data['card_number']), -4) ?: '0000';
        }
        $stmt = $db->prepare('INSERT INTO payment_methods (user_id, payment_type, card_holder, card_last4)
                              VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $data['payment_type'], $data['card_holder'], $last4]);
        $db->commit();

        Response::json(true, ['message' => 'Registrierung erfolgreich. Bitte einloggen.']);
    }

    // ------------------------------------------------------------------
    // Login: prüft Benutzername/E-Mail + Passwort gegen die Datenbank.
    // ------------------------------------------------------------------
    if ($action === 'login') {
        $login = trim($data['login'] ?? '');
        $password = $data['password'] ?? '';
        $remember = !empty($data['remember']);

        $user = User::findByLogin($login);
        // password_verify vergleicht das Klartext-Passwort mit dem bcrypt-Hash.
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Login-Daten sind ungültig.', 401);
        }
        $_SESSION['user_id'] = (int)$user['id'];
        // "Login merken" -> dauerhaftes Cookie + Token in der DB anlegen.
        if ($remember) Auth::createRememberToken((int)$user['id']);
        Response::json(true, ['message' => 'Login erfolgreich.', 'user' => Auth::user()]);
    }

    // ------------------------------------------------------------------
    // Logout: Session + Remember-Cookie löschen.
    // ------------------------------------------------------------------
    if ($action === 'logout') {
        Auth::logout();
        Response::json(true, ['message' => 'Logout erfolgreich.']);
    }

    // ------------------------------------------------------------------
    // Status: liefert den aktuell eingeloggten User (oder null) und die
    // Anzahl der Produkte im Warenkorb (für das Symbol in der Navigation).
    // ------------------------------------------------------------------
    if ($action === 'status') {
        Response::json(true, ['user' => Auth::user(), 'cartCount' => array_sum($_SESSION['cart'] ?? [])]);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    // Bei Fehler innerhalb der Transaktion: zurückrollen.
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}