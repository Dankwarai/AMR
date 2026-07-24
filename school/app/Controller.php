<?php
class Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->generateCsrfToken();
    }

    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $settings = $this->settings();
        $gate     = new \helpers\Gate;
        require APP . '/views/layouts/header.php';
        require APP . "/views/{$view}.php";
        require APP . '/views/layouts/footer.php';
    }

    protected function viewPartial(string $view, array $data = []): void
    {
        extract($data);
        $settings = $this->settings();
        require APP . "/views/{$view}.php";
    }

    protected function redirect(string $url): void
    {
        header("Location: " . APP_URL . $url);
        exit;
    }

    protected function json(mixed $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function settings(): array
    {
        static $cache = null;
        if ($cache === null) {
            $rows  = Database::connect()->query("SELECT `key`, `value` FROM system_settings")->fetchAll();
            $cache = array_column($rows, 'value', 'key');
        }
        return $cache;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return trim($_POST[$key] ?? $_GET[$key] ?? (string)$default);
    }

    protected function audit(string $action, string $module, ?array $payload = null): void
    {
        try {
            \Database::connect()->prepare(
                "INSERT INTO audit_logs (user_id, action, module, payload, ip_address) VALUES (?,?,?,?,?)"
            )->execute([
                $_SESSION['user']['id'] ?? null,
                $action,
                $module,
                $payload ? json_encode($payload) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log("Audit Log Error: " . $e->getMessage());
        }
    }

    protected function notFound(): void
    {
        http_response_code(404);
        $settings = $this->settings();
        require APP . '/views/404.php';
        exit;
    }

    protected function validateFileSize(array $file, int $maxMb = 5): bool
    {
        return isset($file['size']) && $file['size'] <= $maxMb * 1024 * 1024;
    }

    // ── CSRF Protection ──
    private function generateCsrfToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    protected function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }

    protected function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">';
    }

    protected function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    /**
     * Render a Bootstrap breadcrumb bar.
     * Usage in views: <?= $this->breadcrumbs(['Home' => '/dashboard', 'Students' => '/students', 'Add Student' => null]) ?>
     * The last item (null URL) is rendered as the active crumb.
     */
    /**
     * Render a Bootstrap breadcrumb bar.
     * Pass an associative array of label => url. Use null as the url for the active (last) crumb.
     * Example: $this->breadcrumbs(['Home' => '/dashboard', 'Students' => '/students', 'Add Student' => null])
     */
    protected function breadcrumbs(array $crumbs): string
    {
        $html    = '<nav aria-label="breadcrumb" class="amr-breadcrumb mb-3"><ol class="breadcrumb mb-0">';
        $keys    = array_keys($crumbs);
        $lastKey = end($keys);
        foreach ($crumbs as $label => $url) {
            $safeLabel = htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8');
            if ($label === $lastKey || $url === null) {
                $html .= '<li class="breadcrumb-item active" aria-current="page">' . $safeLabel . '</li>';
            } else {
                $safeUrl = htmlspecialchars((string)$url, ENT_QUOTES, 'UTF-8');
                $html .= '<li class="breadcrumb-item"><a href="' . APP_URL . $safeUrl . '">' . $safeLabel . '</a></li>';
            }
        }
        $html .= '</ol></nav>';
        return $html;
    }
}
