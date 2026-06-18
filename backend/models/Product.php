<?php
/**
 * Product
 * ----------------------------------------------------------------------------
 * Model-Klasse für Produkte. Kapselt die lesenden DB-Zugriffe auf Produkte.
 */
class Product
{
    /**
     * Liefert alle aktiven Produkte, optional gefiltert nach Kategorie und/oder
     * Suchbegriff (Name oder Beschreibung). Join auf categories für den Namen.
     */
    public static function all(?int $categoryId = null, string $search = ''): array
    {
        $db = Database::getConnection();
        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE p.is_active = 1';
        $params = [];

        if ($categoryId) {
            $sql .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY p.name ASC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Liefert ein einzelnes aktives Produkt nach id (oder null).
     */
    public static function find(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT p.*, c.name AS category_name
                              FROM products p
                              JOIN categories c ON c.id = p.category_id
                              WHERE p.id = ? AND p.is_active = 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
