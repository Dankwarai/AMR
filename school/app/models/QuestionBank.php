<?php
namespace models;

class QuestionBank extends \Model
{
    protected string $table = 'question_bank';

    public function findBySubject(int $subjectId, string $difficulty = ''): array
    {
        $where = 'subject_id = ?';
        $params = [$subjectId];
        if ($difficulty) {
            $where .= ' AND difficulty = ?';
            $params[] = $difficulty;
        }
        return $this->all($where, $params);
    }

    public function forExam(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT q.*, eq.sort_order
             FROM question_bank q
             JOIN exam_question_bank_links eq ON eq.question_id = q.id
             WHERE eq.exam_id = ?
             ORDER BY eq.sort_order"
        );
        $stmt->execute([$examId]);
        return $stmt->fetchAll();
    }

    public function linkToExam(int $examId, array $questionIds): void
    {
        $this->db->prepare("DELETE FROM exam_question_bank_links WHERE exam_id = ?")->execute([$examId]);
        $stmt = $this->db->prepare("INSERT INTO exam_question_bank_links (exam_id, question_id, sort_order) VALUES (?,?,?)");
        foreach ($questionIds as $i => $qid) {
            $stmt->execute([$examId, (int)$qid, $i]);
        }
    }

    public function unlinkFromExam(int $examId, int $questionId): void
    {
        $this->db->prepare("DELETE FROM exam_question_bank_links WHERE exam_id = ? AND question_id = ?")
            ->execute([$examId, $questionId]);
    }
}
