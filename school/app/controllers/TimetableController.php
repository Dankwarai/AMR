<?php
namespace controllers;

use models\Timetable;
use middleware\Auth;
use helpers\Gate;

class TimetableController extends \Controller
{
    private function getDays(): array
    {
        $settings = $this->settings();
        $wd = $settings['working_days'] ?? 'Monday,Tuesday,Wednesday,Thursday,Friday';
        return array_map('trim', explode(',', $wd));
    }

    // ── View timetable (all roles) ──────────────────────────────────────────
    public function index(): void
    {
        Auth::require();
        $db      = \Database::connect();
        $user    = Auth::user();
        $isAdmin = Auth::hasAnyRole('super_admin','proprietor','principal','vice_principal');

        $classIdRaw  = $this->input('class_id');
        $classId     = $classIdRaw === 'all' ? 'all' : (int)$classIdRaw;
        $sectionSlug = $this->input('section'); // 'primary' | 'secondary' | ''

        $sid     = \middleware\Auth::sectionId();
        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'proprietor', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $params = [];
            $clsSql = "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                       JOIN sections s ON s.id=c.section_id
                       JOIN class_subjects cs ON cs.class_id = c.id
                       WHERE cs.teacher_id=?";
            $params[] = $user['id'];
            if ($sid) { $clsSql .= " AND c.section_id=?"; $params[] = $sid; }
            $clsSql .= " ORDER BY c.name";
            $clsStmt = $db->prepare($clsSql);
            $clsStmt->execute($params);
            $classes = $clsStmt->fetchAll();

            $subjParams = [$user['id']];
            $subjSql = "SELECT DISTINCT s.* FROM subjects s
                        JOIN class_subjects cs ON cs.subject_id = s.id
                        WHERE cs.teacher_id=?";
            if ($sid) { $subjSql .= " AND s.section_id=?"; $subjParams[] = $sid; }
            $subjSql .= " ORDER BY s.name";
            $subjStmt = $db->prepare($subjSql);
            $subjStmt->execute($subjParams);
            $subjects = $subjStmt->fetchAll();
        } else {
            $clsSql = "SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id";
            $clsParams = [];
            if ($sid) { $clsSql .= " WHERE c.section_id=?"; $clsParams[] = $sid; }
            $clsSql .= " ORDER BY " . ($sid ? "c.name" : "s.name,c.name");
            $clsStmt = $db->prepare($clsSql);
            $clsStmt->execute($clsParams);
            $classes = $clsStmt->fetchAll();
            if ($sid) {
                $subStmt = $db->prepare("SELECT * FROM subjects WHERE section_id=? ORDER BY name");
                $subStmt->execute([$sid]);
                $subjects = $subStmt->fetchAll();
            } else {
                $subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
            }
        }
        $secStmt = $db->prepare("SELECT * FROM sections" . ($sid ? " WHERE id=? ORDER BY name" : " ORDER BY name"));
        $secStmt->execute($sid ? [$sid] : []);
        $sections = $secStmt->fetchAll();
        if ($sid) {
            $tStmt = $db->prepare("SELECT u.id as uid, u.first_name, u.last_name FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.section_id=? ORDER BY u.first_name");
            $tStmt->execute([$sid]);
            $teachers = $tStmt->fetchAll();
        } else {
            $teachers = $db->query(
                "SELECT u.id as uid, u.first_name, u.last_name FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY u.first_name"
            )->fetchAll();
        }
        $settings   = $this->settings();
        $days       = $this->getDays();
        $activities = $db->query("SELECT * FROM activities WHERE is_recurring=1")->fetchAll();

        // Template slots for builder (admin only)
        $templateSlots = [];
        $tplSectionId  = (int)$this->input('tpl_section_id');
        $tplClassId    = (int)$this->input('tpl_class_id');
        if ($isAdmin && ($tplSectionId || $tplClassId)) {
            $templateSlots = $this->loadTemplateSlots($db, $tplSectionId ?: null, $tplClassId ?: null);
        }

        // ── Build display data ─────────────────────────────────────────────
        $slots         = [];   // single-class view
        $allClassSlots = [];   // all-classes / section view

        if ($sectionSlug) {
            $secRow = $db->prepare("SELECT * FROM sections WHERE LOWER(name)=?");
            $secRow->execute([ucfirst($sectionSlug)]);
            $sec = $secRow->fetch();
            if ($sec) {
                // Load template slots strictly for this section:
                // 1) section-wide rows (section_id=X, class_id IS NULL)
                // 2) class-specific rows where that class belongs to this section
                $tplRows = $db->prepare(
                    "SELECT tt.*, sub.name AS subject_name, u.first_name, u.last_name
                     FROM timetable_templates tt
                     LEFT JOIN subjects sub ON sub.id=tt.subject_id
                     LEFT JOIN users u ON u.id=tt.teacher_id
                     WHERE (tt.section_id=? AND tt.class_id IS NULL)
                        OR (tt.class_id IN (SELECT id FROM classes WHERE section_id=?))
                     ORDER BY FIELD(tt.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), tt.sort_order, tt.start_time"
                );
                $tplRows->execute([$sec['id'], $sec['id']]);

                // Group by class_id (NULL = section-wide template)
                $grouped = [];
                foreach ($tplRows->fetchAll() as $row) {
                    $key = $row['class_id'] ?? 'section';
                    $grouped[$key][$row['day']][] = $row;
                }

                foreach ($grouped as $key => $sectionSlots) {
                    if ($key === 'section') {
                        $label = $sec['name'] . ' — Section Template';
                    } else {
                        $cls = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.id=?");
                        $cls->execute([$key]);
                        $c = $cls->fetch();
                        $label = $c ? ($c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm']) : 'Class';
                    }
                    $allClassSlots[] = ['label' => $label, 'slots' => $sectionSlots, 'is_template' => true];
                }
            }
        } elseif ($classId === 'all' && $isAdmin) {
            // All classes: generated timetable, fall back to class template
            foreach ($classes as $c) {
                $genRows = $db->prepare(
                    "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
                     FROM timetable t
                     LEFT JOIN subjects sub ON sub.id=t.subject_id
                     LEFT JOIN users u ON u.id=t.teacher_id
                     WHERE t.class_id=?
                     ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
                );
                $genRows->execute([$c['id']]);
                $classSlots = [];
                foreach ($genRows->fetchAll() as $row) {
                    $classSlots[$row['day']][] = $row;
                }
                if (empty($classSlots)) {
                    $tplClass = $db->prepare(
                        "SELECT tt.*, sub.name AS subject_name, u.first_name, u.last_name
                         FROM timetable_templates tt
                         LEFT JOIN subjects sub ON sub.id=tt.subject_id
                         LEFT JOIN users u ON u.id=tt.teacher_id
                         WHERE tt.class_id=?
                         ORDER BY FIELD(tt.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), tt.sort_order, tt.start_time"
                    );
                    $tplClass->execute([$c['id']]);
                    foreach ($tplClass->fetchAll() as $row) {
                        $classSlots[$row['day']][] = $row;
                    }
                }
                if (!empty($classSlots)) {
                    $allClassSlots[] = [
                        'label'       => $c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm'],
                        'slots'       => $classSlots,
                        'is_template' => false,
                    ];
                }
            }
        } elseif ($classId) {
            // Single class
            $genRows = $db->prepare(
                "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
                 FROM timetable t
                 LEFT JOIN subjects sub ON sub.id=t.subject_id
                 LEFT JOIN users u ON u.id=t.teacher_id
                 WHERE t.class_id=?
                 ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
            );
            $genRows->execute([$classId]);
            foreach ($genRows->fetchAll() as $row) {
                $slots[$row['day']][] = $row;
            }
            // Fall back to class template if no generated data
            if (empty($slots)) {
                $tplClass = $db->prepare(
                    "SELECT tt.*, sub.name AS subject_name, u.first_name, u.last_name
                     FROM timetable_templates tt
                     LEFT JOIN subjects sub ON sub.id=tt.subject_id
                     LEFT JOIN users u ON u.id=tt.teacher_id
                     WHERE tt.class_id=?
                     ORDER BY FIELD(tt.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), tt.sort_order, tt.start_time"
                );
                $tplClass->execute([$classId]);
                foreach ($tplClass->fetchAll() as $row) {
                    $slots[$row['day']][] = $row;
                }
            }
        } elseif ($user['role'] === 'teacher') {
            // Try generated timetable first
            foreach ((new Timetable)->forTeacher($user['id']) as $row) {
                $slots[$row['day']][] = $row;
            }
            // Fall back to template slots if no generated timetable exists yet
            if (empty($slots)) {
                $tplTeacher = $db->prepare(
                    "SELECT tt.*, sub.name AS subject_name, u.first_name, u.last_name
                     FROM timetable_templates tt
                     LEFT JOIN subjects sub ON sub.id = tt.subject_id
                     LEFT JOIN users u ON u.id = tt.teacher_id
                     WHERE tt.teacher_id = ? AND tt.slot_type = 'period'
                     ORDER BY FIELD(tt.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), tt.sort_order, tt.start_time"
                );
                $tplTeacher->execute([$user['id']]);
                foreach ($tplTeacher->fetchAll() as $row) {
                    $slots[$row['day']][] = $row;
                }
            }
        }

        $this->view('timetable/index', compact(
            'classes','sections','subjects','teachers','slots','classId',
            'days','activities','settings','isAdmin',
            'templateSlots','tplSectionId','tplClassId',
            'allClassSlots','sectionSlug'
        ));
    }

    // ── Quick Setup: bulk-create 8 period slots per day ───────────────────
    public function quickSetup(): void
    {
        Gate::requireAny('timetable.create', 'super_admin','principal','vice_principal');
        $db          = \Database::connect();
        $sectionId   = (int)$this->input('section_id') ?: null;
        $classId     = (int)$this->input('class_id')   ?: null;
        $startTime   = $this->input('start_time')   ?: '08:00';
        $periodMins  = max(20, min(120, (int)$this->input('period_minutes') ?: 40));
        $breakAfter  = max(1,  min(7,   (int)$this->input('break_after')    ?: 4));
        $breakMins   = max(5,  min(120, (int)$this->input('break_minutes')  ?: 30));
        $breakLabel  = $this->input('break_label') ?: 'Lunch Break';
        $days        = $_POST['days'] ?? $this->getDays();
        $validDays   = array_intersect($days, $this->getDays());

        if (empty($validDays)) {
            $_SESSION['error'] = 'Select at least one day.';
            $this->redirectBuilder($sectionId, $classId);
        }

        // Clear existing template slots for these days + scope
        foreach ($validDays as $day) {
            $db->prepare(
                "DELETE FROM timetable_templates WHERE day=? AND (section_id<=>?) AND (class_id<=>?)"
            )->execute([$day, $sectionId, $classId]);
        }

        $current = strtotime('1970-01-01 ' . $startTime . ':00');

        foreach ($validDays as $day) {
            $t = $current;
            $order = 0;
            for ($p = 1; $p <= 8; $p++) {
                $slotStart = date('H:i', $t);
                $t += $periodMins * 60;
                $slotEnd   = date('H:i', $t);

                $db->prepare(
                    "INSERT INTO timetable_templates (section_id,class_id,day,slot_type,start_time,end_time,sort_order)
                     VALUES (?,?,?,'period',?,?,?)"
                )->execute([$sectionId, $classId, $day, $slotStart, $slotEnd, $order++]);

                // Insert break after the configured period
                if ($p === $breakAfter) {
                    $breakStart = date('H:i', $t);
                    $t += $breakMins * 60;
                    $breakEnd   = date('H:i', $t);
                    $db->prepare(
                        "INSERT INTO timetable_templates (section_id,class_id,day,slot_type,label,start_time,end_time,sort_order)
                         VALUES (?,?,?,'break',?,?,?,?)"
                    )->execute([$sectionId, $classId, $day, $breakLabel, $breakStart, $breakEnd, $order++]);
                }
            }
        }

        $_SESSION['success'] = '8-period template created for ' . count($validDays) . ' day(s). Now assign subjects to each period.';
        $this->redirectBuilder($sectionId, $classId);
    }

    // ── Template builder page ──────────────────────────────────────────────
    public function builder(): void
    {
        Gate::requireAny('timetable.view', 'super_admin','principal','vice_principal');
        $db = \Database::connect();

        $classes  = $db->query("SELECT c.*, s.name AS section_name, c.section_id FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
        $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        $subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
        $teachers = $db->query("SELECT u.id, u.first_name, u.last_name FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY u.first_name")->fetchAll();
        $settings = $this->settings();
        $days     = $this->days;

        $tplSectionId = (int)$this->input('tpl_section_id') ?: null;
        $tplClassId   = (int)$this->input('tpl_class_id')   ?: null;
        $templateSlots = $this->loadTemplateSlots($db, $tplSectionId, $tplClassId);

        $this->view('timetable/builder', compact(
            'classes','sections','subjects','teachers','days','settings',
            'templateSlots','tplSectionId','tplClassId'
        ));
    }

    public function save(): void { $this->store(); }

    // ── Add single period (legacy quick-add) ───────────────────────────────
    public function store(): void
    {
        Gate::requireAny('timetable.create', 'super_admin','principal');
        $classId = (int)$this->input('class_id');
        $day     = $this->input('day');
        $start   = $this->input('start_time');
        $end     = $this->input('end_time');

        if (!in_array($day, $this->getDays()) || $start >= $end) {
            $_SESSION['error'] = 'Invalid day or time range.';
            $this->redirect('/timetable?class_id=' . $classId);
        }

        $db = \Database::connect();
        $conflict = $db->prepare("SELECT COUNT(*) FROM timetable WHERE class_id=? AND day=? AND start_time<? AND end_time>?");
        $conflict->execute([$classId, $day, $end, $start]);
        if ($conflict->fetchColumn()) {
            $_SESSION['error'] = 'Schedule conflict detected.';
            $this->redirect('/timetable?class_id=' . $classId);
        }

        (new Timetable)->insert([
            'class_id'   => $classId,
            'subject_id' => (int)$this->input('subject_id'),
            'teacher_id' => (int)$this->input('teacher_id'),
            'day'        => $day,
            'start_time' => $start,
            'end_time'   => $end,
        ]);
        $_SESSION['success'] = 'Period added.';
        $this->redirect('/timetable?class_id=' . $classId);
    }

    public function delete(int $id): void
    {
        Gate::requireAny('timetable.delete', 'super_admin','principal');
        $row = (new Timetable)->find($id);
        (new Timetable)->delete($id);
        $_SESSION['success'] = 'Period removed.';
        $this->redirect('/timetable?class_id=' . ($row['class_id'] ?? ''));
    }

    // ── Template builder: save a slot ──────────────────────────────────────
    public function saveTemplateSlot(): void
    {
        Gate::requireAny('timetable.create', 'super_admin','principal');
        $db        = \Database::connect();
        $sectionId = (int)$this->input('section_id') ?: null;
        $classId   = (int)$this->input('class_id')   ?: null;
        $day       = $this->input('day');
        $slotType  = $this->input('slot_type') === 'break' ? 'break' : 'period';
        $start     = $this->input('start_time');
        $end       = $this->input('end_time');

        if (!in_array($day, $this->getDays()) || $start >= $end) {
            $_SESSION['error'] = 'Invalid day or time.';
            $this->redirectBuilder($sectionId, $classId);
        }

        // Max sort_order for this template+day
        $ord = $db->prepare("SELECT COALESCE(MAX(sort_order),0)+1 FROM timetable_templates WHERE day=? AND (section_id<=>?) AND (class_id<=>?)");
        $ord->execute([$day, $sectionId, $classId]);

        $db->prepare(
            "INSERT INTO timetable_templates (section_id,class_id,day,slot_type,label,subject_id,teacher_id,start_time,end_time,sort_order)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $sectionId, $classId, $day, $slotType,
            $this->input('label') ?: null,
            (int)$this->input('subject_id') ?: null,
            (int)$this->input('teacher_id') ?: null,
            $start, $end,
            $ord->fetchColumn(),
        ]);

        $_SESSION['success'] = 'Slot added to template.';
        $this->redirectBuilder($sectionId, $classId);
    }

    public function deleteTemplateSlot(int $id): void
    {
        Gate::requireAny('timetable.delete', 'super_admin','principal');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT section_id, class_id FROM timetable_templates WHERE id=?");
        $stmt->execute([$id]);
        $row  = $stmt->fetch();
        $db->prepare("DELETE FROM timetable_templates WHERE id=?")->execute([$id]);
        $_SESSION['success'] = 'Slot removed.';
        $this->redirectBuilder($row['section_id'] ?? null, $row['class_id'] ?? null);
    }

    public function assignTemplateSlot(): void
    {
        Gate::requireAny('timetable.edit', 'super_admin','principal','vice_principal');
        $db        = \Database::connect();
        $id        = (int)$this->input('id');
        $subjectId = (int)$this->input('subject_id') ?: null;
        $teacherId = (int)$this->input('teacher_id') ?: null;
        $db->prepare("UPDATE timetable_templates SET subject_id=?, teacher_id=? WHERE id=?")
           ->execute([$subjectId, $teacherId, $id]);
        $stmt = $db->prepare("SELECT section_id, class_id FROM timetable_templates WHERE id=?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $this->redirectBuilder($row['section_id'] ?? null, $row['class_id'] ?? null);
    }

    // ── Generate: apply template → timetable table ─────────────────────────
    public function generate(): void
    {
        Gate::requireAny('timetable.create', 'super_admin','principal');
        $db        = \Database::connect();
        $sectionId = (int)$this->input('section_id') ?: null;
        $classId   = (int)$this->input('class_id')   ?: null;
        $overwrite = $this->input('overwrite') === '1';

        // Resolve target classes
        if ($classId) {
            $targetClasses = [$classId];
        } elseif ($sectionId) {
            $rows = $db->prepare("SELECT id FROM classes WHERE section_id=?");
            $rows->execute([$sectionId]);
            $targetClasses = $rows->fetchAll(\PDO::FETCH_COLUMN);
        } else {
            $_SESSION['error'] = 'Select a section or class to generate.';
            $this->redirect('/timetable/builder');
        }

        if (empty($targetClasses)) {
            $_SESSION['error'] = 'No classes found for the selected section.';
            $this->redirectBuilder($sectionId, $classId);
        }

        // Load template slots (period type only — breaks don't go into timetable)
        $slots = $this->loadTemplateSlots($db, $sectionId, $classId);
        $periodSlots = array_filter($slots, fn($s) => $s['slot_type'] === 'period');

        if (empty($periodSlots)) {
            $_SESSION['error'] = 'No period slots in template. Add periods first.';
            $this->redirectBuilder($sectionId, $classId);
        }

        $inserted = 0;
        foreach ($targetClasses as $cid) {
            if ($overwrite) {
                // Clear existing timetable for this class
                $db->prepare("DELETE FROM timetable WHERE class_id=?")->execute([$cid]);
            }

            foreach ($periodSlots as $slot) {
                // Skip if no subject/teacher assigned
                if (!$slot['subject_id'] || !$slot['teacher_id']) continue;

                // Conflict check (skip if overwrite cleared already)
                if (!$overwrite) {
                    $chk = $db->prepare("SELECT COUNT(*) FROM timetable WHERE class_id=? AND day=? AND start_time<? AND end_time>?");
                    $chk->execute([$cid, $slot['day'], $slot['end_time'], $slot['start_time']]);
                    if ($chk->fetchColumn()) continue;
                }

                $db->prepare(
                    "INSERT INTO timetable (class_id,subject_id,teacher_id,day,start_time,end_time) VALUES (?,?,?,?,?,?)"
                )->execute([$cid, $slot['subject_id'], $slot['teacher_id'], $slot['day'], $slot['start_time'], $slot['end_time']]);
                $inserted++;
            }
        }

        $_SESSION['success'] = "Timetable generated: {$inserted} period(s) saved across " . count($targetClasses) . " class(es).";
        $this->redirectBuilder($sectionId, $classId);
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    private function loadTemplateSlots(\PDO $db, ?int $sectionId, ?int $classId): array
    {
        // Priority: class-specific > section-wide > global
        if ($classId) {
            $stmt = $db->prepare(
                "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
                 FROM timetable_templates t
                 LEFT JOIN subjects sub ON sub.id=t.subject_id
                 LEFT JOIN users u ON u.id=t.teacher_id
                 WHERE t.class_id=?
                 ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.sort_order, t.start_time"
            );
            $stmt->execute([$classId]);
        } elseif ($sectionId) {
            $stmt = $db->prepare(
                "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
                 FROM timetable_templates t
                 LEFT JOIN subjects sub ON sub.id=t.subject_id
                 LEFT JOIN users u ON u.id=t.teacher_id
                 WHERE t.section_id=? AND t.class_id IS NULL
                 ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.sort_order, t.start_time"
            );
            $stmt->execute([$sectionId]);
        } else {
            return [];
        }
        return $stmt->fetchAll();
    }

    private function redirectBuilder(?int $sectionId, ?int $classId): void
    {
        $q = http_build_query(array_filter(['tpl_section_id' => $sectionId, 'tpl_class_id' => $classId]));
        $this->redirect('/timetable/builder' . ($q ? '?' . $q : ''));
    }
}
