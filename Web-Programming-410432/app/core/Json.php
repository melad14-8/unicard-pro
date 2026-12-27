<?php
/**
 * UniCard Pro – app/core/Json.php
 * ردود JSON موحّدة لملفات api/ (تُستدعى بـ AJAX من JavaScript).
 * الشكل دائماً:  { "ok": true,  "data": {...} }
 *          أو:  { "ok": false, "message": "..." }
 */
declare(strict_types=1);

final class Json
{
    public static function ok(array $data = [], int $status = 200): never
    {
        self::send(['ok' => true, 'data' => $data], $status);
    }

    public static function error(string $message, int $status = 400, array $extra = []): never
    {
        self::send(['ok' => false, 'message' => $message] + $extra, $status);
    }

    private static function send(array $body, int $status): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
