<?php
/**
 * Response
 * ----------------------------------------------------------------------------
 * Vereinheitlicht alle API-Antworten als JSON. Jede Antwort enthält ein
 * "success"-Flag plus die übergebenen Daten und beendet das Skript danach.
 */
class Response
{
    /** Sendet eine JSON-Antwort mit success-Flag und beendet die Ausführung. */
    public static function json(bool $success, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo json_encode(array_merge(['success' => $success], $data), JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Kurzform für eine Fehlerantwort (success = false + Meldung). */
    public static function error(string $message, int $status = 400): void
    {
        self::json(false, ['message' => $message], $status);
    }
}
