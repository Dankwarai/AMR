<?php
namespace models;

class Setting extends \Model
{
    protected string $table = 'system_settings';

    public function get(string $key, mixed $default = null): mixed
    {
        $stmt = $this->db->prepare("SELECT `value` FROM system_settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->db->prepare(
            "INSERT INTO system_settings (`key`, `value`) VALUES (?,?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
        )->execute([$key, $value]);
    }

    public function allSettings(): array
    {
        $rows = $this->db->query("SELECT `key`, `value` FROM system_settings")->fetchAll();
        return array_column($rows, 'value', 'key');
    }

    public function saveMany(array $data): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO system_settings (`key`, `value`) VALUES (?,?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
        );
        foreach ($data as $key => $value) {
            $stmt->execute([$key, $value]);
        }
    }
}
