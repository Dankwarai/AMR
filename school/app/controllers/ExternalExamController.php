<?php
namespace controllers;

use models\ExternalExamType;
use middleware\Auth;
use helpers\Gate;

class ExternalExamController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal');
        $types = (new ExternalExamType)->all();
        $settings = $this->settings();
        $this->view('external_exams/index', compact('types', 'settings'));
    }

    public function grading(int $typeId): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal');
        $type = (new ExternalExamType)->find($typeId);
        if (!$type) $this->redirect('/external-exams');
        $scale = (new ExternalExamType)->gradingScale($typeId);
        $settings = $this->settings();
        $this->view('external_exams/grading', compact('type', 'scale', 'settings'));
    }

    public function storeGrading(int $typeId): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal');
        $db = \Database::connect();
        $grades = $this->input('grade');
        $minScores = $this->input('min_score');
        $maxScores = $this->input('max_score');
        $remarks = $this->input('remark');
        $points = $this->input('grade_point');

        if (is_array($grades)) {
            $db->prepare("DELETE FROM external_grading_scales WHERE external_type_id = ?")->execute([$typeId]);
            $stmt = $db->prepare("INSERT INTO external_grading_scales (external_type_id, grade, min_score, max_score, remark, grade_point) VALUES (?,?,?,?,?,?)");
            for ($i = 0; $i < count($grades); $i++) {
                if (!empty(trim($grades[$i]))) {
                    $stmt->execute([$typeId, $grades[$i], (int)($minScores[$i] ?? 0), (int)($maxScores[$i] ?? 0), $remarks[$i] ?? '', !empty($points[$i]) ? (float)$points[$i] : null]);
                }
            }
        }

        $this->audit("Updated grading scale for external exam type #$typeId", 'external_exam');
        $_SESSION['success'] = 'Grading scale updated.';
        $this->redirect('/external-exams/' . $typeId . '/grading');
    }

    public function storeType(): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal');
        (new ExternalExamType)->insert([
            'name' => strtoupper($this->input('name')),
            'description' => $this->input('description'),
        ]);
        $_SESSION['success'] = 'External exam type added.';
        $this->redirect('/external-exams');
    }

    public function toggleType(int $id): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal');
        $type = (new ExternalExamType)->find($id);
        if ($type) {
            (new ExternalExamType)->update($id, ['is_active' => $type['is_active'] ? 0 : 1]);
        }
        $this->redirect('/external-exams');
    }
}
