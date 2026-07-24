<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class TransportController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('transport.view', 'super_admin','principal','head_master');
        $db       = \Database::connect();
        $buses    = $db->query(
            "SELECT b.*, COUNT(r.id) AS routes, COUNT(a.id) AS students
             FROM buses b
             LEFT JOIN bus_routes r ON r.bus_id = b.id
             LEFT JOIN bus_allocations a ON a.route_id = r.id
             GROUP BY b.id ORDER BY b.plate_no"
        )->fetchAll();
        $settings = $this->settings();
        $this->view('transport/index', compact('buses','settings'));
    }

    public function storeBus(): void
    {
        Gate::requireAny('transport.manage_buses', 'super_admin','principal');
        \Database::connect()->prepare(
            "INSERT INTO buses (plate_no, capacity, driver_name, driver_phone) VALUES (?,?,?,?)"
        )->execute([
            $this->input('plate_no'), (int)$this->input('capacity') ?: 30,
            $this->input('driver_name'), $this->input('driver_phone'),
        ]);
        $_SESSION['success'] = 'Bus added.';
        $this->redirect('/transport');
    }

    public function updateBus(int $busId): void
    {
        Gate::requireAny('transport.manage_buses', 'super_admin','principal');
        \Database::connect()->prepare(
            "UPDATE buses SET plate_no=?, capacity=?, driver_name=?, driver_phone=? WHERE id=?"
        )->execute([
            $this->input('plate_no'), (int)$this->input('capacity') ?: 30,
            $this->input('driver_name'), $this->input('driver_phone'),
            $busId,
        ]);
        $_SESSION['success'] = 'Bus updated.';
        $this->redirect('/transport');
    }

    public function deleteBus(int $busId): void
    {
        Gate::requireAny('transport.manage_buses', 'super_admin','principal');
        $db = \Database::connect();
        $db->prepare("DELETE a FROM bus_allocations a JOIN bus_routes r ON r.id=a.route_id WHERE r.bus_id=?")
            ->execute([$busId]);
        $db->prepare("DELETE FROM bus_routes WHERE bus_id=?")->execute([$busId]);
        $db->prepare("DELETE FROM buses WHERE id=?")->execute([$busId]);
        $_SESSION['success'] = 'Bus deleted.';
        $this->redirect('/transport');
    }

    public function routes(int $busId): void
    {
        Gate::requireAny('transport.manage_routes', 'super_admin','principal');
        $db       = \Database::connect();
        $stmt     = $db->prepare("SELECT * FROM buses WHERE id=?");
        $stmt->execute([$busId]);
        $bus      = $stmt->fetch();
        $routes   = $db->prepare(
            "SELECT r.*, COUNT(a.id) AS students
             FROM bus_routes r
             LEFT JOIN bus_allocations a ON a.route_id = r.id
             WHERE r.bus_id = ? GROUP BY r.id"
        );
        $routes->execute([$busId]);
        $routes   = $routes->fetchAll();
        $sid      = Auth::sectionId();
        if ($sid) {
            $students = $db->prepare(
                "SELECT st.id, u.first_name, u.last_name, st.student_id FROM students st JOIN users u ON u.id=st.user_id WHERE st.section_id=? ORDER BY u.first_name"
            );
            $students->execute([$sid]);
            $students = $students->fetchAll();
        } else {
            $students = $db->query(
                "SELECT st.id, u.first_name, u.last_name, st.student_id FROM students st JOIN users u ON u.id=st.user_id ORDER BY u.first_name"
            )->fetchAll();
        }
        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $allocMap = [];
        if (!empty($routes)) {
            $routeIds = array_column($routes, 'id');
            $placeholders = implode(',', array_fill(0, count($routeIds), '?'));
            $allocStmt = $db->prepare(
                "SELECT a.route_id, a.student_id, a.term_id, u.first_name, u.last_name, st.student_id AS admission_no
                 FROM bus_allocations a
                 JOIN students st ON st.id = a.student_id
                 JOIN users u ON u.id = st.user_id
                 WHERE a.route_id IN ($placeholders)"
            );
            $allocStmt->execute($routeIds);
            $allocs = $allocStmt->fetchAll();
            foreach ($allocs as $a) {
                $allocMap[$a['route_id']][] = $a;
            }
        }
        $settings = $this->settings();
        $this->view('transport/routes', compact('bus','routes','students','terms','allocMap','settings'));
    }

    public function storeRoute(int $busId): void
    {
        Gate::requireAny('transport.manage_routes', 'super_admin','principal');
        \Database::connect()->prepare("INSERT INTO bus_routes (bus_id, route_name, stops) VALUES (?,?,?)")
            ->execute([$busId, $this->input('route_name'), $this->input('stops')]);
        $_SESSION['success'] = 'Route added.';
        $this->redirect('/transport/'.$busId.'/routes');
    }

    public function updateRoute(int $routeId): void
    {
        Gate::requireAny('transport.manage_routes', 'super_admin','principal');
        $db = \Database::connect();
        $stmt = $db->prepare("SELECT bus_id FROM bus_routes WHERE id=?");
        $stmt->execute([$routeId]);
        $route = $stmt->fetch();
        if (!$route) {
            $_SESSION['error'] = 'Route not found.';
            $this->redirect('/transport');
        }
        $db->prepare("UPDATE bus_routes SET route_name=?, stops=? WHERE id=?")
            ->execute([$this->input('route_name'), $this->input('stops'), $routeId]);
        $_SESSION['success'] = 'Route updated.';
        $this->redirect('/transport/'.$route['bus_id'].'/routes');
    }

    public function deleteRoute(int $routeId): void
    {
        Gate::requireAny('transport.manage_routes', 'super_admin','principal');
        $db = \Database::connect();
        $stmt = $db->prepare("SELECT bus_id FROM bus_routes WHERE id=?");
        $stmt->execute([$routeId]);
        $route = $stmt->fetch();
        if (!$route) {
            $_SESSION['error'] = 'Route not found.';
            $this->redirect('/transport');
        }
        $db->prepare("DELETE FROM bus_allocations WHERE route_id=?")->execute([$routeId]);
        $db->prepare("DELETE FROM bus_routes WHERE id=?")->execute([$routeId]);
        $_SESSION['success'] = 'Route deleted.';
        $this->redirect('/transport/'.$route['bus_id'].'/routes');
    }

    public function allocate(int $routeId): void
    {
        Gate::requireAny('transport.allocate', 'super_admin','principal');
        \Database::connect()->prepare(
            "INSERT INTO bus_allocations (route_id, student_id, term_id) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE route_id=VALUES(route_id)"
        )->execute([$routeId, (int)$this->input('student_id'), (int)$this->input('term_id')]);
        $_SESSION['success'] = 'Student allocated to route.';
        $this->redirect('/transport');
    }

    public function deallocate(int $routeId): void
    {
        Gate::requireAny('transport.allocate', 'super_admin','principal');
        $studentId = (int)$this->input('student_id');
        \Database::connect()->prepare(
            "DELETE FROM bus_allocations WHERE route_id=? AND student_id=?"
        )->execute([$routeId, $studentId]);
        $_SESSION['success'] = 'Student deallocated.';
        $this->redirect('/transport');
    }
}
