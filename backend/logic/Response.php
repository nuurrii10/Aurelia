<?php
class Response
{
    public static function json(bool $success, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo json_encode(array_merge(['success' => $success], $data), JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function error(string $message, int $status = 400): void
    {
        self::json(false, ['message' => $message], $status);
    }
}
