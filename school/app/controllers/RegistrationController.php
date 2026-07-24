<?php
namespace controllers;

use middleware\Auth;

class RegistrationController extends \Controller
{
    public function index(): void
    {
        Auth::can('registrations.manage');
        $db       = \Database::connect();
        $settings = $this->settings();
        $status   = $this->input('status', '');
        $sid      = Auth::sectionId();

        $where = []; $params = [];
        if ($status) { $where[] = "r.status=?"; $params[] = $status; }
        if ($sid)    { $where[] = "r.section_id=?"; $params[] = $sid; }

        $whereSql = $where ? " WHERE " . implode(' AND ', $where) : "";

        $sql = "SELECT r.*, 
                       (SELECT COUNT(*) FROM registration_children rc WHERE rc.registration_id = r.id) AS child_count
                FROM online_registrations r{$whereSql} 
                ORDER BY r.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $registrations = $stmt->fetchAll();

        // Fetch children for each registration
        $childStmt = $db->prepare("SELECT * FROM registration_children WHERE registration_id = ? ORDER BY id");
        $childrenByReg = [];
        foreach ($registrations as $r) {
            $childStmt->execute([$r['id']]);
            $childrenByReg[$r['id']] = $childStmt->fetchAll();
        }

        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes  = $clsStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections")->fetchAll();
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name")->fetchAll();
        }

        $this->view('registrations/index', compact('registrations', 'childrenByReg', 'status', 'settings', 'sections', 'classes'));
    }

    public function updateStatus(int $id): void
    {
        Auth::can('registrations.manage');
        $newStatus = $this->input('status');
        $classId   = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        if (!in_array($newStatus, ['new', 'contacted', 'admitted'])) {
            $this->redirect('/registrations');
        }

        $db = \Database::connect();
        $db->beginTransaction();

        try {
            $reg = $db->prepare("SELECT * FROM online_registrations WHERE id=?");
            $reg->execute([$id]);
            $reg = $reg->fetch();
            if (!$reg) { $db->rollBack(); $this->redirect('/registrations'); }

            // Update parent registration status
            $db->prepare("UPDATE online_registrations SET status=? WHERE id=?")->execute([$newStatus, $id]);

            // Fetch children for this registration
            $childStmt = $db->prepare("SELECT * FROM registration_children WHERE registration_id=?");
            $childStmt->execute([$id]);
            $children = $childStmt->fetchAll();

            if (!empty($children)) {
                // Multi-child: update all children status
                $db->prepare("UPDATE registration_children SET status=? WHERE registration_id=?")
                   ->execute([$newStatus, $id]);

                if ($newStatus === 'admitted') {
                    $user = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email=? LIMIT 1");
                    $user->execute([$reg['email']]);
                    $userRow = $user->fetch();

                    if ($userRow) {
                        foreach ($children as $child) {
                            if ($child['status'] !== 'admitted') {
                                $this->admitSingleChild($db, $userRow, $child, $classId, $sectionId, $reg['id']);
                            }
                        }
                    }
                }
                $msg = 'Registration updated for ' . count($children) . ' child(ren).';
            } else {
                // Legacy single-student or staff flow
                $user = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email=? LIMIT 1");
                $user->execute([$reg['email']]);
                $userRow = $user->fetch();

                if ($userRow && $newStatus === 'admitted') {
                    $roleName = $userRow['role_name'];
                    if ($roleName === 'student') {
                        $this->activateStudentFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
                        $msg = 'Admission approved and student activated!';
                    } elseif ($roleName === 'parent') {
                        $this->activateParentFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
                        $msg = 'Admission approved and student linked to parent!';
                    } else {
                        $this->activateStaffFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
                        $msg = 'Application approved and staff account activated!';
                    }
                } elseif ($userRow) {
                    $fallbacks = [
                        'contacted' => '📞 Your application has been reviewed and we will be in touch soon.',
                        'new'       => 'Your application status has been updated.',
                    ];
                    $templateKey = $newStatus === 'contacted' ? 'application_status_contacted' : 'application_status_new';
                    \helpers\Notifier::send(
                        $templateKey,
                        $userRow['id'],
                        [],
                        'Application Update',
                        $fallbacks[$newStatus] ?? 'Your status has been updated.'
                    );
                    $msg = 'Status updated.';
                } else {
                    $msg = 'Status updated.';
                }
            }

            $db->commit();
            $_SESSION['success'] = $msg ?? 'Status updated.';
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Update Status Error: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred. Please try again.';
        }

        $this->redirect('/registrations');
    }

    public function updateChildStatus(int $id, int $childId): void
    {
        Auth::can('registrations.manage');
        $newStatus = $this->input('status');
        $classId   = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        if (!in_array($newStatus, ['new', 'contacted', 'admitted'])) {
            $this->redirect('/registrations');
        }

        $db = \Database::connect();
        $db->beginTransaction();

        try {
            $child = $db->prepare("SELECT * FROM registration_children WHERE id=? AND registration_id=?");
            $child->execute([$childId, $id]);
            $child = $child->fetch();
            if (!$child) { $db->rollBack(); $this->redirect('/registrations'); }

            $db->prepare("UPDATE registration_children SET status=? WHERE id=?")
               ->execute([$newStatus, $childId]);

            if ($newStatus === 'admitted' && $child['status'] !== 'admitted') {
                $reg = $db->prepare("SELECT * FROM online_registrations WHERE id=?");
                $reg->execute([$id]);
                $reg = $reg->fetch();

                $user = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email=? LIMIT 1");
                $user->execute([$reg['email']]);
                $userRow = $user->fetch();

                if ($userRow) {
                    $this->admitSingleChild($db, $userRow, $child, $classId, $sectionId, $id);
                }
                $msg = 'Child admitted successfully!';
            } else {
                $msg = 'Child status updated.';
            }

            $db->commit();
            $_SESSION['success'] = $msg;
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Update Child Status Error: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred. Please try again.';
        }

        $this->redirect('/registrations');
    }

    private function admitSingleChild(\PDO $db, array $userRow, array $child, int $classId, int $sectionId, ?int $regId = null): void
    {
        if (!$classId || !$sectionId) throw new \Exception('Class and Section are required for child admission.');

        $roles = $db->query("SELECT id, name FROM roles")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $studentRoleId = array_search('student', $roles);
        $parentRoleId  = array_search('parent', $roles);
        if ($studentRoleId === false || $parentRoleId === false) {
            throw new \Exception('Required roles (student/parent) not found.');
        }

        $userId = $userRow['id'];

        // Activate parent account if not already
        $db->prepare("UPDATE users SET is_active=1 WHERE id=?")->execute([$userId]);

        // Ensure parent record exists
        $existingParent = $db->prepare("SELECT id FROM parents WHERE user_id=?");
        $existingParent->execute([$userId]);
        $parentId = $existingParent->fetchColumn();
        if (!$parentId) {
            $db->prepare("INSERT INTO parents (user_id) VALUES (?)")->execute([$userId]);
            $parentId = $db->lastInsertId();
        }

        // Update the registrant role to parent if it was student
        if ($userRow['role_name'] === 'student') {
            $db->prepare("UPDATE users SET role_id=? WHERE id=?")->execute([$parentRoleId, $userId]);
            $db->prepare("DELETE FROM user_roles WHERE user_id=?")->execute([$userId]);
            $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$userId, $parentRoleId]);
            // Remove orphan student record created during registration
            $db->prepare("DELETE FROM students WHERE user_id=?")->execute([$userId]);
        }

        // Create student user account for this child
        $childName = $child['full_name'];
        $cNames = explode(' ', $childName, 2);
        $cFirst = html_entity_decode($cNames[0], ENT_QUOTES, 'UTF-8');
        $cLast  = html_entity_decode($cNames[1] ?? '', ENT_QUOTES, 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]/', '', strtolower($cFirst));

        $stuEmail    = 's' . $slug . $userId . time() . '_' . $child['id'] . '@school.com';
        $stuPassword = bin2hex(random_bytes(8));

        $db->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, is_active, role_id, section_id, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?)")
           ->execute([
               $cFirst, $cLast, $stuEmail, $userRow['phone'],
               password_hash($stuPassword, PASSWORD_BCRYPT),
               $studentRoleId, $sectionId,
               $child['gender'] ?? null, $child['date_of_birth'] ?? null,
           ]);
        $stuUserId = $db->lastInsertId();
        $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$stuUserId, $studentRoleId]);

        $secNameStmt = $db->prepare("SELECT name FROM sections WHERE id=?");
        $secNameStmt->execute([$sectionId]);
        $sectionName = $secNameStmt->fetchColumn();
        $studentIdStr = (new \models\Student)->generateStudentId($sectionName ?: 'STU');

        $db->prepare("INSERT INTO students (user_id, class_id, section_id, student_id, school_email, initial_password, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
           ->execute([$stuUserId, $classId, $sectionId, $studentIdStr, $stuEmail, $stuPassword, $child['gender'] ?? null, $child['date_of_birth'] ?? null]);
        $studentDbId = $db->lastInsertId();

        $db->prepare("INSERT INTO student_parents (student_id, parent_id, relation) VALUES (?,?,?)")
           ->execute([$studentDbId, $parentId, 'Parent']);

        // Store credentials back to registration_children for the admission letter
        $db->prepare("UPDATE registration_children SET school_email=?, initial_password=? WHERE id=?")
           ->execute([$stuEmail, $stuPassword, $child['id']]);

        // Email notification
        $settings = $this->settings();
        $admissionUrl = APP_URL . "/registrations/{$regId}/letter";
        \helpers\Mailer::send($userRow['email'], "Admission Approved - " . ($settings['school_name'] ?? 'School'),
            "<p>Congratulations! Your child <b>" . htmlspecialchars($childName) . "</b> has been admitted.</p>
             <p><b>1. Parent Portal (Your Access):</b><br>
             Log in with your registered email and the password you created.<br>
             Link: <a href='" . APP_URL . "/login'>" . APP_URL . "/login</a></p>
             <p><b>2. Student Portal (Child Access):</b><br>
             Student ID: <code>{$studentIdStr}</code><br>
             School Email: <code>{$stuEmail}</code><br>
             Initial Password: <code>{$stuPassword}</code></p>
             <p><a href='{$admissionUrl}' class='btn'>Download Admission Letter</a></p>");
    }

    private function activateStudentFlow(\PDO $db, int $userId, array $userRow, array $reg, int $classId, int $sectionId): void
    {
        if (!$classId || !$sectionId) throw new \Exception('Class and Section are required for student admission.');

        $roles = $db->query("SELECT id, name FROM roles")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $studentRoleId = array_search('student', $roles);
        $parentRoleId  = array_search('parent', $roles);
        if ($studentRoleId === false || $parentRoleId === false) {
            throw new \Exception('Required roles (student/parent) not found. Please ensure roles are seeded.');
        }

        $db->prepare("UPDATE users SET is_active=1, role_id=?, section_id=? WHERE id=?")
           ->execute([$parentRoleId, $sectionId, $userId]);
        $db->prepare("DELETE FROM user_roles WHERE user_id=?")->execute([$userId]);
        $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$userId, $parentRoleId]);
        $db->prepare("INSERT INTO parents (user_id) VALUES (?)")->execute([$userId]);
        $parentId = $db->lastInsertId();

        $fNameRaw  = html_entity_decode($userRow['first_name'], ENT_QUOTES, 'UTF-8');
        $lNameRaw  = html_entity_decode($userRow['last_name'],  ENT_QUOTES, 'UTF-8');
        $fNameSlug = preg_replace('/[^a-z0-9]/', '', strtolower($fNameRaw));

        $stuEmail    = 's' . $fNameSlug . $userId . time() . '@school.com';
        $stuPassword = bin2hex(random_bytes(8));

        $db->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, is_active, role_id, section_id, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?)")
           ->execute([
               $fNameRaw, $lNameRaw, $stuEmail, $userRow['phone'],
               password_hash($stuPassword, PASSWORD_BCRYPT),
               $studentRoleId, $sectionId,
               $reg['gender'] ?? null, $reg['date_of_birth'] ?? null,
           ]);
        $stuUserId = $db->lastInsertId();
        $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$stuUserId, $studentRoleId]);

        $secNameStmt = $db->prepare("SELECT name FROM sections WHERE id=?");
        $secNameStmt->execute([$sectionId]);
        $sectionName = $secNameStmt->fetchColumn();
        $studentIdStr = (new \models\Student)->generateStudentId($sectionName ?: 'STU');

        $db->prepare("INSERT INTO students (user_id, class_id, section_id, student_id, school_email, initial_password, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
           ->execute([$stuUserId, $classId, $sectionId, $studentIdStr, $stuEmail, $stuPassword, $reg['gender'] ?? null, $reg['date_of_birth'] ?? null]);
        $studentId = $db->lastInsertId();

        $db->prepare("INSERT INTO student_parents (student_id, parent_id, relation) VALUES (?,?,?)")
           ->execute([$studentId, $parentId, 'Parent']);

        $db->prepare("DELETE FROM students WHERE user_id=?")->execute([$userId]);

        $settings = $this->settings();
        $admissionUrl = APP_URL . "/registrations/{$reg['id']}/letter";
        \helpers\Mailer::send($reg['email'], "Admission Approved - " . ($settings['school_name'] ?? 'School'), 
            "<p>Congratulations! Your child <b>" . htmlspecialchars($reg['full_name']) . "</b> has been admitted.</p>
             <p><b>1. Parent Portal (Your Access):</b><br>
             Log in with your registered <b>Gmail Address</b> and the password you created.<br>
             Link: <a href='" . APP_URL . "/login'>" . APP_URL . "/login</a></p>
             <p><b>2. Student Portal (Child Access):</b><br>
             Student ID: <code>{$studentIdStr}</code><br>
             School Email: <code>{$stuEmail}</code><br>
             Initial Password: <code>{$stuPassword}</code></p>
             <p>Please ask your child to change their password on first login.</p>
             <p><a href='{$admissionUrl}' class='btn'>Download Admission Letter</a></p>");
    }

    private function activateParentFlow(\PDO $db, int $userId, array $userRow, array $reg, int $classId, int $sectionId): void
    {
        if (!$classId || !$sectionId) throw new \Exception('Class and Section are required for student admission.');

        $db->prepare("UPDATE users SET is_active=1, section_id=? WHERE id=?")
           ->execute([$sectionId, $userId]);

        $db->prepare("INSERT INTO parents (user_id) VALUES (?)")
           ->execute([$userId]);
        $parentId = $db->lastInsertId();

        $childName = $reg['parent_name'] ?? $reg['full_name'];
        $cNames = explode(' ', $childName, 2);
        $cFirst = html_entity_decode($cNames[0], ENT_QUOTES, 'UTF-8');
        $cLast  = html_entity_decode($cNames[1] ?? '', ENT_QUOTES, 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]/', '', strtolower($cFirst));

        $roles = $db->query("SELECT id, name FROM roles")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $studentRoleId = array_search('student', $roles);
        if ($studentRoleId === false) {
            throw new \Exception('Student role not found in roles table.');
        }

        $stuEmail = 's' . $slug . $userId . '@school.com';
        $stuPassword = bin2hex(random_bytes(4));

        $db->prepare("INSERT INTO users (first_name, last_name, email, password_hash, is_active, role_id, section_id, gender, date_of_birth, avatar) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?)")
           ->execute([
               $cFirst, $cLast, $stuEmail,
               password_hash($stuPassword, PASSWORD_BCRYPT),
               $studentRoleId, $sectionId,
               $reg['gender'] ?? null, $reg['date_of_birth'] ?? null, $reg['avatar'] ?? null
           ]);
        $stuUserId = $db->lastInsertId();
        $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")->execute([$stuUserId, $studentRoleId]);

        $secNameStmt = $db->prepare("SELECT name FROM sections WHERE id=?");
        $secNameStmt->execute([$sectionId]);
        $sectionName = $secNameStmt->fetchColumn();
        $studentIdStr = (new \models\Student)->generateStudentId($sectionName ?: 'STU');

        $db->prepare("INSERT INTO students (user_id, class_id, section_id, student_id, school_email, initial_password, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
           ->execute([$stuUserId, $classId, $sectionId, $studentIdStr, $stuEmail, $stuPassword, $reg['gender'] ?? null, $reg['date_of_birth'] ?? null]);
        $studentId = $db->lastInsertId();

        $db->prepare("INSERT INTO student_parents (student_id, parent_id, relation) VALUES (?,?,?)")
           ->execute([$studentId, $parentId, 'Parent']);

        $settings = $this->settings();
        \helpers\Mailer::send($reg['email'], "Admission Approved - " . ($settings['school_name'] ?? 'School'),
            "<p>Congratulations! Your child <b>" . htmlspecialchars($childName) . "</b> has been admitted.</p>
             <p><b>1. Parent Portal (Your Access):</b><br>
             Log in with your registered email and the password you created.<br>
             Link: <a href='" . APP_URL . "/login'>" . APP_URL . "/login</a></p>
             <p><b>2. Student Portal (Child Access):</b><br>
             Student ID: <code>{$studentIdStr}</code><br>
             School Email: <code>{$stuEmail}</code><br>
             Initial Password: <code>{$stuPassword}</code></p>");
    }

    private function activateStaffFlow(\PDO $db, int $userId, array $userRow, array $reg, int $classId, int $sectionId): void
    {
        $db->prepare("UPDATE users SET is_active=1, section_id=? WHERE id=?")
           ->execute([$sectionId ?: null, $userId]);

        $stmt = $db->prepare("SELECT employee_id FROM teachers WHERE user_id=?");
        $stmt->execute([$userId]);
        $oldId = $stmt->fetchColumn();
        if ($oldId && str_contains($oldId, 'PEND')) {
            $newEmpId = 'EMP-' . date('Y') . '-' . str_pad($userId, 4, '0', STR_PAD_LEFT);
            $db->prepare("UPDATE teachers SET employee_id=? WHERE user_id=?")->execute([$newEmpId, $userId]);
        }

        $settings = $this->settings();
        \helpers\Mailer::send($reg['email'], "Application Approved - " . ($settings['school_name'] ?? 'School'),
            "<p>Dear {$userRow['first_name']},</p>
             <p>Your application for the position of <b>{$userRow['role_name']}</b> has been <b>Approved</b>.</p>
             <p>You can now log in to your dashboard using your registered email and password.</p>");
    }

    public function admissionLetter(int $id): void
    {
        Auth::can('registrations.manage');
        $db = \Database::connect();

        $stmt = $db->prepare("
            SELECT st.*, u.first_name, u.last_name, u.email as student_user_email, 
                   c.name as class_name, c.arm, s.name as section_name
            FROM students st
            JOIN users u ON u.id = st.user_id
            JOIN classes c ON c.id = st.class_id
            JOIN sections s ON s.id = st.section_id
            JOIN student_parents sp ON sp.student_id = st.id
            JOIN parents p ON p.id = sp.parent_id
            JOIN users pu ON pu.id = p.user_id
            JOIN online_registrations reg ON reg.email = pu.email
            WHERE reg.id = ?
            ORDER BY st.id
        ");
        $stmt->execute([$id]);
        $students = $stmt->fetchAll();

        if (empty($students)) $this->redirect('/registrations');

        $settings = $this->settings();

        // Also fetch parent info from the registration
        $regStmt = $db->prepare("SELECT * FROM online_registrations WHERE id=?");
        $regStmt->execute([$id]);
        $registration = $regStmt->fetch();

        require APP . '/views/registrations/letter.php';
        exit;
    }

    public function bulkAdmit(): void
    {
        Auth::can('registrations.manage');
        $ids = explode(',', $this->input('ids'));
        $classId = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        if (empty($ids) || !$classId || !$sectionId) {
            $_SESSION['error'] = 'Invalid selection or missing class/section.';
            $this->redirect('/registrations');
        }

        $db = \Database::connect();
        $db->beginTransaction();
        try {
            $processed = 0;
            foreach ($ids as $id) {
                $processed += $this->processAdmission((int)$id, $classId, $sectionId, $db);
            }
            $db->commit();
            $_SESSION['success'] = $processed . ' student(s) admitted successfully!';
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Bulk Registration Error: " . $e->getMessage());
            $_SESSION['error'] = 'Bulk processing failed. Please try again.';
        }
        $this->redirect('/registrations');
    }

    private function processAdmission(int $id, int $classId, int $sectionId, \PDO $db): int
    {
        $count = 0;
        $regStmt = $db->prepare("SELECT * FROM online_registrations WHERE id=?");
        $regStmt->execute([$id]);
        $reg = $regStmt->fetch();
        if (!$reg) return 0;

        $user = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email=?");
        $user->execute([$reg['email']]);
        $userRow = $user->fetch();
        if (!$userRow) return 0;

        $db->prepare("UPDATE online_registrations SET status='admitted' WHERE id=?")->execute([$id]);

        // Check for children
        $childStmt = $db->prepare("SELECT * FROM registration_children WHERE registration_id=? AND status IN ('new','contacted','admitted')");
        $childStmt->execute([$id]);
        $children = $childStmt->fetchAll();

        if (!empty($children)) {
            foreach ($children as $child) {
                if ($child['status'] !== 'admitted') {
                    $this->admitSingleChild($db, $userRow, $child, $classId, $sectionId, $reg['id']);
                    $count++;
                }
            }
            $db->prepare("UPDATE registration_children SET status='admitted' WHERE registration_id=? AND status!='admitted'")->execute([$id]);
        } else {
            // Legacy flow
            if ($userRow['role_name'] === 'student') {
                $this->activateStudentFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
            } elseif ($userRow['role_name'] === 'parent') {
                $this->activateParentFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
            } else {
                $this->activateStaffFlow($db, $userRow['id'], $userRow, $reg, $classId, $sectionId);
            }
            $count = 1;
        }

        return $count;
    }
}
