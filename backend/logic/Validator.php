<?php
/**
 * Validator
 * ----------------------------------------------------------------------------
 * Kleine Helfer für die serverseitige Validierung von Eingaben sowie zum
 * Einlesen des Request-Bodys (JSON oder klassisches POST).
 */
class Validator
{
    /**
     * Prüft, welche der erwarteten Felder fehlen oder leer sind.
     * Gibt ein Array der fehlenden Feldnamen zurück (leer = alles ok).
     */
    public static function required(array $data, array $fields): array
    {
        $missing = [];
        foreach ($fields as $field) {
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    /** Prüft, ob es sich um eine gültige E-Mail-Adresse handelt. */
    public static function email(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Mindestanforderung an das Passwort (mindestens 6 Zeichen). */
    public static function password(string $password): bool
    {
        return strlen($password) >= 6;
    }

    /**
     * Liest die Request-Daten ein: zuerst JSON-Body (so schickt das Frontend
     * die meisten Requests), als Fallback das klassische $_POST.
     */
    public static function post(): array
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
        return $_POST;
    }
}
