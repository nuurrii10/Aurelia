<?php
class User
{
    public static function findByLogin(string $login): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function create(array $data): int
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO users (salutation, firstname, lastname, address, zip, city, email, username, password_hash, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "customer")');
        $stmt->execute([
            $data['salutation'], $data['firstname'], $data['lastname'], $data['address'],
            $data['zip'], $data['city'], $data['email'], $data['username'],
            password_hash($data['password'], PASSWORD_DEFAULT)
        ]);
        return (int)$db->lastInsertId();
    }

    public static function publicProfile(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, salutation, firstname, lastname, address, zip, city, email, username, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
