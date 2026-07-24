<?php
class Router
{
    private array $routes = [];

    public function get(string $uri, string $action): void
    {
        $this->routes['GET'][] = [$uri, $action];
    }

    public function post(string $uri, string $action): void
    {
        $this->routes['POST'][] = [$uri, $action];
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = strtok($_SERVER['REQUEST_URI'], '?');
        $base   = parse_url(APP_URL, PHP_URL_PATH) ?? '';
        $uri    = '/' . trim(str_replace($base, '', $uri), '/');

        // ── CSRF Validation ──
        // Exempt /api/* POST routes: they're called by external clients (webhooks,
        // token-authenticated REST API) that can't hold a browser session CSRF token.
        // Those routes authenticate via their own mechanism instead (HMAC signature,
        // Bearer token).
        if ($method === 'POST' && !str_starts_with($uri, '/api/')) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $token = $_POST['csrf_token'] ?? '';
            if (empty($token) || $token !== ($_SESSION['csrf_token'] ?? '')) {
                http_response_code(419);
                die('Page Expired. CSRF token mismatch.');
            }
        }

        foreach ($this->routes[$method] ?? [] as [$pattern, $action]) {
            $regex = preg_replace('/\{[^}]+\}/', '([^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';
            if (preg_match($regex, $uri, $matches)) {
                array_shift($matches); // remove full match
                [$controller, $methodName] = explode('@', $action);
                $controller = 'controllers\\' . $controller;
                // Cast numeric-looking params to int
                $params = array_map(fn($p) => ctype_digit($p) ? (int)$p : $p, $matches);
                (new $controller)->{$methodName}(...$params);
                return;
            }
        }

        http_response_code(404);
        $settings = [];
        try {
            $rows = \Database::connect()->query("SELECT `key`, `value` FROM system_settings")->fetchAll();
            $settings = array_column($rows, 'value', 'key');
        } catch (\Throwable $e) {}
        require APP . '/views/404.php';
    }
}
