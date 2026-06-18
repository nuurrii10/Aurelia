<?php
/**
 * Database
 * ----------------------------------------------------------------------------
 * Zentrale DB-Service-Klasse. Baut genau EINE PDO-Verbindung auf (Singleton)
 * und liefert sie an alle Models/Endpunkte. Die Zugangsdaten kommen aus
 * config/dbaccess.php.
 */
class Database
{
    private static ?PDO $connection = null;

    /** Liefert die (bei Bedarf einmalig erzeugte) PDO-Verbindung. */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/dbaccess.php';
            $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
            self::$connection = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Fehler als Exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Ergebnisse als assoziatives Array
                PDO::ATTR_EMULATE_PREPARES   => false,                   // echte Prepared Statements
            ]);
        }
        return self::$connection;
    }
}
