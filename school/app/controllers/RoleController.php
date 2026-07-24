<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class RoleController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('users.manage_roles', 'super_admin');
        $db = \Database::connect();
        $roles = $db->query("SELECT * FROM roles ORDER BY id")->fetchAll();
        $settings = $this->settings();
        $this->view('settings/roles', compact('roles', 'settings'));
    }

    public function update(): void
    {
        Gate::requireAny('users.manage_roles', 'super_admin');
        $id = (int)$this->input('id');
        $db = \Database::connect();

        $data = [
            'display_name'  => $this->input('display_name'),
            'is_active'     => (int)$this->input('is_active', 0),
            'is_public'     => (int)$this->input('is_public', 0),
            'vacancy_open'  => (int)$this->input('vacancy_open', 0),
            'required_fields' => json_encode($_POST['required_fields'] ?? []),
        ];

        $set = implode(',', array_map(fn($k) => "{$k}=?", array_keys($data)));
        $stmt = $db->prepare("UPDATE roles SET {$set} WHERE id=?");
        $stmt->execute([...array_values($data), $id]);

        $this->audit("Updated role settings for ID {$id}", 'roles', $data);

        $_SESSION['success'] = 'Role configuration updated.';
        $this->redirect('/settings/roles');
    }

    public function store(): void
    {
        Gate::requireAny('users.manage_roles', 'super_admin');
        $db = \Database::connect();
        
        $name = strtolower(str_replace(' ', '_', $this->input('display_name')));
        
        $db->prepare("
            INSERT INTO roles (name, display_name, is_active, is_public, vacancy_open, required_fields)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([
            $name,
            $this->input('display_name'),
            1, 0, 0, json_encode([])
        ]);

        $this->audit("Created new role: {$name}", 'roles');
        $_SESSION['success'] = 'New role created.';
        $this->redirect('/settings/roles');
    }
}
