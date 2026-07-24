<?php
namespace models;

class AffectiveScore extends \Model
{
    protected string $table = 'affective_scores';

    public function forStudent(int $studentId, int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT as2.*, at.name AS trait_name, at.category
             FROM affective_scores as2
             JOIN affective_traits at ON at.id = as2.trait_id
             WHERE as2.student_id = ? AND as2.term_id = ?
             ORDER BY at.category, at.name"
        );
        $stmt->execute([$studentId, $termId]);
        return $stmt->fetchAll();
    }

    public function upsert(array $data): void
    {
        $this->db->prepare(
            "INSERT INTO affective_scores (student_id, term_id, trait_id, score, remark, recorded_by)
             VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE score = VALUES(score), remark = VALUES(remark), recorded_by = VALUES(recorded_by)"
        )->execute([
            $data['student_id'],
            $data['term_id'],
            $data['trait_id'],
            $data['score'],
            $data['remark'] ?? null,
            $data['recorded_by'] ?? null,
        ]);
    }
}
