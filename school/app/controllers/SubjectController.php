<?php
namespace controllers;

use models\Subject;
use middleware\Auth;
use helpers\Gate;

class SubjectController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('subjects.view', 'super_admin', 'principal', 'vice_principal', 'teacher');
        $db      = \Database::connect();
        $sid     = Auth::sectionId();
        $user    = Auth::user();
        $roles   = $user['roles'] ?? [$user['role'] ?? ''];
        $isTeacherOnly = in_array('teacher', $roles)
            && !array_intersect(['super_admin', 'principal', 'vice_principal'], $roles);

        if ($isTeacherOnly) {
            $subStmt = $db->prepare(
                "SELECT DISTINCT s.*, sec.name AS section_name FROM subjects s
                 JOIN sections sec ON sec.id=s.section_id
                 JOIN class_subjects cs ON cs.subject_id = s.id
                 WHERE cs.teacher_id = ?" . ($sid ? " AND s.section_id=?" : "") . "
                 ORDER BY s.name"
            );
            $subStmt->execute($sid ? [$user['id'], $sid] : [$user['id']]);
            $subjects = $subStmt->fetchAll();
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
        } elseif ($sid) {
            $subStmt = $db->prepare("SELECT s.*, sec.name AS section_name FROM subjects s JOIN sections sec ON sec.id=s.section_id WHERE s.section_id=? ORDER BY s.name");
            $subStmt->execute([$sid]);
            $subjects = $subStmt->fetchAll();

            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=?");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();
        } else {
            $subjects = (new Subject)->all();
            $sections = $db->query("SELECT * FROM sections")->fetchAll();
        }
        $settings = $this->settings();
        $this->view('subjects/index', compact('subjects', 'sections', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('subjects.create', 'super_admin', 'principal');
        (new Subject)->insert([
            'section_id' => (int)$this->input('section_id'),
            'name'       => $this->input('name'),
            'code'       => $this->input('code'),
            'category'   => $this->input('category') ?: null,
        ]);
        $_SESSION['success'] = 'Subject created.';
        $this->redirect('/subjects');
    }

    public function update(int $id): void
    {
        Gate::requireAny('subjects.edit', 'super_admin', 'principal');
        (new Subject)->update($id, [
            'section_id' => (int)$this->input('section_id'),
            'name'       => $this->input('name'),
            'code'       => $this->input('code'),
            'category'   => $this->input('category') ?: null,
        ]);
        $_SESSION['success'] = 'Subject updated.';
        $this->redirect('/subjects');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('subjects.delete', 'super_admin');
        (new Subject)->delete($id);
        $_SESSION['success'] = 'Subject deleted.';
        $this->redirect('/subjects');
    }
}
