<?php
namespace controllers;

use models\AffectiveTrait;
use models\AffectiveScore;
use middleware\Auth;
use helpers\Gate;

class AffectiveController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('results.view', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $db = \Database::connect();
        $classId = (int)$this->input('class_id');
        $termId = (int)$this->input('term_id');
        $sectionId = Auth::sectionId();
        $user = Auth::user();

        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $params = [];
            $q = "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                  JOIN sections s ON s.id=c.section_id
                  JOIN class_subjects cs ON cs.class_id = c.id
                  WHERE cs.teacher_id=?";
            $params[] = $user['id'];
            if ($sectionId) { $q .= " AND c.section_id=?"; $params[] = $sectionId; }
            $q .= " ORDER BY s.name, c.name";
            $classes = $db->prepare($q)->execute($params) ? [] : [];
            $stmt = $db->prepare($q);
            $stmt->execute($params);
            $classes = $stmt->fetchAll();
        } else {
            if ($sectionId) {
                $stmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY s.name, c.name");
                $stmt->execute([$sectionId]);
            } else {
                $stmt = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name, c.name");
            }
            $classes = $stmt->fetchAll();
        }
        $terms = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();

        $students = [];
        $traits = [];
        $scores = [];

        if ($classId && $termId) {
            $students = $db->prepare("SELECT st.id, u.first_name, u.last_name FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.first_name")->execute([$classId]) ? [] : [];
            $stmt = $db->prepare("SELECT st.id, u.first_name, u.last_name FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.first_name");
            $stmt->execute([$classId]);
            $students = $stmt->fetchAll();

            $traits = (new AffectiveTrait)->active();

            $scoreStmt = $db->prepare("SELECT * FROM affective_scores WHERE student_id IN (SELECT id FROM students WHERE class_id=?) AND term_id=?");
            $scoreStmt->execute([$classId, $termId]);
            foreach ($scoreStmt->fetchAll() as $s) {
                $scores[$s['student_id']][$s['trait_id']] = $s;
            }
        }

        $settings = $this->settings();
        $this->view('affective/index', compact('classes', 'terms', 'students', 'traits', 'scores', 'classId', 'termId', 'settings'));
    }

    public function save(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $classId = (int)$this->input('class_id');
        $termId = (int)$this->input('term_id');
        $model = new AffectiveScore;
        $user = Auth::user();
        $count = 0;

        foreach ($_POST['scores'] ?? [] as $studentId => $traits) {
            foreach ($traits as $traitId => $data) {
                $model->upsert([
                    'student_id' => (int)$studentId,
                    'term_id' => $termId,
                    'trait_id' => (int)$traitId,
                    'score' => in_array($data['score'] ?? '', ['A', 'B', 'C', 'D', 'E']) ? $data['score'] : 'B',
                    'remark' => $data['remark'] ?? '',
                    'recorded_by' => $user['id'],
                ]);
                $count++;
            }
        }

        $this->audit("Saved $count affective/psychomotor scores", 'affective', ['class_id' => $classId, 'term_id' => $termId]);
        $_SESSION['success'] = 'Affective & psychomotor scores saved.';
        $this->redirect("/affective?class_id=$classId&term_id=$termId");
    }

    public function traits(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal');
        $traits = (new AffectiveTrait)->all();
        $settings = $this->settings();
        $this->view('affective/traits', compact('traits', 'settings'));
    }

    public function storeTrait(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal');
        (new AffectiveTrait)->insert([
            'name' => $this->input('name'),
            'category' => $this->input('category'),
        ]);
        $_SESSION['success'] = 'Trait added.';
        $this->redirect('/affective/traits');
    }

    public function deleteTrait(int $id): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal');
        (new AffectiveTrait)->delete($id);
        $_SESSION['success'] = 'Trait deleted.';
        $this->redirect('/affective/traits');
    }
}
