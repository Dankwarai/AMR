<?php
namespace controllers;

use middleware\ApiAuth;
use models\User;

/**
 * Token-authenticated REST API (mobile app integration).
 * Stateless: no session/CSRF, authenticated via "Authorization: Bearer <token>".
 * Exchange credentials for a token at POST /api/v1/login.
 */
class ApiV1Controller extends \Controller
{
    public function __construct()
    {
        parent::__construct();
        header('Content-Type: application/json');
    }

    public function login(): void
    {
        $identifier = trim($_POST['email'] ?? (json_decode(file_get_contents('php://input'), true)['email'] ?? ''));
        $body       = $identifier ? [] : (json_decode(file_get_contents('php://input'), true) ?: []);
        $identifier = $identifier ?: trim($body['email'] ?? '');
        $password   = $_POST['password'] ?? ($body['password'] ?? '');
        $ip         = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db         = \Database::connect();

        $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            identifier VARCHAR(255) NOT NULL,
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ip_identifier (ip_address, identifier),
            INDEX idx_attempted_at (attempted_at)
        )");

        $attemptStmt = $db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND identifier = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $attemptStmt->execute([$ip, $identifier]);
        if ((int)$attemptStmt->fetchColumn() >= 5) {
            $this->json(['error' => 'Too many login attempts. Try again in 15 minutes.'], 429);
        }

        $user = (new User)->findByIdentifier($identifier);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $db->prepare("INSERT INTO login_attempts (ip_address, identifier) VALUES (?,?)")->execute([$ip, $identifier]);
            $this->json(['error' => 'Invalid credentials.'], 401);
        }
        if (!$user['is_active']) {
            $this->json(['error' => 'Account is inactive or pending approval.'], 403);
        }

        $db->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND identifier = ?")->execute([$ip, $identifier]);

        $token = bin2hex(random_bytes(32));
        $db->prepare(
            "INSERT INTO api_tokens (user_id, name, token_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 90 DAY))"
        )->execute([$user['id'], $_SERVER['HTTP_USER_AGENT'] ?? 'api-client', hash('sha256', $token)]);

        $this->json([
            'token' => $token,
            'user'  => $this->publicUser($user),
        ]);
    }

    public function logout(): void
    {
        $user = ApiAuth::require();
        \Database::connect()->prepare("DELETE FROM api_tokens WHERE id = ?")->execute([$user['token_id']]);
        $this->json(['message' => 'Logged out.']);
    }

    public function me(): void
    {
        $user = ApiAuth::require();
        $this->json($this->publicUser($user));
    }

    public function notifications(): void
    {
        $user = ApiAuth::require();
        $stmt = \Database::connect()->prepare(
            "SELECT id, title, body, is_read, created_at FROM notifications
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 20"
        );
        $stmt->execute([$user['id']]);
        $this->json($stmt->fetchAll());
    }

    public function students(): void
    {
        ApiAuth::role('super_admin', 'principal', 'vice_principal', 'teacher', 'proprietor');
        $db     = \Database::connect();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $stmt = $db->prepare(
            "SELECT st.id, st.student_id, u.first_name, u.last_name, u.email, st.class_id, st.section_id
             FROM students st JOIN users u ON u.id = st.user_id
             WHERE u.is_active = 1
             ORDER BY u.first_name LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $total = (int)$db->query("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1")->fetchColumn();

        $this->json([
            'data' => $stmt->fetchAll(),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
        ]);
    }

    private function publicUser(array $user): array
    {
        return [
            'id'         => (int)$user['id'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'section_id' => $user['section_id'] !== null ? (int)$user['section_id'] : null,
        ];
    }

}
