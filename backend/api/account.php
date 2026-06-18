<?php
/**
 * account.php
 * ----------------------------------------------------------------------------
 * API-Endpunkt für den eingeloggten Kunden ("Mein Konto"):
 *  - Profil/Stammdaten anzeigen und bearbeiten (Passwort zur Bestätigung nötig)
 *  - Zahlungsmethoden anzeigen und neue hinzufügen (Karte oder PayPal)
 *
 * Alle Aktionen erfordern einen Login (requireLogin()).
 */

require_once __DIR__ . '/../logic/bootstrap.php';

$action = $_GET['action'] ?? 'profile';
$data = Validator::post();
$user = Auth::requireLogin();
$db = Database::getConnection();

try {
    // ------------------------------------------------------------------
    // Eigene Stammdaten zum Anzeigen laden (ohne sensible Felder wie Hash).
    // ------------------------------------------------------------------
    if ($action === 'profile') {
        $profile = User::publicProfile((int)$user['id']);
        Response::json(true, ['profile' => $profile]);
    }

    // ------------------------------------------------------------------
    // Stammdaten aktualisieren. Zur Sicherheit muss das aktuelle Passwort
    // erneut eingegeben werden (Feld password_confirm).
    // ------------------------------------------------------------------
    if ($action === 'updateProfile') {
        $missing = Validator::required($data, ['firstname', 'lastname', 'address', 'zip', 'city', 'email', 'password_confirm']);
        if ($missing) {
            Response::error('Pflichtfelder fehlen.');
        }
        // Aktuelles Passwort prüfen, bevor Änderungen gespeichert werden.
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

    // ------------------------------------------------------------------
    // Eigene Zahlungsmethoden auflisten.
    // Sensible Daten werden maskiert: Karten zeigen nur die letzten 4 Ziffern,
    // PayPal wird als "PayPal-Konto" angezeigt (es gibt keine Kartennummer).
    // ------------------------------------------------------------------
    if ($action === 'payments') {
        $stmt = $db->prepare('SELECT id, payment_type, card_holder,
                                     CASE WHEN payment_type = "PayPal"
                                          THEN "PayPal-Konto"
                                          ELSE CONCAT("**** **** **** ", card_last4)
                                     END AS masked_card
                              FROM payment_methods WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        Response::json(true, ['payments' => $stmt->fetchAll()]);
    }

    // ------------------------------------------------------------------
    // Neue Zahlungsmethode hinzufügen.
    // Bei Karten (Kredit-/Debitkarte) wird eine Kartennummer verlangt; es wird
    // nur die letzte 4 Ziffern gespeichert. PayPal benötigt keine Kartennummer.
    // ------------------------------------------------------------------
    if ($action === 'addPayment') {
        $type = $data['payment_type'] ?? '';

        if ($type === 'PayPal') {
            // PayPal: nur Art + Kontoinhaber nötig, keine Kartennummer.
            $missing = Validator::required($data, ['payment_type', 'card_holder']);
            if ($missing) {
                Response::error('Bitte Zahlungsart und Kontoinhaber angeben.');
            }
            $last4 = '0000';
        } else {
            // Karte: Kartennummer ist Pflicht.
            $missing = Validator::required($data, ['payment_type', 'card_holder', 'card_number']);
            if ($missing) {
                Response::error('Zahlungsdaten fehlen.');
            }
            // Nur Ziffern behalten und daraus die letzten 4 speichern.
            $last4 = substr(preg_replace('/\D/', '', $data['card_number']), -4) ?: '0000';
        }

        $stmt = $db->prepare('INSERT INTO payment_methods (user_id, payment_type, card_holder, card_last4)
                              VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $type, $data['card_holder'], $last4]);
        Response::json(true, ['message' => 'Zahlungsmethode wurde hinzugefügt.']);
    }

    Response::error('Unbekannte Aktion.', 404);
} catch (Throwable $e) {
    Response::error('Serverfehler: ' . $e->getMessage(), 500);
}