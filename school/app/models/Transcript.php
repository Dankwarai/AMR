<?php
namespace models;

class Transcript extends \Model
{
    protected string $table = 'transcripts';

    public function forStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, u.first_name, u.last_name
             FROM transcripts t
             JOIN users u ON u.id = t.generated_by
             WHERE t.student_id = ?
             ORDER BY t.generated_at DESC"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function generate(int $studentId, int $generatedBy, array $sessionIds): int
    {
        return $this->insert([
            'student_id' => $studentId,
            'generated_by' => $generatedBy,
            'session_ids' => json_encode($sessionIds),
        ]);
    }

    public function getData(int $transcriptId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, st.student_id AS reg_no,
                    u2.first_name AS student_first, u2.last_name AS student_last,
                    gen.first_name AS gen_first, gen.last_name AS gen_last,
                    c.name AS class_name, c.arm,
                    sec.name AS section_name
             FROM transcripts t
             JOIN students st ON st.id = t.student_id
             JOIN users u2 ON u2.id = st.user_id
             JOIN users gen ON gen.id = t.generated_by
             LEFT JOIN classes c ON c.id = st.class_id
             LEFT JOIN sections sec ON sec.id = st.section_id
             WHERE t.id = ?"
        );
        $stmt->execute([$transcriptId]);
        $transcript = $stmt->fetch();
        if (!$transcript) return null;

        $sessionIds = json_decode($transcript['session_ids'], true) ?? [];
        $sessionPlaceholders = implode(',', array_fill(0, count($sessionIds), '?'));

        $terms = $this->db->prepare(
            "SELECT t.id AS term_id, t.name AS term_name, a.name AS session_name, a.id AS session_id
             FROM terms t
             JOIN academic_sessions a ON a.id = t.session_id
             WHERE a.id IN ($sessionPlaceholders)
             ORDER BY a.id, t.id"
        );
        $terms->execute($sessionIds);
        $termRows = $terms->fetchAll();

        $results = [];
        foreach ($termRows as $term) {
            $stmt2 = $this->db->prepare(
                "SELECT r.*, sub.name AS subject_name
                 FROM results r
                 JOIN subjects sub ON sub.id = r.subject_id
                 WHERE r.student_id = ? AND r.term_id = ? AND r.is_approved = 1
                 ORDER BY sub.name"
            );
            $stmt2->execute([$studentId, $term['term_id']]);
            $termResults = $stmt2->fetchAll();

            $gpaStmt = $this->db->prepare("SELECT gpa FROM cumulative_gpa WHERE student_id = ? AND term_id = ?");
            $gpaStmt->execute([$studentId, $term['term_id']]);
            $gpa = $gpaStmt->fetchColumn();

            $results[] = [
                'term' => $term,
                'results' => $termResults,
                'gpa' => $gpa ? round((float)$gpa, 2) : 'N/A',
            ];
        }

        $cgpaStmt = $this->db->prepare("SELECT AVG(gpa) FROM cumulative_gpa WHERE student_id = ?");
        $cgpaStmt->execute([$studentId]);
        $cgpa = $cgpaStmt->fetchColumn();

        $transcript['terms_data'] = $results;
        $transcript['cgpa'] = $cgpa ? round((float)$cgpa, 2) : 'N/A';
        return $transcript;
    }
}
