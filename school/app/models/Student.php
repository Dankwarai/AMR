<?php
namespace models;

class Student extends \Model
{
    protected string $table = 'students';

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT st.*, u.first_name, u.last_name, u.email, u.phone, u.avatar, u.is_active, u.created_at,
                       c.name AS class_name, sec.name AS section_name
                FROM students st
                JOIN users u       ON u.id   = st.user_id
                LEFT JOIN classes c    ON c.id   = st.class_id
                LEFT JOIN sections sec ON sec.id = st.section_id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " ORDER BY u.first_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findWithUser(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT st.*, u.first_name, u.last_name, u.email, u.phone, u.avatar, u.is_active,
                    c.name AS class_name, sec.name AS section_name
             FROM students st
             JOIN users u          ON u.id   = st.user_id
             LEFT JOIN classes c       ON c.id   = st.class_id
             LEFT JOIN sections sec    ON sec.id = st.section_id
             WHERE st.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function parents(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.first_name, u.last_name, u.email, u.phone, sp.relation
             FROM student_parents sp
             JOIN parents p ON p.id = sp.parent_id
             JOIN users u   ON u.id = p.user_id
             WHERE sp.student_id = ?"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function recentResults(int $studentId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.total, r.grade, r.remark, sub.name AS subject, t.name AS term
             FROM results r
             JOIN subjects sub ON sub.id = r.subject_id
             JOIN terms t      ON t.id   = r.term_id
             WHERE r.student_id = ?
             ORDER BY r.id DESC LIMIT ?"
        );
        $stmt->execute([$studentId, $limit]);
        return $stmt->fetchAll();
    }

    public function generateStudentId(string $section): string
    {
        $prefix = strtoupper(substr($section, 0, 3));
        $year   = date('Y');
        $like   = "{$prefix}-{$year}-%";

        $nested = $this->db->inTransaction();
        if (!$nested) $this->db->beginTransaction();

        try {
            // Lock matching rows so concurrent calls can't pick the same sequence number
            $stmt = $this->db->prepare(
                "SELECT MAX(CAST(SUBSTRING_INDEX(student_id, '-', -1) AS UNSIGNED))
                 FROM students
                 WHERE student_id LIKE ?
                 FOR UPDATE"
            );
            $stmt->execute([$like]);
            $maxSeq = (int)$stmt->fetchColumn();

            do {
                $maxSeq++;
                $candidate = "{$prefix}-{$year}-" . str_pad((string)$maxSeq, 4, '0', STR_PAD_LEFT);
                $check = $this->db->prepare("SELECT COUNT(*) FROM students WHERE student_id = ?");
                $check->execute([$candidate]);
            } while ((int)$check->fetchColumn() > 0);

            if (!$nested) $this->db->commit();
            return $candidate;
        } catch (\Exception $e) {
            if (!$nested) $this->db->rollBack();
            throw $e;
        }
    }
}
