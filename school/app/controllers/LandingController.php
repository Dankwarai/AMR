<?php
namespace controllers;

use models\User;

class LandingController extends \Controller
{
    public function index(): void
    {
        $db       = \Database::connect();
        $settings = $this->settings();
        $sections = $db->query(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM classes c WHERE c.section_id = s.id) AS class_count,
                    (SELECT COUNT(*) FROM students st WHERE st.section_id = s.id) AS student_count
             FROM sections s ORDER BY s.name"
        )->fetchAll();

        $roles    = $db->query("
            SELECT id, name, display_name, required_fields 
            FROM roles 
            WHERE is_active = 1 AND is_public = 1 AND vacancy_open = 1
            ORDER BY display_name
        ")->fetchAll();

        $stats    = [
            'graduates' => $db->query("SELECT COUNT(DISTINCT student_id) FROM certificates")->fetchColumn(),
            'courses'   => $db->query("SELECT COUNT(*) FROM subjects")->fetchColumn(),
            'teachers'  => $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn(),
            'location'  => $settings['school_address'] ?: 'Nigeria',
        ];
        require APP . '/views/landing/index.php';
        exit;
    }

    public function register(): void
    {
        $roleId      = (int)$this->input('role_id');
        $name        = $this->input('full_name');
        $email       = $this->input('email');
        $phone       = $this->input('phone');
        $password    = $_POST['password'] ?? '';

        $parentName  = $this->input('parent_name');
        $parentPhone = $this->input('parent_phone');
        $section     = (int)$this->input('section_id');
        $qual        = $this->input('qualification');
        $dept        = $this->input('department');
        $gender      = $this->input('gender');
        $dob         = $this->input('dob');

        $children    = $_POST['children'] ?? [];

        if (!$roleId || !$name || !$email || !$password) {
            $_SESSION['reg_error'] = 'Role, name, email and password are required.';
            $this->redirect('/#register');
        }

        if (strlen($password) < 8) {
            $_SESSION['reg_error'] = 'Password must be at least 8 characters.';
            $this->redirect('/#register');
        }

        $db       = \Database::connect();
        $settings = $this->settings();

        $roleRow = $db->prepare("SELECT * FROM roles WHERE id = ? AND is_active = 1");
        $roleRow->execute([$roleId]);
        $role = $roleRow->fetch();

        if (!$role || !$role['is_public'] || !$role['vacancy_open']) {
            $_SESSION['reg_error'] = 'This position is currently closed for applications.';
            $this->redirect('/#register');
        }

        $roleName = $role['name'];

        if (in_array($roleName, ['student', 'parent'])) {
            $hasChild = false;
            foreach ($children as $child) {
                if (!empty(trim($child['full_name'] ?? ''))) {
                    $hasChild = true;
                    break;
                }
            }
            if (!$hasChild) {
                $_SESSION['reg_error'] = 'Please add at least one child to register.';
                $this->redirect('/#register');
            }
        }

        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['reg_error'] = 'This email is already registered. Please login.';
            $this->redirect('/#register');
        }

        $avatarName = null;
        if (!empty($_FILES['avatar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
                finfo_close($finfo);
                if (in_array($mime, ['image/jpeg','image/png','image/webp']) && $this->validateFileSize($_FILES['avatar'], 5)) {
                    $avatarName = 'reg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], ROOT . '/public/images/' . $avatarName)) {
                        $avatarName = null;
                    }
                }
            }
        }

        $score = 0;
        if ($name) $score += 10;
        if ($email) $score += 10;
        if ($phone) $score += 10;
        if ($gender) $score += 10;
        if ($dob) $score += 15;
        if ($avatarName) $score += 15;

        if ($roleName === 'student') {
            if ($parentName) $score += 10;
            if ($parentPhone) $score += 10;
            if ($section) $score += 10;
        } else {
            if ($qual) $score += 15;
            if ($dept) $score += 15;
        }

        $db->beginTransaction();
        try {
            $names = explode(' ', $name, 2);

            $userData = [
                'first_name'    => $names[0],
                'last_name'     => $names[1] ?? '',
                'email'         => $email,
                'phone'         => $phone,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'is_active'     => 0,
                'role_id'       => $roleId,
                'gender'        => $gender ?: null,
                'date_of_birth' => $dob ?: null,
                'avatar'        => $avatarName,
                'organization_id' => 1,
            ];

            $extraData = [
                'parent_name'   => $parentName,
                'parent_phone'  => $parentPhone,
                'section_id'    => $section ?: null,
                'qualification' => $qual,
                'department'    => $dept,
            ];

            if ($section) {
                $extraData['section_name'] = $db->query("SELECT name FROM sections WHERE id = " . (int)$section)->fetchColumn();
            }

            $userId = (new User)->createWithRole($userData, $roleId, $extraData);

            $secName = $extraData['section_name'] ?? 'None';
            $regMessage = "Applied for role: " . $role['display_name'];
            if (in_array($roleName, ['student', 'parent'])) {
                $regMessage = "Parent registration with " . count($children) . " child(ren)";
            }

            $stmt = $db->prepare("
                INSERT INTO online_registrations 
                (full_name, parent_name, email, phone, parent_phone, date_of_birth, gender, avatar, completeness_score, section_id, section, status, message) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?)
            ");
            $stmt->execute([
                $name, $parentName ?: null, $email, $phone, $parentPhone ?: null,
                $dob ?: null, $gender ?: null, $avatarName, $score,
                $section ?: null, $secName, $regMessage
            ]);
            $regId = $db->lastInsertId();

            // Insert children
            $childNames = [];
            $childStmt = $db->prepare("
                INSERT INTO registration_children 
                (registration_id, full_name, gender, date_of_birth, section_id, section, avatar, completeness_score) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($children as $idx => $child) {
                $childName = trim($child['full_name'] ?? '');
                if (!$childName) continue;

                $childGender = $child['gender'] ?? null;
                $childDob    = $child['dob'] ?? null;
                $childSecId  = (int)($child['section_id'] ?? 0);
                $childAvatar = null;

                // Handle child avatar upload
                if (!empty($_FILES['children']['name'][$idx]['avatar'])) {
                    $cExt = strtolower(pathinfo($_FILES['children']['name'][$idx]['avatar'], PATHINFO_EXTENSION));
                    if (in_array($cExt, ['jpg','jpeg','png','webp'])) {
                        $cFinfo = finfo_open(FILEINFO_MIME_TYPE);
                        $cMime = finfo_file($cFinfo, $_FILES['children']['tmp_name'][$idx]['avatar']);
                        finfo_close($cFinfo);
                        if (in_array($cMime, ['image/jpeg','image/png','image/webp']) && $this->validateFileSize(['tmp_name' => $_FILES['children']['tmp_name'][$idx]['avatar'], 'size' => $_FILES['children']['size'][$idx]['avatar']], 5)) {
                            $childAvatar = 'reg_child_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $cExt;
                            move_uploaded_file($_FILES['children']['tmp_name'][$idx]['avatar'], ROOT . '/public/images/' . $childAvatar);
                        }
                    }
                }

                $childScore = 0;
                if ($childName) $childScore += 25;
                if ($childGender) $childScore += 20;
                if ($childDob) $childScore += 25;
                if ($childSecId) $childScore += 15;
                if ($childAvatar) $childScore += 15;

                $childSecName = $childSecId ? $db->query("SELECT name FROM sections WHERE id = " . $childSecId)->fetchColumn() : null;

                $childStmt->execute([
                    $regId, $childName, $childGender ?: null, $childDob ?: null,
                    $childSecId ?: null, $childSecName ?: null, $childAvatar, $childScore
                ]);
                $childNames[] = $childName;
            }

            $db->commit();

            // Notify Applicant
            $childListHtml = '';
            if ($childNames) {
                $childListHtml = "<p><b>Registered Children:</b><ol>";
                foreach ($childNames as $cn) {
                    $childListHtml .= "<li>" . htmlspecialchars($cn) . "</li>";
                }
                $childListHtml .= "</ol></p>";
            }
            \helpers\Mailer::send(
                $email,
                "Application Received - " . ($settings['school_name'] ?? 'School'),
                "<p>Dear <b>" . htmlspecialchars($name) . "</b>,</p>
                 <p>Your application for the position of <b>" . htmlspecialchars($role['display_name']) . "</b> has been received.</p>
                 {$childListHtml}
                 <p>Profile Completeness: <b>{$score}%</b></p>
                 <p>Status: <b>Awaiting Review</b>. You will be notified via email once our team reviews your application.</p>"
            );

            // Notify Admins
            $admins = $db->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('super_admin','principal') AND u.is_active=1")->fetchAll();
            $childCount = count($childNames);
            $detail = $childCount ? " ({$childCount} child" . ($childCount > 1 ? 'ren' : '') . ")" : '';
            $vars = [
                'applicant_name' => $name,
                'role_name'      => $role['display_name'],
                'child_detail'   => $detail,
                'score'          => $score,
            ];
            $fallbackBody = "{$name} applied for {$role['display_name']}{$detail} (Score: {$score}%).";
            foreach ($admins as $a) {
                \helpers\Notifier::send('new_application_admin', $a['id'], $vars, '📋 New Application', $fallbackBody);
            }

            $_SESSION['reg_success'] = 'Application submitted successfully! Our team will review your details and contact you.';
            $this->redirect('/#register');
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Registration Exception: " . $e->getMessage());
            $_SESSION['reg_error'] = 'Registration failed due to a server error. Please try again or contact support.';
            $this->redirect('/#register');
        }
    }

    public function status(): void
    {
        $settings = $this->settings();
        $email    = $this->input('email');
        $reg      = null;
        $children = [];

        if ($email) {
            $db = \Database::connect();
            $stmt = $db->prepare(
                "SELECT id, full_name, section, status, created_at FROM online_registrations WHERE email=? ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$email]);
            $reg = $stmt->fetch();

            if ($reg) {
                $childStmt = $db->prepare(
                    "SELECT full_name, section, status, completeness_score FROM registration_children WHERE registration_id=? ORDER BY id"
                );
                $childStmt->execute([$reg['id']]);
                $children = $childStmt->fetchAll();
            }
        }

        require APP . '/views/landing/status.php';
        exit;
    }

}
