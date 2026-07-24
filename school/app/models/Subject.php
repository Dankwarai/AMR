<?php
namespace models;

class Subject extends \Model
{
    protected string $table = 'subjects';

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT sub.*, s.name AS section_name
                FROM subjects sub
                JOIN sections s ON s.id = sub.section_id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " ORDER BY s.name, sub.name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
