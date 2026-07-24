<?php
class Model
{
    protected string $table = '';
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function all(string $where = '', array $params = []): array
    {
        $sql  = "SELECT * FROM {$this->table}";
        if ($where) $sql .= " WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function insert(array $data): int
    {
        $cols = implode(',', array_keys($data));
        $phs  = implode(',', array_fill(0, count($data), '?'));
        $stmt = $this->db->prepare("INSERT INTO {$this->table} ({$cols}) VALUES ({$phs})");
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $set  = implode(',', array_map(fn($k) => "{$k}=?", array_keys($data)));
        $stmt = $this->db->prepare("UPDATE {$this->table} SET {$set} WHERE id=?");
        $stmt->execute([...array_values($data), $id]);
    }

    /**
     * Updates a record and logs the changes (before and after) in the audit log.
     */
    public function updateWithAudit(int $id, array $data, string $module = ''): void
    {
        $old = $this->find($id);
        if (!$old) {
            $this->update($id, $data);
            return;
        }

        // Determine actual changes
        $changes = [];
        foreach ($data as $key => $value) {
            if (array_key_exists($key, $old) && (string)$old[$key] !== (string)$value) {
                $changes[$key] = [
                    'old' => $old[$key],
                    'new' => $value
                ];
            }
        }

        $this->update($id, $data);

        if (empty($changes)) return;

        // Record in audit log
        try {
            $this->db->prepare(
                "INSERT INTO audit_logs (user_id, action, module, payload, ip_address) VALUES (?,?,?,?,?)"
            )->execute([
                $_SESSION['user']['id'] ?? null,
                "Updated ID {$id} in {$this->table}",
                $module ?: $this->table,
                json_encode(['changes' => $changes, 'target_id' => $id]),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log("Audit Log Error: " . $e->getMessage());
        }
    }

    public function delete(int $id): void
    {
        $this->db->prepare("DELETE FROM {$this->table} WHERE id=?")->execute([$id]);
    }

    /**
     * Deletes a record and logs the full snapshot in the audit log.
     */
    public function deleteWithAudit(int $id, string $module = ''): void
    {
        $old = $this->find($id);
        if (!$old) {
            $this->delete($id);
            return;
        }

        $this->delete($id);

        try {
            $this->db->prepare(
                "INSERT INTO audit_logs (user_id, action, module, payload, ip_address) VALUES (?,?,?,?,?)"
            )->execute([
                $_SESSION['user']['id'] ?? null,
                "Deleted ID {$id} from {$this->table}",
                $module ?: $this->table,
                json_encode(['deleted_record' => $old, 'target_id' => $id]),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log("Audit Log Error: " . $e->getMessage());
        }
    }
}
