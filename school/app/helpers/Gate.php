<?php
namespace helpers;

/**
 * Gate — permission-based authorization helper.
 *
 * Replaces scattered $hasRole('super_admin','principal',...) checks with
 * declarative permission checks backed by the role_permissions table.
 *
 * Usage in controllers:
 *   Gate::allows('students.create')
 *   Gate::denies('finance.delete') && $this->redirect('/dashboard')
 *   Gate::anyRole('super_admin', 'principal')
 *
 * Usage in views (via $gate variable):
 *   <?php if ($gate->allows('students.view')): ?>
 *   <?php if ($gate->denies('finance.dashboard')): ?>
 */
class Gate
{
    private static ?array $cache = null;

    /**
     * Check if the current user has a given permission.
     * Super Admin and Proprietor bypass all permission checks.
     */
    public static function allows(string $permission): bool
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) return false;

        $roles = $user['roles'] ?? [$user['role'] ?? ''];

        // Super admin / proprietor bypass
        if (in_array('super_admin', $roles, true)) return true;
        if (in_array('proprietor', $roles, true)) return true;

        // Load permissions for user's roles
        $perms = self::loadPermissions($roles);

        return in_array($permission, $perms, true);
    }

    /**
     * Inverse of allows().
     */
    public static function denies(string $permission): bool
    {
        return !self::allows($permission);
    }

    /**
     * Check if user has ANY of the given roles (backward compat).
     * Delegates to middleware\Auth::hasAnyRole().
     */
    public static function anyRole(string ...$roles): bool
    {
        return \middleware\Auth::hasAnyRole(...$roles);
    }

    /**
     * Require a permission — redirects on failure.
     */
    public static function require(string $permission): void
    {
        if (!self::allows($permission)) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }
    }

    /**
     * Require ANY of the given roles (backward compat gate).
     */
    public static function requireAnyRole(string ...$roles): void
    {
        \middleware\Auth::role(...$roles);
    }

    /**
     * Require permission OR a role fallback (migration helper).
     */
    public static function requireAny(string $permission, string ...$roles): void
    {
        if (self::allows($permission)) return;
        \middleware\Auth::role(...$roles);
    }

    /**
     * Load all permission names for the given role names.
     * Results are cached per request.
     */
    private static function loadPermissions(array $roleNames): array
    {
        $cacheKey = implode(',', $roleNames);

        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        try {
            $db = \Database::connect();

            $placeholders = implode(',', array_fill(0, count($roleNames), '?'));
            $stmt = $db->prepare("
                SELECT DISTINCT p.name
                FROM permissions p
                JOIN role_permissions rp ON rp.permission_id = p.id
                JOIN roles r ON r.id = rp.role_id
                WHERE r.name IN ({$placeholders})
            ");
            $stmt->execute(array_values($roleNames));
            $result = $stmt->fetchAll(\PDO::FETCH_COLUMN);

            self::$cache[$cacheKey] = $result;
            return $result;
        } catch (\Throwable $e) {
            error_log("Gate::loadPermissions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Clear the permission cache (useful after role changes in same request).
     */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
