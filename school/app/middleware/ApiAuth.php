<?php
namespace middleware;

/**
 * Bearer-token authentication for the versioned REST API (/api/v1/*),
 * separate from the session-based Auth used by the browser app.
 */
class ApiAuth
{
    private static ?array $resolved = null;
    private static bool $attempted = false;

    /** Returns the authenticated user row (with joined role), or null. */
    public static function user(): ?array
    {
        if (self::$attempted) {
            return self::$resolved;
        }
        self::$attempted = true;

        $header = self::authorizationHeader();
        if (!str_starts_with($header, 'Bearer ')) {
            return null;
        }
        $token = trim(substr($header, 7));
        if ($token === '') {
            return null;
        }

        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT t.id AS token_id, u.*, COALESCE(r.name, 'student') AS role
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE t.token_hash = ?
               AND (t.expires_at IS NULL OR t.expires_at > NOW())
               AND u.is_active = 1
             LIMIT 1"
        );
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();

        if ($row) {
            $db->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?")->execute([$row['token_id']]);
        }

        return self::$resolved = ($row ?: null);
    }

    /** Aborts with a 401 JSON response if no valid token was supplied. */
    public static function require(): array
    {
        $user = self::user();
        if (!$user) {
            self::fail(401, 'Unauthenticated.');
        }
        return $user;
    }

    /** Aborts with a 403 JSON response if the authenticated user lacks one of the given roles. */
    public static function role(string ...$roles): array
    {
        $user = self::require();
        if (!in_array($user['role'], $roles, true)) {
            self::fail(403, 'Forbidden.');
        }
        return $user;
    }

    /**
     * Reads the Authorization header. $_SERVER['HTTP_AUTHORIZATION'] is not
     * populated by Apache/mod_php by default, so fall back to getallheaders().
     */
    private static function authorizationHeader(): string
    {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    return $value;
                }
            }
        }
        return '';
    }

    private static function fail(int $code, string $message): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
}
