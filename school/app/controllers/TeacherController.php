<?php
namespace controllers;

use models\Teacher;
use models\User;
use middleware\Auth;
use helpers\Gate;

class TeacherController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('teachers.view', 'super_admin', 'principal', 'head_master', 'vice_principal');
        $db       = \Database::connect();
        $search   = $this->input('search', '');
        $section  = $this->input('section', '');

        $where = []; $params = [];
        if ($search) {
            $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR t.employee_id LIKE ?)";
            $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
        }
        if ($section) { $where[] = "u.section_id = ?"; $params[] = $section; }

        // Section scope
        [$sf, $sp] = Auth::sectionWhere('u.section_id');
        if ($sf) { $where[] = $sf; $params = array_merge($params, $sp); }

        $teachers  = (new Teacher)->all($where ? implode(' AND ', $where) : '', $params);
        $sid       = Auth::sectionId();
        $secStmt = $db->prepare("SELECT * FROM sections" . ($sid ? " WHERE id=?" : ""));
        $secStmt->execute($sid ? [$sid] : []);
        $sections  = $secStmt->fetchAll();
        $settings  = $this->settings();

        $ajax = $this->input('ajax') === '1';
        if ($ajax) {
            $this->viewPartial('teachers/_table', compact('teachers', 'sections', 'search', 'section', 'settings'));
        } else {
            $this->view('teachers/index', compact('teachers', 'sections', 'search', 'section', 'settings'));
        }
    }

    public function create(): void
    {
        Gate::requireAny('teachers.create', 'super_admin', 'principal');
        $sections = \Database::connect()->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        $settings = $this->settings();
        $this->view('teachers/form', compact('sections', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('teachers.create', 'super_admin', 'principal');
        $this->validateStore();

        $db = \Database::connect();
        $db->beginTransaction();
        try {
            // Check email uniqueness
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$_POST['email']]);
            if ($check->fetch()) {
                $_SESSION['error'] = 'A user with this email already exists.';
                $this->redirect('/teachers/create');
            }

            $avatar    = $this->handleAvatar();
            $certFile  = $this->handleCertificate();
            $empId     = !empty($_POST['employee_id']) ? $_POST['employee_id'] : $this->generateEmployeeId();

            // Get teacher role id
            $roleRow = $db->query("SELECT id FROM roles WHERE name='teacher' LIMIT 1")->fetch();
            $roleId  = $roleRow ? $roleRow['id'] : null;

            $userId = (new User)->insert([
                'role_id'       => $roleId,
                'section_id'    => (int)$this->input('section_id') ?: null,
                'first_name'    => $this->input('first_name'),
                'last_name'     => $this->input('last_name'),
                'email'         => $this->input('email'),
                'phone'         => $this->input('phone') ?: null,
                'gender'        => $this->input('gender') ?: null,
                'date_of_birth' => $this->input('date_of_birth') ?: null,
                'password_hash' => password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                'avatar'        => $avatar,
                'bank_name'      => $this->input('bank_name') ?: null,
                'account_number' => $this->input('account_number') ?: null,
                'account_name'   => $this->input('account_name') ?: null,
                'is_active'     => 1,
            ]);

            // Link user_roles
            if ($roleId) {
                $db->prepare("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$userId, $roleId]);
            }

            $db->prepare(
                "INSERT INTO teachers (user_id, employee_id, department, qualification, certificate_file) VALUES (?,?,?,?,?)"
            )->execute([
                $userId,
                $empId,
                $this->input('department') ?: null,
                $this->input('qualification') ?: null,
                $certFile,
            ]);

            $db->commit();
            $_SESSION['success'] = 'Teacher registered successfully.';
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log("Teacher Create Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to create teacher. Please try again.';
        }
        $this->redirect('/teachers');
    }

    public function edit(int $id): void
    {
        Gate::requireAny('teachers.edit', 'super_admin', 'principal');
        $teacher  = (new Teacher)->findWithUser($id);
        if (!$teacher) { $this->notFound(); }
        $sections = \Database::connect()->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        $settings = $this->settings();
        $this->view('teachers/form', compact('teacher', 'sections', 'settings'));
    }

    public function update(int $id): void
    {
        Gate::requireAny('teachers.edit', 'super_admin', 'principal');
        $teacher = (new Teacher)->findWithUser($id);
        if (!$teacher) { $this->notFound(); }

        // Enforce section boundary
        $allowed = Auth::sectionId();
        if ($allowed !== null && (int)$teacher['section_id'] !== $allowed) {
            $_SESSION['error'] = 'Access denied to this teacher.';
            $this->redirect('/teachers');
        }

        $db = \Database::connect();
        $db->beginTransaction();
        try {
            $userData = [
                'first_name' => $this->input('first_name'),
                'last_name'  => $this->input('last_name'),
                'email'      => $this->input('email'),
                'phone'      => $this->input('phone'),
                'section_id' => (int)$this->input('section_id') ?: null,
                'bank_name'      => $this->input('bank_name') ?: null,
                'account_number' => $this->input('account_number') ?: null,
                'account_name'   => $this->input('account_name') ?: null,
                'is_active'  => (int)$this->input('is_active', 1),
            ];
            if (!empty($_POST['password'])) {
                $userData['password_hash'] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            }
            $avatar = $this->handleAvatar();
            if ($avatar) $userData['avatar'] = $avatar;

            $certFile = $this->handleCertificate();

            (new User)->update($teacher['user_id'], $userData);
            (new Teacher)->update($id, [
                'employee_id'   => $this->input('employee_id'),
                'department'    => $this->input('department'),
                'qualification' => $this->input('qualification'),
                'certificate_file' => $certFile ?: $teacher['certificate_file'],
            ]);

            $db->commit();
            $_SESSION['success'] = 'Teacher updated successfully.';
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log("Teacher Update Error: " . $e->getMessage());
            $_SESSION['error'] = 'Update failed. Please try again.';
        }

        $this->redirect('/teachers');
    }

    public function profile(int $id): void
    {
        Auth::require();
        $teacher  = (new Teacher)->findWithUser($id);
        if (!$teacher) { $this->notFound(); }
        $subjects = (new Teacher)->assignedSubjects($teacher['user_id']);
        $settings = $this->settings();
        $this->view('teachers/profile', compact('teacher', 'subjects', 'settings'));
    }

    public function toggleStatus(int $id): void
    {
        Gate::requireAny('teachers.edit', 'super_admin', 'principal');
        $teacher = (new Teacher)->findWithUser($id);
        if ($teacher) {
            $allowed = Auth::sectionId();
            if ($allowed !== null && (int)$teacher['section_id'] !== $allowed) {
                $_SESSION['error'] = 'Access denied to this teacher.';
                $this->redirect('/teachers');
            }
            (new User)->update($teacher['user_id'], ['is_active' => $teacher['is_active'] ? 0 : 1]);
            $_SESSION['success'] = 'Teacher status updated.';
        }
        $this->redirect('/teachers');
    }

    public function delete(int $id): void
    {
        Gate::require('teachers.delete');
        $teacher = (new Teacher)->findWithUser($id);
        if ($teacher) {
            $allowed = Auth::sectionId();
            if ($allowed !== null && (int)$teacher['section_id'] !== $allowed) {
                $_SESSION['error'] = 'Access denied to this teacher.';
                $this->redirect('/teachers');
            }
            (new User)->delete($teacher['user_id']);
            $_SESSION['success'] = 'Teacher deleted.';
        }
        $this->redirect('/teachers');
    }

    // ── Helpers ──────────────────────────────────────────────

    private function validateStore(): void
    {
        if (empty($_POST['first_name']) || empty($_POST['email']) || empty($_POST['password'])) {
            $_SESSION['error'] = 'First name, email and password are required.';
            $this->redirect('/teachers/create');
        }
    }

    private function handleAvatar(): ?string
    {
        if (empty($_FILES['avatar']['name'])) return null;
        if (!$this->validateFileSize($_FILES['avatar'], 5)) return null;
        $ext  = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) return null;
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'])) return null;
        $name = 'teacher_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['avatar']['tmp_name'], ROOT . '/public/images/' . $name);
        return $name;
    }

    private function handleCertificate(): ?string
    {
        if (empty($_FILES['certificate']['name'])) return null;
        if (!$this->validateFileSize($_FILES['certificate'], 10)) return null;
        $ext  = strtolower(pathinfo($_FILES['certificate']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','pdf'])) return null;
        $name = 'cert_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['certificate']['tmp_name'], ROOT . '/public/uploads/' . $name);
        return $name;
    }

    private function generateEmployeeId(): string
    {
        return 'TCH-' . strtoupper(substr(uniqid(), -6));
    }
}
