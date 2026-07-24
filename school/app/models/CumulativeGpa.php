<?php
namespace models;

class CumulativeGpa extends \Model
{
    protected string $table = 'cumulative_gpa';

    public function forStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT cg.*, t.name AS term_name, a.name AS session_name
             FROM cumulative_gpa cg
             JOIN terms t ON t.id = cg.term_id
             JOIN academic_sessions a ON a.id = t.session_id
             WHERE cg.student_id = ?
             ORDER BY t.id"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function computeGpa(int $studentId, int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.grade, gs.grade_point
             FROM results r
             JOIN grading_scales gs ON gs.grade = r.grade
             WHERE r.student_id = ? AND r.term_id = ? AND r.is_approved = 1"
        );
        $stmt->execute([$studentId, $termId]);
        $grades = $stmt->fetchAll();

        $totalPoints = 0;
        $totalSubjects = count($grades);

        foreach ($grades as $g) {
            $totalPoints += (float)($g['grade_point'] ?? 0);
        }

        $gpa = $totalSubjects > 0 ? round($totalPoints / $totalSubjects, 2) : 0.00;

        $this->db->prepare(
            "INSERT INTO cumulative_gpa (student_id, term_id, gpa, total_units)
             VALUES (?,?,?,?)
             ON DUPLICATE KEY UPDATE gpa = VALUES(gpa), total_units = VALUES(total_units)"
        )->execute([$studentId, $termId, $gpa, $totalSubjects]);

        return ['gpa' => $gpa, 'total_subjects' => $totalSubjects];
    }

    public function computeCgpa(int $studentId): float
    {
        $stmt = $this->db->prepare(
            "SELECT AVG(gpa) FROM cumulative_gpa WHERE student_id = ?"
        );
        $stmt->execute([$studentId]);
        return round((float)$stmt->fetchColumn(), 2);
    }
}
