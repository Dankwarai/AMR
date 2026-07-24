<?php
namespace models;

class User extends \Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, COALESCE(r.name, 'student') AS role FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? LIMIT 1"
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, COALESCE(r.name, 'student') AS role, s.student_id
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN students s ON s.user_id = u.id
             WHERE u.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findByIdentifier(string $identifier): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, COALESCE(r.name, 'student') AS role, s.student_id
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN students s ON s.user_id = u.id
             WHERE u.email = ? OR s.student_id = ? LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier]);
        return $stmt->fetch();
    }

    public function updateLastLogin(int $id): void
    {
        $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$id]);
    }

    /**
     * Creates a user and its associated role-specific record (Student, Teacher, etc.)
     */
    public function createWithRole(array $userData, int $roleId, array $extraData = []): int
    {
        $nested = $this->db->inTransaction();
        if (!$nested) $this->db->beginTransaction();

        try {
            // Default organization_id to 1 (single-tenant)
            $orgId = $userData['organization_id'] ?? 1;
            $userData['organization_id'] = $orgId;

            // 1. Create Base User
            $userId = $this->insert($userData);

            // 2. Link Role in Pivot
            $this->db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?,?)")
                 ->execute([$userId, $roleId]);

            // 3. Resolve Role Name
            $stmt = $this->db->prepare("SELECT name FROM roles WHERE id = ?");
            $stmt->execute([$roleId]);
            $roleName = $stmt->fetchColumn();

            // 4. Create Role-Specific Record
            if ($roleName === 'student') {
                $studentModel = new Student;
                $studentId = $extraData['student_id'] ?? $studentModel->generateStudentId($extraData['section_name'] ?? 'STU');
                $this->db->prepare("
                    INSERT INTO students (user_id, class_id, section_id, student_id, date_of_birth, gender, organization_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $userId, 
                    $extraData['class_id'] ?? null, 
                    $extraData['section_id'] ?? null, 
                    $studentId,
                    $userData['date_of_birth'] ?? null,
                    $userData['gender'] ?? null,
                    $orgId
                ]);
                $stDbId = $this->db->lastInsertId();

                // Parent-student linking is handled during approval (activateStudentFlow)
                // The registrant's account is converted to a parent role at that point,
                // and a separate student user is created and linked to them.
                // A placeholder parent created here would be orphaned after approval.

            } elseif ($roleName === 'parent') {
                $this->db->prepare("INSERT INTO parents (user_id, organization_id) VALUES (?,?)")->execute([$userId, $orgId]);
            } elseif (!in_array($roleName, ['super_admin', 'proprietor'])) {
                // All other staff roles go to teachers table (acting as generic staff)
                $empId = $extraData['employee_id'] ?? 'EMP-' . date('Y') . '-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
                $this->db->prepare("
                    INSERT INTO teachers (user_id, employee_id, qualification, department, organization_id) 
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $userId, 
                    $empId, 
                    $extraData['qualification'] ?? null, 
                    $extraData['department'] ?? null,
                    $orgId
                ]);
            }

            if (!$nested) $this->db->commit();

            // Best-effort: a failed verification email must never break account creation.
            if (!empty($userData['email'])) {
                try {
                    \controllers\EmailVerificationController::sendVerificationEmail($userId, $userData['email']);
                } catch (\Throwable $e) {
                    error_log('Verification email dispatch failed: ' . $e->getMessage());
                }
            }

            return $userId;
        } catch (\Exception $e) {
            if (!$nested) $this->db->rollBack();
            throw $e;
        }
    }
}
