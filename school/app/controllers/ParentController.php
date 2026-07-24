<?php
namespace controllers;

use models\User;
use middleware\Auth;
use helpers\Gate;

/**
 * Admin-facing parent management: register a new parent and attach one or
 * more existing children in a single step (the inverse direction of
 * StudentController::linkParent, which attaches a parent to one student).
 */
class ParentController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal', 'head_master', 'accountant');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $sql = "SELECT p.id, u.first_name, u.last_name, u.email, u.phone, u.is_active,
                       COUNT(sp.student_id) AS child_count
                FROM parents p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN student_parents sp ON sp.parent_id = p.id
                LEFT JOIN students st ON st.id = sp.student_id";
        $params = [];
        if ($sid) { $sql .= " WHERE st.section_id = ? OR st.section_id IS NULL"; $params[] = $sid; }
        $sql .= " GROUP BY p.id, u.first_name, u.last_name, u.email, u.phone, u.is_active
                  ORDER BY u.first_name, u.last_name";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $parents = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('parents/index', compact('parents', 'settings'));
    }

    public function create(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal', 'head_master', 'accountant');
        $settings = $this->settings();
        $this->view('parents/create', compact('settings'));
    }

    public function store(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal', 'head_master', 'accountant');
        $db = \Database::connect();

        $first = trim($this->input('first_name'));
        $email = trim($this->input('email'));
        $studentIds = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $this->input('student_ids', ''))),
            fn($id) => $id > 0
        )));

        if ($first === '' || $email === '') {
            $_SESSION['error'] = 'Parent first name and email are required.';
            $this->redirect('/parents/create');
        }
        if (empty($studentIds)) {
            $_SESSION['error'] = 'Select at least one child to link.';
            $this->redirect('/parents/create');
        }

        // Boundary check — section-scoped staff can only link children in their own section
        $allowed = Auth::sectionId();
        if ($allowed !== null) {
            $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
            $chk = $db->prepare("SELECT COUNT(*) FROM students WHERE id IN ($placeholders) AND section_id <> ?");
            $chk->execute([...$studentIds, $allowed]);
            if ((int)$chk->fetchColumn() > 0) {
                $_SESSION['error'] = 'One or more selected students are outside your section.';
                $this->redirect('/parents/create');
            }
        }

        try {
            $roles = $db->query("SELECT id, name FROM roles")->fetchAll(\PDO::FETCH_KEY_PAIR);
            $parentRoleId = array_search('parent', $roles, true);
            if ($parentRoleId === false) throw new \Exception('Parent role is not configured.');

            $password = bin2hex(random_bytes(8));
            $userId = (new User)->createWithRole([
                'first_name'    => $first,
                'last_name'     => trim($this->input('last_name')),
                'email'         => $email,
                'phone'         => trim($this->input('phone')) ?: null,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'is_active'     => 1,
                'organization_id' => 1,
            ], (int)$parentRoleId);

            $pStmt = $db->prepare("SELECT id FROM parents WHERE user_id=?");
            $pStmt->execute([$userId]);
            $parentId = $pStmt->fetchColumn();

            $relation = trim($this->input('relation')) ?: 'Parent';
            $ins = $db->prepare("INSERT INTO student_parents (student_id, parent_id, relation) VALUES (?,?,?)");
            $linked = 0;
            foreach ($studentIds as $sid) {
                try {
                    $ins->execute([$sid, $parentId, $relation]);
                    $linked++;
                } catch (\PDOException $e) {
                    // duplicate pivot row — skip silently, shouldn't normally happen for a brand-new parent
                }
            }

            $this->audit('Registered parent with children', 'students', [
                'parent_user_id' => $userId, 'student_ids' => $studentIds, 'relation' => $relation,
            ]);
            $_SESSION['success'] = "Parent registered and linked to {$linked} child" . ($linked === 1 ? '' : 'ren') . ".";
        } catch (\Throwable $e) {
            error_log('Parent registration failed: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to register parent: ' . $e->getMessage();
            $this->redirect('/parents/create');
        }

        $this->redirect('/parents');
    }
}
