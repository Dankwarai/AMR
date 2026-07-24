<?php
namespace models;

class ExternalExamType extends \Model
{
    protected string $table = 'external_exam_types';

    public function active(): array
    {
        return $this->all('is_active = 1');
    }

    public function gradingScale(int $typeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM external_grading_scales WHERE external_type_id = ? ORDER BY min_score DESC"
        );
        $stmt->execute([$typeId]);
        return $stmt->fetchAll();
    }

    public function computeExternalGrade(int $typeId, int $score): ?array
    {
        $scale = $this->gradingScale($typeId);
        foreach ($scale as $row) {
            if ($score >= $row['min_score'] && $score <= $row['max_score']) {
                return $row;
            }
        }
        return null;
    }
}
