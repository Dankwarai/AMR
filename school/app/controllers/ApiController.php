<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class ApiController extends \Controller
{
    public function __construct()
    {
        parent::__construct();
        // Restrict CORS to the application's own origin
        $allowedOrigin = defined('APP_URL') ? APP_URL : '';
        $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($requestOrigin && $requestOrigin === $allowedOrigin) {
            header('Access-Control-Allow-Origin: ' . $allowedOrigin);
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
        }

        // Handle preflight OPTIONS request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /** Live "checked in" count for the QR attendance display (polled by attendance/qr_display.php). */
    public function attendanceQrCount(int $sessionId): void
    {
        Gate::requireAny('attendance.view', 'super_admin', 'principal', 'vice_principal', 'teacher');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT class_id, date FROM attendance_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();
        if (!$session) {
            $this->json(['error' => 'Not found'], 404);
        }
        $countStmt = $db->prepare("SELECT COUNT(*) FROM attendance WHERE class_id=? AND date=? AND status='present'");
        $countStmt->execute([$session['class_id'], $session['date']]);
        $this->json(['checked_in' => (int)$countStmt->fetchColumn()]);
    }

    public function searchStudents(): void
    {
        Auth::require();
        $q    = '%' . trim($_GET['q'] ?? '') . '%';
        $stmt = \Database::connect()->prepare(
            "SELECT st.id, CONCAT(u.first_name,' ',u.last_name) AS name, st.student_id
             FROM students st JOIN users u ON u.id=st.user_id
             WHERE u.is_active = 1 AND (u.first_name LIKE ? OR u.last_name LIKE ? OR st.student_id LIKE ?)
             LIMIT 10"
        );
        $stmt->execute([$q, $q, $q]);
        $this->json($stmt->fetchAll());
    }

    public function searchParents(): void
    {
        Auth::require();
        $q    = '%' . trim($_GET['q'] ?? '') . '%';
        $stmt = \Database::connect()->prepare(
            "SELECT u.id, CONCAT(u.first_name,' ',u.last_name) AS name, u.email, u.phone
             FROM users u
             JOIN parents p ON p.user_id = u.id
             WHERE u.is_active = 1 AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
             LIMIT 10"
        );
        $stmt->execute([$q, $q, $q, $q]);
        $this->json($stmt->fetchAll());
    }

    public function classSubjects(int $classId): void
    {
        Auth::require();
        $stmt = \Database::connect()->prepare(
            "SELECT cs.subject_id, sub.name AS subject_name, sub.code,
                    u.first_name, u.last_name
             FROM class_subjects cs
             JOIN subjects sub ON sub.id = cs.subject_id
             LEFT JOIN users u ON u.id = cs.teacher_id
             WHERE cs.class_id = ?"
        );
        $stmt->execute([$classId]);
        $this->json($stmt->fetchAll());
    }

    public function todaySchedule(): void
    {
        Auth::require();
        $day  = date('l');
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT a.name, a.start_time, a.end_time, s.name AS section
             FROM activities a
             LEFT JOIN sections s ON s.id = a.section_id
             WHERE a.day = ? AND a.is_recurring = 1"
        );
        $stmt->execute([$day]);
        $this->json($stmt->fetchAll());
    }

    public function notifications(): void
    {
        Auth::require();
        $stmt = \Database::connect()->prepare(
            "SELECT id, title, body, is_read, created_at FROM notifications
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 5"
        );
        $stmt->execute([Auth::user()['id']]);
        $this->json($stmt->fetchAll());
    }

    /**
     * GET /api/classes-by-section?section_id=X
     * Returns classes for a given section (used by dynamic dropdowns).
     */
    public function classesBySection(): void
    {
        Auth::require();
        $allowed = \middleware\Auth::sectionId();
        if ($allowed) {
            $stmt = \Database::connect()->prepare(
                "SELECT c.id, c.name, c.arm, s.name AS section_name
                 FROM classes c
                 JOIN sections s ON s.id = c.section_id
                 WHERE c.section_id = ?
                 ORDER BY c.name, c.arm"
            );
            $stmt->execute([$allowed]);
        } else {
            $sectionId = (int)($_GET['section_id'] ?? 0);
            if ($sectionId) {
                $stmt = \Database::connect()->prepare(
                    "SELECT c.id, c.name, c.arm, s.name AS section_name
                     FROM classes c
                     JOIN sections s ON s.id = c.section_id
                     WHERE c.section_id = ?
                     ORDER BY c.name, c.arm"
                );
                $stmt->execute([$sectionId]);
            } else {
                $stmt = \Database::connect()->query(
                    "SELECT c.id, c.name, c.arm, s.name AS section_name
                     FROM classes c
                     JOIN sections s ON s.id = c.section_id
                     ORDER BY s.name, c.name, c.arm"
                );
            }
        }
        $this->json($stmt->fetchAll());
    }

    /**
     * POST /api/paystack-webhook
     * Source of truth for online payments.
     */
    public function paystackWebhook(): void
    {
        $settings = $this->settings();
        $secret   = $settings['paystack_secret_key'] ?? '';
        
        // 1. Verify Paystack Signature
        $input = file_get_contents('php://input');
        if ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] !== hash_hmac('sha512', $input, $secret)) {
            http_response_code(400); exit;
        }

        $event = json_decode($input, true);
        if ($event['event'] !== 'charge.success') {
            http_response_code(200); exit;
        }

        $data       = $event['data'];
        $amount     = $data['amount'] / 100; // kobo to NGN
        $reference  = $data['reference'];
        $metadata   = $data['metadata'];
        $feeId      = $metadata['fee_id'] ?? null;
        $studentId  = $metadata['student_id'] ?? null;

        if (!$feeId || !$studentId) {
            http_response_code(400); exit;
        }

        $db = \Database::connect();
        
        // 2. Check if payment already exists (idempotency)
        $stmt = $db->prepare("SELECT id FROM payments WHERE gateway_ref = ?");
        $stmt->execute([$reference]);
        if ($stmt->fetch()) {
            http_response_code(200); exit;
        }

        // 3. Record payment
        $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $db->prepare(
            "INSERT INTO payments (student_id, fee_id, amount_paid, payment_date, receipt_no, payment_method, gateway_ref)
             VALUES (?,?,?,CURDATE(),?,?,?)"
        )->execute([$studentId, $feeId, $amount, $receiptNo, 'online', $reference]);

        http_response_code(200);
    }
}
