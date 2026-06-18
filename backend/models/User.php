<?php
/**
 * User
 * ----------------------------------------------------------------------------
 * Model-Klasse für Benutzer. Kapselt die DB-Zugriffe rund um Benutzerkonten.
 */
class User
{
    /**
     * Sucht einen aktiven User anhand von Benutzername ODER E-Mail.
     * Wird beim Login verwendet.
     */
    public static function findByLogin(string $login): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Legt einen neuen Kunden an. Das Passwort wird als bcrypt-Hash gespeichert
     * (niemals im Klartext). Gibt die neue User-ID zurück.
     */
    public static function create(array $data): int
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO users (salutation, firstname, lastname, address, zip, city, email, username, password_hash, role)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "customer")');
        $stmt->execute([
            $data['salutation'], $data['firstname'], $data['lastname'], $data['address'],
            $data['zip'], $data['city'], $data['email'], $data['username'],
            password_hash($data['password'], PASSWORD_DEFAULT)
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Liefert die öffentlich anzeigbaren Profildaten (ohne Passwort-Hash).
     */
    public static function publicProfile(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, salutation, firstname, lastname, address, zip, city, email, username, role
                              FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
