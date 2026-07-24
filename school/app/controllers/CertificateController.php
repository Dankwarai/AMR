<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class CertificateController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal');
        $db       = \Database::connect();
        $settings = $this->settings();
        $sessions = $db->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
        $sid = Auth::sectionId();
        if ($sid) {
            $classes = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
            $classes->execute([$sid]);
            $classes = $classes->fetchAll();
            $sections = $db->prepare("SELECT * FROM sections WHERE id=?");
            $sections->execute([$sid]);
            $sections = $sections->fetchAll();
        } else {
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
            $sections = $db->query("SELECT * FROM sections")->fetchAll();
        }
        $this->view('certificates/index', compact('sessions', 'classes', 'sections', 'settings'));
    }

    public function print(): void { $this->generate(); }

    public function generate(): void
    {
        Gate::requireAny('students.view', 'super_admin', 'principal');
        $db        = \Database::connect();
        $settings  = $this->settings();
        $sessionId = (int)$this->input('session_id');
        $classId   = (int)$this->input('class_id')   ?: null;
        $sectionId = (int)$this->input('section_id') ?: null;
        $type      = $this->input('cert_type') ?: 'Graduation';
        $issuedBy  = Auth::user()['id'];

        // Enforce section boundary
        $allowed = \middleware\Auth::sectionId();
        if ($allowed) {
            if ($classId) {
                $classCheck = $db->prepare("SELECT section_id FROM classes WHERE id=?");
                $classCheck->execute([$classId]);
                if ((int)$classCheck->fetchColumn() !== $allowed) {
                    $_SESSION['error'] = 'Access denied to this class.';
                    $this->redirect('/certificates');
                }
            }
            if ($sectionId && $sectionId !== $allowed) {
                $_SESSION['error'] = 'Access denied to this section.';
                $this->redirect('/certificates');
            }
            if (!$classId && !$sectionId) $sectionId = $allowed;
        }

        // Build student query
        $where = 's.id IS NOT NULL';
        $params = [];
        if ($classId)   { $where .= ' AND st.class_id=?';   $params[] = $classId; }
        elseif ($sectionId) { $where .= ' AND st.section_id=?'; $params[] = $sectionId; }

        $stmt = $db->prepare(
            "SELECT st.id AS student_id, u.first_name, u.last_name, u.avatar,
                    c.name AS class_name, c.arm, sec.name AS section_name
             FROM students st
             JOIN users u    ON u.id  = st.user_id
             JOIN classes c  ON c.id  = st.class_id
             JOIN sections sec ON sec.id = st.section_id
             WHERE {$where} AND u.is_active=1
             ORDER BY u.first_name"
        );
        $stmt->execute($params);
        $students = $stmt->fetchAll();

        $session = $db->prepare("SELECT * FROM academic_sessions WHERE id=?");
        $session->execute([$sessionId]);
        $session = $session->fetch();

        // Upsert certificate records
        foreach ($students as $s) {
            $db->prepare(
                "INSERT IGNORE INTO certificates (student_id, type, session_id, issued_by) VALUES (?,?,?,?)"
            )->execute([$s['student_id'], $type, $sessionId, $issuedBy]);
        }

        // Render standalone (no layout)
        extract(compact('students', 'session', 'type', 'settings'));
        require APP . '/views/certificates/print.php';
        exit;
    }
}