<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use models\User;

class UserController extends \Controller
{
    public function profile(): void
    {
        Auth::require();
        $session = Auth::user();
        $db   = \Database::connect();
        
        $user = $db->prepare("
            SELECT u.*, r.name as role 
            FROM users u 
            LEFT JOIN roles r ON r.id = u.role_id 
            WHERE u.id = ?
        ");
        $user->execute([$session['id']]);
        $user = $user->fetch();

        $roles = $db->prepare(
            "SELECT r.name FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=?"
        );
        $roles->execute([$session['id']]);
        $user['roles'] = $roles->fetchAll(\PDO::FETCH_COLUMN);

        // Passed as "profileUser" (not "user") because header.php — required by
        // Controller::view() just before this view — assigns its own $user from
        // the session for the nav bar, which would otherwise silently overwrite
        // this richer DB row (e.g. bio, dob, totp_enabled) with the slim session copy.
        $this->view('profile/index', ['profileUser' => $user]);
    }

    public function saveProfile(): void
    {
        Auth::require();
        $session = Auth::user();
        $id = $session['id'];
        $model = new User;

        $username  = trim($_POST['username'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $bio       = trim($_POST['bio'] ?? '');
        $dob       = trim($_POST['date_of_birth'] ?? '');
        $gender    = trim($_POST['gender'] ?? '');
        $country   = trim($_POST['country'] ?? '');
        $city      = trim($_POST['city'] ?? '');

        if (empty($firstName) || empty($lastName) || empty($email)) {
            $_SESSION['error'] = 'Name and Email are required.';
            $this->redirect('/profile');
        }

        $data = [
            'username'      => $username ?: null,
            'first_name'    => htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'),
            'last_name'     => htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8'),
            'email'         => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
            'phone'         => htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?: null,
            'bio'           => htmlspecialchars($bio, ENT_QUOTES, 'UTF-8') ?: null,
            'date_of_birth' => $dob ?: null,
            'gender'        => $gender ?: null,
            'country'       => htmlspecialchars($country, ENT_QUOTES, 'UTF-8') ?: null,
            'city'          => htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?: null,
        ];

        // Handle Avatar
        if (!empty($_FILES['avatar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp']) && $this->validateFileSize($_FILES['avatar'], 5)) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
                finfo_close($finfo);
                if (in_array($mime, ['image/jpeg','image/png','image/webp'])) {
                    $name = 'avatar_' . $id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], ROOT . '/public/images/' . $name)) {
                        $data['avatar'] = $name;
                    }
                }
            }
        }

        try {
            $model->updateWithAudit($id, $data, 'profile');
            
            // Refresh session data
            $_SESSION['user']['first_name'] = $data['first_name'];
            $_SESSION['user']['last_name']  = $data['last_name'];
            $_SESSION['user']['name']       = $data['first_name'] . ' ' . $data['last_name'];
            $_SESSION['user']['email']      = $data['email'];
            if (isset($data['avatar'])) $_SESSION['user']['avatar'] = $data['avatar'];
            
            $_SESSION['success'] = 'Profile updated successfully.';
        } catch (\PDOException $e) {
            error_log("Profile Update DB Error: " . $e->getMessage());
            if ($e->getCode() == '23000') {
                $_SESSION['error'] = 'Username or Email already exists.';
            } else {
                $_SESSION['error'] = 'A database error occurred. Please try again.';
            }
        } catch (\Throwable $e) {
            error_log("Profile Update General Error: " . $e->getMessage());
            $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
        }

        $this->redirect('/profile');
    }

    public function updatePassword(): void
    {
        Auth::require();
        $session = Auth::user();
        $db   = \Database::connect();
        $row  = $db->prepare("SELECT password_hash FROM users WHERE id=?");
        $row->execute([$session['id']]);
        $row  = $row->fetch();

        if (!password_verify($_POST['current_password'] ?? '', $row['password_hash'])) {
            $_SESSION['error'] = 'Current password is incorrect.';
            $this->redirect('/profile');
        }
        if (($_POST['new_password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
            $_SESSION['error'] = 'New passwords do not match.';
            $this->redirect('/profile');
        }
        $db->prepare("UPDATE users SET password_hash=? WHERE id=?")
           ->execute([password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost' => 12]), $session['id']]);
        
        $this->audit('Updated own password', 'profile');

        $_SESSION['success'] = 'Password updated successfully.';
        $this->redirect('/profile');
    }

    public function index(): void
    {
        Gate::requireAny('users.view', 'super_admin', 'principal', 'head_master');
        $db      = \Database::connect();
        $tab     = $this->input('tab', 'staff');
        $tab     = in_array($tab, ['staff', 'students', 'parents'], true) ? $tab : 'staff';
        $search  = trim((string)$this->input('search', ''));
        $classId = (int)$this->input('class_id', 0);
        $year    = trim((string)$this->input('year', ''));

        // Fetch users with their roles, plus class/enrollment-year for students
        $allUsers = $db->query(
            "SELECT u.*,
                    GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ',') AS role_names,
                    GROUP_CONCAT(DISTINCT r.id   ORDER BY r.name SEPARATOR ',') AS role_ids,
                    GROUP_CONCAT(DISTINCT urs.section_id ORDER BY urs.section_id SEPARATOR ',') AS role_section_ids,
                    st.class_id, YEAR(st.created_at) AS admission_year,
                    c.name AS class_name, c.arm AS class_arm
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r       ON r.id = ur.role_id
             LEFT JOIN user_role_sections urs ON urs.user_id = u.id AND urs.role_id = ur.role_id
             LEFT JOIN students st   ON st.user_id = u.id
             LEFT JOIN classes c     ON c.id = st.class_id
             GROUP BY u.id
             ORDER BY u.created_at DESC"
        )->fetchAll();

        // Split into staff (system access) / students / parents — mixing all three
        // in one list drowns out the staff/role-management this page is actually for.
        $staff = [];
        $students = [];
        $parents = [];
        foreach ($allUsers as $u) {
            $roleList = $u['role_names'] ? explode(',', $u['role_names']) : [];
            $isRosterOnly = $roleList && !array_diff($roleList, ['student', 'parent']);
            if (!$isRosterOnly) {
                $staff[] = $u;
            } elseif (in_array('parent', $roleList, true)) {
                $parents[] = $u;
            } else {
                $students[] = $u;
            }
        }

        $staffCount    = count($staff);
        $studentsCount = count($students);
        $parentsCount  = count($parents);

        $users = match ($tab) {
            'students' => $students,
            'parents'  => $parents,
            default    => $staff,
        };

        if ($search !== '') {
            $users = array_values(array_filter($users, fn($u) =>
                stripos($u['first_name'] . ' ' . $u['last_name'], $search) !== false
                || stripos($u['email'], $search) !== false
            ));
        }
        if ($tab === 'students') {
            if ($classId > 0) {
                $users = array_values(array_filter($users, fn($u) => (int)($u['class_id'] ?? 0) === $classId));
            }
            if ($year !== '') {
                $users = array_values(array_filter($users, fn($u) => (string)($u['admission_year'] ?? '') === $year));
            }
        }

        $roles   = $db->query("SELECT * FROM roles ORDER BY name")->fetchAll();
        $classes = $db->query(
            "SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id = c.section_id ORDER BY s.name, c.name"
        )->fetchAll();
        $years = $db->query("SELECT DISTINCT YEAR(created_at) AS y FROM students WHERE created_at IS NOT NULL ORDER BY y DESC")->fetchAll(\PDO::FETCH_COLUMN);

        $ajax = $this->input('ajax') === '1';
        if ($ajax) {
            $this->viewPartial('users/_table', compact(
                'users', 'roles', 'tab', 'search', 'staffCount', 'studentsCount', 'parentsCount',
                'classes', 'years', 'classId', 'year'
            ));
        } else {
            $this->view('users/index', compact(
                'users', 'roles', 'tab', 'search', 'staffCount', 'studentsCount', 'parentsCount',
                'classes', 'years', 'classId', 'year'
            ));
        }
    }

    public function store(): void
    {
        Gate::requireAny('users.create', 'super_admin');
        $db       = \Database::connect();

        $roleId    = (int)($_POST['role_id'] ?? 0);
        $name      = explode(' ', trim($this->input('name')), 2);
        $email     = $this->input('email');
        $password  = $_POST['password'] ?? bin2hex(random_bytes(4));

        if (!$roleId || empty($name[0]) || !$email) {
            $_SESSION['error'] = 'Role, name and email are required.';
            $this->redirect('/users');
        }

        $primaryRoleId = $roleId;

        // Only proprietor can create other proprietors or super_admins
        if (!Auth::isProprietor()) {
            $restricted = $db->prepare(
                "SELECT id FROM roles WHERE name IN ('proprietor','super_admin') AND id = ? LIMIT 1"
            );
            $restricted->execute([$roleId]);
            if ($restricted->fetchColumn()) {
                $_SESSION['error'] = 'Only the proprietor can create proprietor or super admin accounts.';
                $this->redirect('/users');
            }
        }

        $userData = [
            'first_name'    => $name[0],
            'last_name'     => $name[1] ?? '',
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'role_id'       => $primaryRoleId,
            'section_id'    => $this->input('section_id') ?: null,
            'is_active'     => 1,
            'gender'        => $this->input('gender') ?: null,
            'date_of_birth' => $this->input('date_of_birth') ?: null,
            'organization_id' => 1,
        ];

        $extraData = [
            'class_id'      => $this->input('class_id') ?: null,
            'section_id'    => $this->input('section_id') ?: null,
            'qualification' => $this->input('qualification') ?: null,
            'department'    => $this->input('department') ?: null,
        ];

        // Resolve section name for student ID generation if needed
        if ($extraData['section_id']) {
            $secStmt = $db->prepare("SELECT name FROM sections WHERE id=?");
            $secStmt->execute([(int)$extraData['section_id']]);
            $extraData['section_name'] = $secStmt->fetchColumn();
        }

        try {
            $userId = (new User)->createWithRole($userData, $primaryRoleId, $extraData);

            // Save role_sections for multi-section roles
            $sectionIds = $_POST['role_sections'] ?? [];
            if (!empty($sectionIds) && is_array($sectionIds)) {
                $ins = $db->prepare("INSERT INTO user_role_sections (user_id,role_id,section_id,organization_id) VALUES (?,?,?,?)");
                foreach ($sectionIds as $secId) {
                    $secId = (int)$secId;
                    if ($secId > 0) $ins->execute([$userId, $roleId, $secId, 1]);
                }
            }

            $this->audit('Created new user manually', 'users', [
                'user_id' => $userId, 'email' => $email, 'role_id' => $roleId
            ]);

            $_SESSION['success'] = 'User created successfully.';
        } catch (\Exception $e) {
            error_log("User Creation Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to create user. Please try again.';
        }

        $this->redirect('/users');
    }

    public function update(int $id): void
    {
        Gate::requireAny('users.edit', 'super_admin');
        $db = \Database::connect();
        $model = new User;

        $oldUser = $model->find($id);
        if (!$oldUser) {
            $this->notFound();
        }

        // Only proprietor can edit another proprietor or super_admin
        if (!Auth::isProprietor()) {
            $chk = $db->prepare(
                "SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id
                 WHERE ur.user_id=? AND r.name IN ('proprietor','super_admin') LIMIT 1"
            );
            $chk->execute([$id]);
            if ($chk->fetchColumn()) {
                $_SESSION['error'] = 'Only the proprietor can edit proprietor or super admin accounts.';
                $this->redirect('/users');
            }
            // Also block assigning restricted roles
            $newRoleId = (int)($_POST['role'] ?? 0);
            if ($newRoleId) {
                $rChk = $db->prepare(
                    "SELECT id FROM roles WHERE name IN ('proprietor','super_admin') AND id = ? LIMIT 1"
                );
                $rChk->execute([$newRoleId]);
                if ($rChk->fetchColumn()) {
                    $_SESSION['error'] = 'Only the proprietor can assign proprietor or super admin roles.';
                    $this->redirect('/users');
                }
            }
        }

        $name = explode(' ', trim($this->input('name')), 2);
        
        // Use provided values or fall back to current database values
        $isActive  = $this->input('is_active');
        $sectionId = $this->input('section_id');
        $email     = $this->input('email');
        
        $data = [
            'first_name' => $name[0],
            'last_name'  => $name[1] ?? '',
            'email'      => $email ?: $oldUser['email'],
            'is_active'  => ($isActive !== null) ? (int)$isActive : $oldUser['is_active'],
            'section_id' => ($sectionId !== null && $sectionId !== '') ? (int)$sectionId : $oldUser['section_id'],
        ];

        // Handle Role update
        $roleId = (int)($_POST['role'] ?? 0);
        if ($roleId) {
            $data['role_id'] = $roleId;
            $db->prepare("DELETE FROM user_roles WHERE user_id=?")->execute([$id]);
            $db->prepare("INSERT INTO user_roles (user_id,role_id) VALUES (?,?)")->execute([$id, $roleId]);
            // Save role_sections
            $db->prepare("DELETE FROM user_role_sections WHERE user_id=?")->execute([$id]);
            $sectionIds = $_POST['role_sections'] ?? [];
            if (!empty($sectionIds) && is_array($sectionIds)) {
                $ins = $db->prepare("INSERT INTO user_role_sections (user_id,role_id,section_id,organization_id) VALUES (?,?,?,?)");
                foreach ($sectionIds as $secId) {
                    $secId = (int)$secId;
                    if ($secId > 0) $ins->execute([$id, $roleId, $secId, 1]);
                }
            }
        }

        if (!empty($_POST['password'])) {
            $data['password_hash'] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        try {
            $model->updateWithAudit($id, $data, 'users');
            $_SESSION['success'] = 'User updated successfully.';
        } catch (\Exception $e) {
            error_log("User Update Error: " . $e->getMessage());
            $_SESSION['error'] = 'Update failed. Please try again.';
        }

        $this->redirect('/users');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('users.delete', 'super_admin');
        $db = \Database::connect();

        $chk = $db->prepare(
            "SELECT r.name FROM user_roles ur JOIN roles r ON r.id=ur.role_id
             WHERE ur.user_id=? AND r.name IN ('proprietor','super_admin') LIMIT 1"
        );
        $chk->execute([$id]);
        $targetRole = $chk->fetchColumn();

        if ($targetRole === 'proprietor') {
            $_SESSION['error'] = 'Proprietor accounts cannot be deleted.';
            $this->redirect('/users');
        }

        if ($targetRole === 'super_admin' && !Auth::isProprietor()) {
            $_SESSION['error'] = 'Only the proprietor can delete super admin accounts.';
            $this->redirect('/users');
        }

        (new User)->deleteWithAudit($id, 'users');
        $_SESSION['success'] = 'User deleted.';
        $this->redirect('/users');
    }

    /**
     * Switch active student for parents/guardians
     */
    public function switchStudent(): void
    {
        Gate::requireAny('users.view', 'parent');
        $id       = (int)$this->input('student_id');
        $students = $_SESSION['user']['students'] ?? [];
        
        // Security: Ensure the requested student ID is actually linked to this parent
        $validIds = array_column($students, 'id');
        if (in_array($id, $validIds)) {
            $_SESSION['user']['student_id'] = $id;
            $_SESSION['success'] = 'Switched student account.';
        } else {
            $_SESSION['error'] = 'Invalid student selected.';
        }
        
        $dest = $this->input('redirect') ?: '/dashboard';
        // Only allow internal redirects (prevent open redirect)
        if (!str_starts_with($dest, '/') || str_starts_with($dest, '//')) {
            $dest = '/dashboard';
        }
        $this->redirect($dest);
    }

    public function updateRole(int $id): void
    {
        Gate::requireAny('users.manage_roles', 'super_admin');
        $db     = \Database::connect();
        $roleId = (int)($_POST['role'] ?? 0);

        if (!$roleId) {
            $_SESSION['error'] = 'A role is required.';
            $this->redirect('/users');
        }

        // Proprietor-only guard
        if (!Auth::isProprietor()) {
            $chk = $db->prepare(
                "SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id
                 WHERE ur.user_id=? AND r.name IN ('proprietor','super_admin') LIMIT 1"
            );
            $chk->execute([$id]);
            if ($chk->fetchColumn()) {
                $_SESSION['error'] = 'Only the proprietor can change proprietor or super admin roles.';
                $this->redirect('/users');
            }
            $rChk = $db->prepare(
                "SELECT id FROM roles WHERE name IN ('proprietor','super_admin') AND id = ? LIMIT 1"
            );
            $rChk->execute([$roleId]);
            if ($rChk->fetchColumn()) {
                $_SESSION['error'] = 'Only the proprietor can assign proprietor or super admin roles.';
                $this->redirect('/users');
            }
        }

        $db->prepare("DELETE FROM user_roles WHERE user_id=?")->execute([$id]);
        $db->prepare("INSERT INTO user_roles (user_id,role_id) VALUES (?,?)")->execute([$id, $roleId]);
        $db->prepare("UPDATE users SET role_id=? WHERE id=?")->execute([$roleId, $id]);
        $this->audit("Updated role for user #$id", 'users');
        $_SESSION['success'] = 'User role updated.';
        $this->redirect('/users');
    }

    public function updateTheme(): void
    {
        Auth::require();
        $theme = $this->input('theme');
        if (!in_array($theme, ['light', 'dark'])) {
            $this->json(['error' => 'Invalid theme'], 400);
        }
        $db = \Database::connect();
        $db->prepare("UPDATE users SET theme=? WHERE id=?")->execute([$theme, $_SESSION['user']['id']]);
        $_SESSION['user']['theme'] = $theme;
        $this->json(['ok' => true]);
    }
}
