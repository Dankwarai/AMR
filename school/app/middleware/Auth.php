<?php
namespace middleware;

class Auth
{
    public static function require(): void
    {
        if (empty($_SESSION['user'])) {
            header('Location: ' . APP_URL . '/login');
            exit;
        }
    }

    /**
     * Allow access if the user has ANY of the given roles.
     * Checks the user_roles pivot (multi-role) first; falls back to session 'role'.
     */
    public static function role(string ...$roles): void
    {
        self::require();
        if (!self::hasAnyRole(...$roles)) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }
    }

    public static function hasAnyRole(string ...$roles): bool
    {
        $user      = $_SESSION['user'] ?? [];
        $userRoles = !empty($user['roles']) && is_array($user['roles'])
            ? $user['roles']
            : [$user['role'] ?? ''];

        // Proprietor is supreme — bypasses every role gate unconditionally
        if (in_array('proprietor', $userRoles, true)) {
            return true;
        }

        // Super admin bypasses all gates EXCEPT proprietor-only ones
        if (in_array('super_admin', $userRoles, true) && !in_array('proprietor', $roles, true)) {
            return true;
        }

        return (bool)array_intersect($roles, $userRoles);
    }

    public static function isProprietor(): bool
    {
        $user      = $_SESSION['user'] ?? [];
        $userRoles = !empty($user['roles']) && is_array($user['roles'])
            ? $user['roles']
            : [$user['role'] ?? ''];
        return in_array('proprietor', $userRoles, true);
    }

    public static function user(): array|null
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user']);
    }

    /**
     * Returns the section_id of the logged-in user, or NULL for super_admin (no filter).
     * If super_admin has an 'active_section_id' in session, returns that.
     */
    public static function sectionId(): ?int
    {
        $user = $_SESSION['user'] ?? [];
        
        // If user is super_admin or proprietor, they can see all sections
        if (array_intersect(['super_admin', 'proprietor'], $user['roles'] ?? [$user['role'] ?? ''])) {
            return isset($_SESSION['active_section_id']) ? (int)$_SESSION['active_section_id'] : null;
        }

        // Check for per-role section assignments (multi-section support)
        if (!empty($user['role_sections'])) {
            if (isset($_SESSION['active_section_id'])) {
                return (int)$_SESSION['active_section_id'];
            }
            return (int)$user['role_sections'][0]['section_id'];
        }

        // For other roles, use their hardcoded section_id
        return isset($user['section_id']) && $user['section_id'] ? (int)$user['section_id'] : null;
    }

    /**
     * Returns a SQL fragment + bound value for section filtering.
     * Usage:  [$frag, $params] = Auth::sectionWhere('st.section_id');
     *         $where[] = $frag;  $params = array_merge($params, $sectionParams);
     *
     * Returns ['', []] for super_admin (no filter needed).
     */
    public static function sectionWhere(string $column = 'section_id'): array
    {
        $sid = self::sectionId();
        if ($sid === null) return ['', []];
        return ["{$column} = ?", [$sid]];
    }

    public static function isClassMaster(): bool
    {
        return !empty($_SESSION['user']['class_master_id']);
    }

    public static function classMasterId(): ?int
    {
        return $_SESSION['user']['class_master_id'] ?? null;
    }

    /**
     * Allow access if the user has any of the given roles, OR is the class
     * master of some class. Class master is a derived attribute (classes.class_master_id),
     * not a row in the roles pivot, so it can't be passed to role()/hasAnyRole().
     */
    public static function roleOrClassMaster(string ...$roles): void
    {
        self::require();
        if (!self::hasAnyRole(...$roles) && !self::isClassMaster()) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }
    }

    /**
     * Allow access if the user has a specific permission.
     */
    public static function can(string $permission): void
    {
        self::require();
        if (!self::hasPermission($permission)) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }
    }

    public static function hasPermission(string $permission): bool
    {
        $user      = $_SESSION['user'] ?? [];
        $userRoles = $user['roles'] ?? [$user['role'] ?? ''];

        // Proprietor and super_admin have all permissions
        if (array_intersect(['super_admin', 'proprietor'], $userRoles)) {
            return true;
        }

        if (!empty($user['permissions']) && is_array($user['permissions'])) {
            return in_array($permission, $user['permissions'], true);
        }

        return false;
    }

    /**
     * Primary role for display / routing (first role in pivot, or legacy role column).
     */
    public static function primaryRole(): string
    {
        $user = $_SESSION['user'] ?? [];
        if (!empty($user['roles']) && is_array($user['roles'])) {
            return $user['roles'][0];
        }
        return $user['role'] ?? 'guest';
    }
}
