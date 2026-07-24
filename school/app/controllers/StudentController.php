<?php
namespace controllers;

use models\Student;
use models\User;
use middleware\Auth;
use helpers\Gate;

class StudentController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal', 'head_master', 'vice_principal', 'teacher', 'accountant');
        $db      = \Database::connect();
        $search  = $this->input('search', '');
        $section = $this->input('section', '');
        $class   = $this->input('class', '');

        $where = []; $params = [];
        if ($search) {
            $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR st.student_id LIKE ?)";
            $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
        }
        if ($section) { $where[] = "st.section_id = ?"; $params[] = $section; }
        if ($class)   { $where[] = "st.class_id = ?";   $params[] = $class; }

        // Section scope: non-super_admin only sees their section
        [$sf, $sp] = Auth::sectionWhere('st.section_id');
        if ($sf) { $where[] = $sf; $params = array_merge($params, $sp); }

        $students = (new Student)->all($where ? implode(' AND ', $where) : '', $params);

        // Unfiltered section counts for stat cards — always show real totals
        $sectionCounts = $db->query("
            SELECT s.id, s.name, COUNT(st.id) as total
            FROM sections s
            LEFT JOIN students st ON st.section_id = s.id
            GROUP BY s.id, s.name ORDER BY s.id
        ")->fetchAll();

        // Sections list: scoped for non-super_admin
        $sid = Auth::sectionId();
        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();

            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes = $clsStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections")->fetchAll();
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name")->fetchAll();
        }
        $settings = $this->settings();

        $ajax = $this->input('ajax') === '1';
        if ($ajax) {
            $this->viewPartial('students/_table', compact('students', 'sections', 'classes', 'search', 'section', 'class', 'settings', 'sectionCounts'));
        } else {
            $this->view('students/index', compact('students', 'sections', 'classes', 'search', 'section', 'class', 'settings', 'sectionCounts'));
        }
    }

    public function create(): void
    {
        Gate::requireAny('students.create', 'super_admin', 'principal');
        $db = \Database::connect();
        $sid = Auth::sectionId();
        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes = $clsStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name")->fetchAll();
        }
        $settings = $this->settings();
        $this->view('students/form', compact('sections', 'classes', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('students.create', 'super_admin', 'principal');
        $db        = \Database::connect();
        $classId   = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        // Force section to match class section if class is selected
        if ($classId) {
            $clsStmt = $db->prepare("SELECT section_id FROM classes WHERE id = ?");
            $clsStmt->execute([$classId]);
            $derivedSectionId = $clsStmt->fetchColumn();
            if ($derivedSectionId) $sectionId = (int)$derivedSectionId;
        }

        $secStmt   = $db->prepare("SELECT * FROM sections WHERE id=?");
        $secStmt->execute([$sectionId]);
        $sec      = $secStmt->fetch();
        $password = !empty($_POST['password']) ? $_POST['password'] : bin2hex(random_bytes(8));

        try {
            $userId = (new \models\User)->createWithRole([
                'first_name'    => $this->input('first_name'),
                'last_name'     => $this->input('last_name'),
                'email'         => $this->input('email'),
                'phone'         => $this->input('phone'),
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]),
                'section_id'    => $sectionId ?: null,
                'gender'        => $this->input('gender') ?: null,
                'date_of_birth' => $this->input('date_of_birth') ?: null,
                'is_active'     => 1,
                'organization_id' => 1,
            ], 7, [
                'class_id'      => $classId ?: null,
                'section_id'    => $sectionId ?: null,
                'section_name'  => $sec['name'] ?? 'STU',
                'date_of_birth' => $this->input('date_of_birth') ?: null,
                'gender'        => $this->input('gender') ?: null,
                'address'       => $this->input('address'),
            ]);

            if (!empty($_FILES['avatar']['name'])) {
                $avatar = $this->handleAvatar();
                if ($avatar) $db->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$avatar, $userId]);
            }

            $this->audit('Student admitted: user_id=' . $userId, 'students');
            $_SESSION['success'] = 'Student admitted successfully.';

            // Optional guardian link at admission time (skippable)
            $parentMode = $this->input('parent_mode');
            if ($parentMode === 'existing' || $parentMode === 'new') {
                $newStStmt = $db->prepare("SELECT id FROM students WHERE user_id=?");
                $newStStmt->execute([$userId]);
                $newStudentId = (int)$newStStmt->fetchColumn();

                if ($newStudentId) {
                    try {
                        $this->attachParent($db, $newStudentId, [
                            'mode'           => $parentMode,
                            'parent_user_id' => (int)$this->input('parent_user_id'),
                            'first_name'     => $this->input('parent_first_name'),
                            'last_name'      => $this->input('parent_last_name'),
                            'email'          => $this->input('parent_email'),
                            'phone'          => $this->input('parent_phone'),
                            'relation'       => $this->input('parent_relation'),
                        ]);
                        $this->audit('Linked guardian at admission', 'students', ['student_id' => $newStudentId]);
                    } catch (\Throwable $e) {
                        error_log('Attach parent at admission failed: ' . $e->getMessage());
                        $_SESSION['success'] = 'Student admitted, but the guardian link failed: '
                            . $e->getMessage() . ' You can link a guardian from the student profile.';
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Student Store Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to save. Please try again.';
        }

        $this->redirect('/students');
    }

    public function edit(int $id): void
    {
        Auth::require();
        $canEdit = Auth::hasAnyRole('super_admin', 'principal', 'vice_principal', 'admin')
                   || Auth::isClassMaster();
        if (!$canEdit) {
            http_response_code(403); require APP . '/views/403.php'; exit;
        }

        $student  = (new Student)->findWithUser($id);
        if (!$student) {
            $this->notFound();
        }

        $db       = \Database::connect();
        
        // Ensure section_id matches class's section_id for the form
        if ($student['class_id']) {
            $stmt = $db->prepare("SELECT section_id FROM classes WHERE id = ?");
            $stmt->execute([$student['class_id']]);
            $classSectionId = $stmt->fetchColumn();
            if ($classSectionId && (int)$student['section_id'] !== (int)$classSectionId) {
                $student['section_id'] = $classSectionId;
            }
        }

        // Class master can only edit students in their own class
        if (Auth::isClassMaster() && !Auth::hasAnyRole('super_admin', 'principal', 'vice_principal', 'admin')) {
            if ((int)$student['class_id'] !== (int)Auth::classMasterId()) {
                $_SESSION['error'] = 'You can only edit students in your own class.';
                $this->redirect('/my-class/students');
            }
        }

        $sid = Auth::sectionId();
        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes = $clsStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections")->fetchAll();
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id = c.section_id ORDER BY s.name, c.name")->fetchAll();
        }
        $settings = $this->settings();
        $this->view('students/form', compact('student', 'sections', 'classes', 'settings'));
    }

    public function update(int $id): void
    {
        Auth::require();
        $canEdit = Auth::hasAnyRole('super_admin', 'principal', 'vice_principal', 'admin')
                   || Auth::isClassMaster();
        if (!$canEdit) {
            http_response_code(403); require APP . '/views/403.php'; exit;
        }

        $student = (new Student)->findWithUser($id);
        if (!$student) {
            $_SESSION['error'] = 'Student record not found.';
            $this->redirect('/students');
        }

        // Enforce section boundary
        $allowed = Auth::sectionId();
        if ($allowed !== null && (int)$student['section_id'] !== $allowed) {
            $_SESSION['error'] = 'Access denied to this student.';
            $this->redirect('/students');
        }

        $db = \Database::connect();
        $classId   = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        // Force section to match class section if class is selected
        if ($classId) {
            $clsStmt = $db->prepare("SELECT section_id FROM classes WHERE id = ?");
            $clsStmt->execute([$classId]);
            $derivedSectionId = $clsStmt->fetchColumn();
            if ($derivedSectionId) $sectionId = (int)$derivedSectionId;
        }

        $db->beginTransaction();
        try {
            $dob    = $this->input('date_of_birth') ?: null;
            $gender = $this->input('gender') ?: null;

            $userData = [
                'first_name'    => $this->input('first_name'),
                'last_name'     => $this->input('last_name'),
                'email'         => $this->input('email'),
                'phone'         => $this->input('phone'),
                'section_id'    => $sectionId ?: null,
                'gender'        => $gender,
                'date_of_birth' => $dob,
                'is_active'     => (int)$this->input('is_active', 1),
            ];
            
            if (!empty($_POST['password'])) {
                $userData['password_hash'] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            }
            
            $avatar = $this->handleAvatar();
            if ($avatar) $userData['avatar'] = $avatar;

            (new User)->update($student['user_id'], $userData);
            (new Student)->update($id, [
                'class_id'      => $classId ?: null,
                'section_id'    => $sectionId ?: null,
                'date_of_birth' => $dob,
                'gender'        => $gender,
                'address'       => $this->input('address'),
            ]);

            $db->commit();
            $_SESSION['success'] = 'Student updated successfully.';
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log("Student Update Error: " . $e->getMessage());
            $_SESSION['error'] = 'Update failed. Please try again.';
        }

        $this->redirect('/students');
    }

    public function profile(int $id): void
    {
        Auth::require();
        $student = (new Student)->findWithUser($id);
        if (!$student) $this->redirect('/students');
        $parents  = (new Student)->parents($id);
        $results  = (new Student)->recentResults($id);
        $settings = $this->settings();
        $this->view('students/profile', compact('student', 'parents', 'results', 'settings'));
    }

    // -------------------------------------------------------
    // Guardian linking — fixes the "student has no parent contact"
    // data gap left by direct admission (bypasses online registration,
    // which links a parent automatically).
    // -------------------------------------------------------

    public function linkParent(int $id): void
    {
        Gate::requireAny('students.edit', 'super_admin', 'principal', 'accountant');
        $db      = \Database::connect();
        $student = (new Student)->findWithUser($id);
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('/students');
        }

        try {
            $this->attachParent($db, $id, [
                'mode'           => $this->input('mode'),
                'parent_user_id' => (int)$this->input('parent_user_id'),
                'first_name'     => $this->input('first_name'),
                'last_name'      => $this->input('last_name'),
                'email'          => $this->input('email'),
                'phone'          => $this->input('phone'),
                'relation'       => $this->input('relation'),
            ]);
            $this->audit('Linked guardian to student', 'students', ['student_id' => $id]);
            $_SESSION['success'] = 'Guardian linked.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        $this->redirect('/students/' . $id . '/profile');
    }

    /**
     * Links an existing parent user (mode=existing, parent_user_id) or creates a
     * new parent user + parents row (mode=new) and links them to the student via
     * student_parents. Throws on validation failure or a duplicate link — callers
     * catch and surface the message.
     */
    private function attachParent(\PDO $db, int $studentId, array $data): void
    {
        $relation = trim((string)($data['relation'] ?? '')) ?: 'Parent';

        if (($data['mode'] ?? '') === 'existing') {
            $userId = (int)($data['parent_user_id'] ?? 0);
            if (!$userId) throw new \Exception('Select a parent to link.');

            $stmt = $db->prepare("SELECT id FROM parents WHERE user_id=?");
            $stmt->execute([$userId]);
            $parentId = $stmt->fetchColumn();
            if (!$parentId) throw new \Exception('That account is not a registered parent.');
        } elseif (($data['mode'] ?? '') === 'new') {
            $first = trim((string)($data['first_name'] ?? ''));
            $email = trim((string)($data['email'] ?? ''));
            if ($first === '' || $email === '') {
                throw new \Exception('Guardian first name and email are required.');
            }

            $roles = $db->query("SELECT id, name FROM roles")->fetchAll(\PDO::FETCH_KEY_PAIR);
            $parentRoleId = array_search('parent', $roles, true);
            if ($parentRoleId === false) throw new \Exception('Parent role is not configured.');

            $password = bin2hex(random_bytes(8));
            $userId = (new User)->createWithRole([
                'first_name'    => $first,
                'last_name'     => trim((string)($data['last_name'] ?? '')),
                'email'         => $email,
                'phone'         => trim((string)($data['phone'] ?? '')) ?: null,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'is_active'     => 1,
                'organization_id' => 1,
            ], (int)$parentRoleId);

            $stmt = $db->prepare("SELECT id FROM parents WHERE user_id=?");
            $stmt->execute([$userId]);
            $parentId = $stmt->fetchColumn();
        } else {
            throw new \Exception('Choose whether to link an existing parent or add a new one.');
        }

        try {
            $db->prepare("INSERT INTO student_parents (student_id, parent_id, relation) VALUES (?,?,?)")
               ->execute([$studentId, $parentId, $relation]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new \Exception('This parent is already linked to this student.');
            }
            throw $e;
        }
    }

    public function toggleStatus(int $id): void
    {
        Gate::requireAny('students.edit', 'super_admin', 'principal');
        $student = (new Student)->findWithUser($id);
        if ($student) {
            $allowed = Auth::sectionId();
            if ($allowed !== null && (int)$student['section_id'] !== $allowed) {
                $_SESSION['error'] = 'Access denied to this student.';
                $this->redirect('/students');
            }
            (new User)->update($student['user_id'], ['is_active' => $student['is_active'] ? 0 : 1]);
            $_SESSION['success'] = 'Student status updated.';
        }
        $this->redirect('/students');
    }

    public function delete(int $id): void
    {
        Gate::require('students.delete');
        $student = (new Student)->findWithUser($id);
        if ($student) {
            $allowed = Auth::sectionId();
            if ($allowed !== null && (int)$student['section_id'] !== $allowed) {
                $_SESSION['error'] = 'Access denied to this student.';
                $this->redirect('/students');
            }
            (new User)->delete($student['user_id']);
            $this->audit('Student deleted: ' . ($student['student_id'] ?? $id), 'students');
            $_SESSION['success'] = 'Student deleted.';
        }
        $this->redirect('/students');
    }

    public function promotePage(): void
    {
        Gate::requireAny('students.promote', 'super_admin', 'principal');
        $db  = \Database::connect();
        $sid = \middleware\Auth::sectionId();

        if ($sid) {
            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes = $clsStmt->fetchAll();
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
        } else {
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
            $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        }

        // Load promotion chains
        $chain = [];
        $chainStmt = $db->query("SELECT pc.*, c.name AS class_name, c.arm, s.name AS section_name FROM promotion_chains pc JOIN classes c ON c.id=pc.class_id JOIN sections s ON s.id=pc.section_id ORDER BY s.name, pc.stage_order")->fetchAll();
        foreach ($chainStmt as $row) {
            $chain[$row['section_id']][] = $row;
        }

        // Auto-detect chain for sections that don't have one configured
        if (!empty($classes)) {
            $classIds = array_column($classes, 'id');
            $placeholders = implode(',', array_fill(0, count($classIds), '?'));
            $chk = $db->prepare("SELECT class_id FROM promotion_chains WHERE class_id IN ($placeholders)");
            $chk->execute($classIds);
            $configured = $chk->fetchAll(\PDO::FETCH_COLUMN);
        } else {
            $configured = [];
        }

        // Students in selected from-class
        $students = [];
        $fromClassId = (int)$this->input('from_class_id');
        if ($fromClassId) {
            $fromSectionId = null;
            foreach ($classes as $c) {
                if ((int)$c['id'] === $fromClassId) {
                    $fromSectionId = (int)$c['section_id'];
                    break;
                }
            }
            $stuStmt = $db->prepare(
                "SELECT st.*, u.first_name, u.last_name, u.email
                 FROM students st JOIN users u ON u.id=st.user_id
                 WHERE st.class_id = ? AND u.is_active = 1
                 ORDER BY u.first_name"
            );
            $stuStmt->execute([$fromClassId]);
            $students = $stuStmt->fetchAll();

            // Determine suggested target class from chain
            $suggestedToId = 0;
            if ($fromSectionId) {
                $chainStmt = $db->prepare("SELECT class_id FROM promotion_chains WHERE section_id=? ORDER BY stage_order");
                $chainStmt->execute([$fromSectionId]);
                $ordered = $chainStmt->fetchAll(\PDO::FETCH_COLUMN);
                $pos = array_search($fromClassId, $ordered);
                if ($pos !== false && isset($ordered[$pos + 1])) {
                    $suggestedToId = (int)$ordered[$pos + 1];
                }
            }
        }

        $settings = $this->settings();
        $this->view('students/promote', compact('classes', 'sections', 'settings', 'chain', 'students', 'fromClassId', 'suggestedToId'));
    }

    public function promote(): void
    {
        Gate::requireAny('students.promote', 'super_admin', 'principal');
        $db = \Database::connect();
        $fromClassId = (int)$this->input('from_class_id');
        $actions = $_POST['action'] ?? [];

        if (empty($actions)) {
            $_SESSION['error'] = 'No students selected for promotion.';
            $this->redirect('/students/promote?from_class_id=' . $fromClassId);
        }

        $success = 0; $errors = [];
        foreach ($actions as $studentId => $data) {
            $action = $data['action'] ?? 'repeat';
            $studentId = (int)$studentId;
            if (!$studentId) continue;

            try {
                if ($action === 'repeat') {
                    // Stay in same class — no change
                    $success++;
                } elseif ($action === 'promote' || $action === 'demote') {
                    $targetClassId = (int)($data['target_class_id'] ?? 0);
                    if (!$targetClassId) {
                        $errors[] = "Student #{$studentId}: no target class.";
                        continue;
                    }
                    $clsStmt = $db->prepare("SELECT section_id FROM classes WHERE id=?");
                    $clsStmt->execute([$targetClassId]);
                    $targetSectionId = $clsStmt->fetchColumn();
                    if (!$targetSectionId) {
                        $errors[] = "Student #{$studentId}: invalid target class.";
                        continue;
                    }
                    $db->prepare("UPDATE students SET class_id=?, section_id=? WHERE id=?")
                       ->execute([$targetClassId, $targetSectionId, $studentId]);
                    $success++;
                } elseif ($action === 'transfer') {
                    $targetClassId = (int)($data['target_class_id'] ?? 0);
                    $targetSectionId = (int)($data['target_section_id'] ?? 0);
                    if (!$targetClassId || !$targetSectionId) {
                        $errors[] = "Student #{$studentId}: target section and class required.";
                        continue;
                    }
                    $db->prepare("UPDATE students SET class_id=?, section_id=? WHERE id=?")
                       ->execute([$targetClassId, $targetSectionId, $studentId]);
                    $success++;
                }
            } catch (\Throwable $e) {
                $errors[] = "Student #{$studentId}: " . $e->getMessage();
            }
        }

        $msg = "{$success} student(s) processed.";
        if (!empty($errors)) $msg .= " Errors: " . implode('; ', $errors);
        $_SESSION['success'] = $msg;
        $this->redirect('/students/promote?from_class_id=' . $fromClassId);
    }

    public function saveChain(): void
    {
        Gate::requireAny('students.promote', 'super_admin', 'principal');
        $db = \Database::connect();
        $sectionId = (int)$this->input('section_id');
        $classIds  = $_POST['class_ids'] ?? [];

        if (!$sectionId || empty($classIds)) {
            $_SESSION['error'] = 'Section and at least one class are required.';
            $this->redirect('/students/promote');
        }

        $db->beginTransaction();
        try {
            $db->prepare("DELETE FROM promotion_chains WHERE section_id=?")->execute([$sectionId]);
            $stmt = $db->prepare("INSERT INTO promotion_chains (section_id, class_id, stage_order) VALUES (?,?,?)");
            foreach ($classIds as $order => $classId) {
                $stmt->execute([$sectionId, (int)$classId, (int)$order + 1]);
            }
            $db->commit();
            $_SESSION['success'] = 'Promotion chain saved.';
        } catch (\Throwable $e) {
            $db->rollBack();
            $_SESSION['error'] = 'Failed to save chain: ' . $e->getMessage();
        }
        $this->redirect('/students/promote');
    }

    public function examCard(int $id): void
    {
        Auth::require();
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT st.*, u.first_name, u.last_name, u.avatar,
                    c.name AS class_name, c.arm, sec.name AS section_name
             FROM students st
             JOIN users u      ON u.id  = st.user_id
             JOIN classes c    ON c.id  = st.class_id
             JOIN sections sec ON sec.id = st.section_id
             WHERE st.id = ?"
        );
        $stmt->execute([$id]);
        $student = $stmt->fetch();
        if (!$student) $this->redirect('/students');

        $term = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id WHERE t.is_active=1 LIMIT 1")->fetch();

        // Subjects for this class
        $subjects = $db->prepare(
            "SELECT sub.name, sub.code FROM class_subjects cs JOIN subjects sub ON sub.id=cs.subject_id WHERE cs.class_id=? ORDER BY sub.name"
        );
        $subjects->execute([$student['class_id']]);
        $subjects = $subjects->fetchAll();

        $settings = $this->settings();
        require APP . '/views/students/exam_card.php';
        exit;
    }

    public function idCard(int $id): void
    {
        Auth::require();
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT st.*, u.first_name, u.last_name, u.avatar, u.email,
                    c.name AS class_name, c.arm, sec.name AS section_name
             FROM students st
             JOIN users u    ON u.id  = st.user_id
             JOIN classes c  ON c.id  = st.class_id
             JOIN sections sec ON sec.id = st.section_id
             WHERE st.id = ?"
        );
        $stmt->execute([$id]);
        $student  = $stmt->fetch();
        if (!$student) $this->redirect('/students');
        $settings = $this->settings();
        // standalone print page — no layout
        require APP . '/views/students/id_card.php';
        exit;
    }

    private function handleAvatar(): ?string
    {
        if (empty($_FILES['avatar']['name'])) return null;
        if (!$this->validateFileSize($_FILES['avatar'], 5)) return null;
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) return null;
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'])) return null;
        $name = 'student_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['avatar']['tmp_name'], ROOT . '/public/images/' . $name);
        return $name;
    }

    public function importForm(): void
    {
        Gate::requireAny('students.import', 'super_admin', 'principal');
        $db = \Database::connect();
        $sid = Auth::sectionId();
        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
            $clsStmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $clsStmt->execute([$sid]);
            $classes = $clsStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name")->fetchAll();
        }
        $settings = $this->settings();
        $this->view('students/import', compact('sections', 'classes', 'settings'));
    }

    public function importCsv(): void
    {
        Gate::requireAny('students.import', 'super_admin', 'principal');
        $db       = \Database::connect();
        $classId  = (int)$this->input('class_id');
        $sectionId = (int)$this->input('section_id');

        if (!$classId || !$sectionId) {
            $_SESSION['error'] = 'Class and Section are required.';
            $this->redirect('/students/import');
        }

        // Force section to match class section
        $clsStmt = $db->prepare("SELECT section_id FROM classes WHERE id=?");
        $clsStmt->execute([$classId]);
        $derivedSectionId = $clsStmt->fetchColumn();
        if ($derivedSectionId) $sectionId = (int)$derivedSectionId;

        $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
        $secStmt->execute([$sectionId]);
        $section = $secStmt->fetch();
        if (!$section) {
            $_SESSION['error'] = 'Invalid section.';
            $this->redirect('/students/import');
        }

        if (empty($_FILES['csv_file']['tmp_name']) || !is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $_SESSION['error'] = 'Please upload a CSV file.';
            $this->redirect('/students/import');
        }

        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        if (!$handle) {
            $_SESSION['error'] = 'Failed to read uploaded file.';
            $this->redirect('/students/import');
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            $_SESSION['error'] = 'CSV file appears empty or has no header row.';
            $this->redirect('/students/import');
        }

        $header = array_map('trim', $header);
        $results = [];
        $rowNum = 0;
        $successCount = 0;
        $errorCount = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            $data = array_combine($header, array_map('trim', $row));

            $firstName = $data['first_name'] ?? '';
            $email     = $data['email'] ?? '';

            if ($firstName === '' || $email === '') {
                $results[] = ['row' => $rowNum, 'name' => $firstName ?: 'N/A', 'email' => $email ?: 'N/A', 'status' => 'error', 'message' => 'Missing first_name or email'];
                $errorCount++;
                continue;
            }

            $db->beginTransaction();
            try {
                $password = !empty($data['password']) ? $data['password'] : bin2hex(random_bytes(8));
                $userId = (new \models\User)->createWithRole([
                    'first_name'    => $firstName,
                    'last_name'     => $data['last_name'] ?? '',
                    'email'         => $email,
                    'phone'         => $data['phone'] ?? '',
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                    'section_id'    => $sectionId,
                    'gender'        => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'is_active'     => 1,
                    'organization_id' => 1,
                ], 7, [
                    'class_id'      => $classId,
                    'section_id'    => $sectionId,
                    'section_name'  => $section['name'],
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'gender'        => $data['gender'] ?? null,
                    'address'       => $data['address'] ?? '',
                ]);

                $newStStmt = $db->prepare("SELECT id FROM students WHERE user_id=?");
                $newStStmt->execute([$userId]);
                $newStudentId = (int)$newStStmt->fetchColumn();

                // Parent linking
                $parentMode = strtolower(trim($data['parent_mode'] ?? 'skip'));
                if ($parentMode === 'existing' || $parentMode === 'new') {
                    $parentEmail = trim($data['parent_email'] ?? '');
                    $parentPhone = trim($data['parent_phone'] ?? '');

                    if ($parentMode === 'existing') {
                        $lookupStmt = $db->prepare(
                            "SELECT u.id FROM users u
                             JOIN user_roles ur ON ur.user_id = u.id
                             JOIN roles r ON r.id = ur.role_id AND r.name = 'parent'
                             WHERE u.email = ? OR (u.phone IS NOT NULL AND u.phone = ?)
                             LIMIT 1"
                        );
                        $lookupStmt->execute([$parentEmail, $parentPhone]);
                        $parentUserId = $lookupStmt->fetchColumn();

                        if ($parentUserId) {
                            $this->attachParent($db, $newStudentId, [
                                'mode'           => 'existing',
                                'parent_user_id' => (int)$parentUserId,
                                'relation'       => trim($data['parent_relation'] ?? 'Parent'),
                            ]);
                        } else {
                            $db->rollBack();
                            $results[] = ['row' => $rowNum, 'name' => $firstName, 'email' => $email, 'status' => 'error', 'message' => "Parent not found (email/phone: {$parentEmail}/{$parentPhone})"];
                            $errorCount++;
                            continue;
                        }
                    } else {
                        $parentFirstName = trim($data['parent_first_name'] ?? '');
                        if ($parentFirstName === '' || $parentEmail === '') {
                            $db->rollBack();
                            $results[] = ['row' => $rowNum, 'name' => $firstName, 'email' => $email, 'status' => 'error', 'message' => 'parent_first_name and parent_email required for new parent'];
                            $errorCount++;
                            continue;
                        }
                        $this->attachParent($db, $newStudentId, [
                            'mode'       => 'new',
                            'first_name' => $parentFirstName,
                            'last_name'  => trim($data['parent_last_name'] ?? ''),
                            'email'      => $parentEmail,
                            'phone'      => $parentPhone,
                            'relation'   => trim($data['parent_relation'] ?? 'Parent'),
                        ]);
                    }
                }

                $db->commit();
                $results[] = ['row' => $rowNum, 'name' => $firstName, 'email' => $email, 'status' => 'success', 'message' => ''];
                $successCount++;
            } catch (\Throwable $e) {
                $db->rollBack();
                $results[] = ['row' => $rowNum, 'name' => $firstName, 'email' => $email, 'status' => 'error', 'message' => $e->getMessage()];
                $errorCount++;
            }
        }

        fclose($handle);

        $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name")->fetchAll();
        $settings = $this->settings();
        $this->view('students/import', compact('sections', 'classes', 'settings', 'results', 'successCount', 'errorCount', 'classId', 'sectionId'));
    }
}
