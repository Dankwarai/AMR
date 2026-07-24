<?php
$className = htmlspecialchars($class['name'] . ' ' . $class['arm']);
$section   = htmlspecialchars($class['section_name']);
$totalStu  = $stats['students'];
$boyPct    = $totalStu > 0 ? round(($stats['total_boys']  / $totalStu) * 100) : 0;
$girlPct   = $totalStu > 0 ? round(($stats['total_girls'] / $totalStu) * 100) : 0;
$attPct    = ($stats['present_today'] + $stats['absent_today']) > 0
    ? round($stats['present_today'] / ($stats['present_today'] + $stats['absent_today']) * 100)
    : 0;
?>

<!-- ── Page Header ──────────────────────────────────────────────────────── -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
  <div>
    <h4 style="font-size:1.4rem;">
      <i class="ri-user-star-line me-2" style="color:var(--primary)"></i>
      My Class — <span style="color:var(--primary)"><?= $className ?></span>
    </h4>
    <p style="margin:0;color:#888;font-size:.88rem;">
      <span class="badge" style="background:var(--primary-light);color:var(--primary);font-size:.78rem;">
        <?= $section ?>
      </span>
      &nbsp;Class Master Dashboard
      <?php if ($termRow): ?>
      &nbsp;·&nbsp;<span style="color:#aaa;"><?= htmlspecialchars($termRow['name']) ?></span>
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/my-class/attendance" class="btn-primary-custom">
      <i class="ri-checkbox-circle-line me-1"></i> Mark Attendance
    </a>
    <a href="<?= APP_URL ?>/my-class/exams" class="btn btn-outline-secondary">
      <i class="ri-send-plane-line me-1"></i> Exam Submissions
    </a>
    <a href="<?= APP_URL ?>/my-class/export-students" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export
    </a>
  </div>
</div>

<!-- ── Stat Cards Row ──────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <a href="<?= APP_URL ?>/my-class/students" class="text-decoration-none">
      <div class="stat-card" style="border-left:4px solid var(--primary);transition:transform .2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
        <div class="stat-icon green"><i class="ri-group-line"></i></div>
        <div>
          <div class="stat-value"><?= $totalStu ?></div>
          <div class="stat-label">Total Students</div>
          <div style="font-size:.7rem;color:#aaa;margin-top:2px;"><?= $stats['total_boys'] ?> boys · <?= $stats['total_girls'] ?> girls</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= APP_URL ?>/my-class/attendance" class="text-decoration-none">
      <div class="stat-card" style="border-left:4px solid <?= $attPct >= 80 ? 'var(--primary)' : ($attPct >= 60 ? '#f59e0b' : 'var(--red)') ?>;transition:transform .2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
        <div class="stat-icon <?= $attPct >= 80 ? 'green' : 'maroon' ?>"><i class="ri-checkbox-circle-line"></i></div>
        <div>
          <div class="stat-value"><?= $stats['present_today'] ?></div>
          <div class="stat-label">Present Today</div>
          <div style="font-size:.7rem;color:#aaa;margin-top:2px;"><?= $attPct ?>% attendance · <?= $stats['absent_today'] ?> absent</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= APP_URL ?>/my-class/assignments" class="text-decoration-none">
      <div class="stat-card" style="border-left:4px solid var(--maroon);transition:transform .2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
        <div class="stat-icon maroon"><i class="ri-file-list-line"></i></div>
        <div>
          <div class="stat-value"><?= $stats['assignments'] ?></div>
          <div class="stat-label">Assignments</div>
          <div style="font-size:.7rem;color:#aaa;margin-top:2px;"><?= $stats['subjects'] ?> subject<?= $stats['subjects'] != 1 ? 's' : '' ?> assigned</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= APP_URL ?>/my-class/exams" class="text-decoration-none">
      <div class="stat-card" style="border-left:4px solid <?= $stats['exams_pending'] > 0 ? '#f59e0b' : 'var(--primary)' ?>;transition:transform .2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
        <div class="stat-icon <?= $stats['exams_pending'] > 0 ? 'maroon' : 'green' ?>"><i class="ri-pencil-ruler-line"></i></div>
        <div>
          <div class="stat-value"><?= $stats['exams_pending'] ?></div>
          <div class="stat-label">Exams Pending</div>
          <div style="font-size:.7rem;color:#aaa;margin-top:2px;"><?= $stats['pending_results'] ?> result approval(s)</div>
        </div>
      </div>
    </a>
  </div>
</div>

<!-- ── Today's Attendance Bar ──────────────────────────────────────────── -->
<?php if ($stats['students'] > 0): ?>
<div class="card mb-4">
  <div class="card-body py-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span style="font-weight:600;font-size:.88rem;"><i class="ri-bar-chart-line me-2" style="color:var(--primary)"></i>Today's Attendance</span>
      <a href="<?= APP_URL ?>/my-class/attendance" style="font-size:.78rem;color:var(--primary);">Mark / Edit →</a>
    </div>
    <div style="height:10px;background:#f0f0f0;border-radius:5px;overflow:hidden;display:flex;">
      <div style="width:<?= $attPct ?>%;background:var(--primary);transition:width .8s ease;"></div>
      <div style="width:<?= $totalStu > 0 ? round($stats['absent_today']/$totalStu*100) : 0 ?>%;background:var(--red);"></div>
    </div>
    <div class="d-flex gap-4 mt-2" style="font-size:.75rem;color:#888;">
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--primary);margin-right:4px;"></span>Present <?= $stats['present_today'] ?></span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--red);margin-right:4px;"></span>Absent <?= $stats['absent_today'] ?></span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#e5e7eb;margin-right:4px;"></span>Not marked <?= max(0, $totalStu - $stats['present_today'] - $stats['absent_today']) ?></span>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ── Middle Row: Today's Timetable + Top Students ──────────────────── -->
<div class="row g-4 mb-4">

  <!-- Today's Timetable -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2 px-4"
           style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <span><i class="ri-calendar-schedule-line me-2"></i><strong>Today's Schedule</strong></span>
        <a href="<?= APP_URL ?>/my-class/timetable" style="font-size:.75rem;color:rgba(255,255,255,.7);">Full →</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($todaySlots)): ?>
        <div class="text-center text-muted py-4">
          <i class="ri-calendar-schedule-line" style="font-size:2rem;opacity:.3;"></i>
          <p class="mt-2 mb-0 small">No lessons scheduled today</p>
        </div>
        <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($todaySlots as $s): ?>
          <div class="list-group-item border-0 py-2 px-4">
            <div class="d-flex align-items-center gap-3">
              <div style="background:color-mix(in srgb, var(--primary) 10%, transparent);color:var(--primary);border-radius:6px;padding:6px 10px;font-size:.72rem;font-weight:700;white-space:nowrap;min-width:80px;text-align:center;">
                <?= substr($s['start_time'],0,5) ?><br><?= substr($s['end_time'],0,5) ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($s['subject_name']) ?></div>
                <div style="font-size:.75rem;color:#aaa;"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Top Students -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2 px-4"
           style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <span><i class="ri-trophy-line me-2"></i><strong>Top Students This Term</strong></span>
        <a href="<?= APP_URL ?>/my-class/results" style="font-size:.75rem;color:rgba(255,255,255,.7);">Results →</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($topStudents)): ?>
        <div class="text-center text-muted py-4">
          <i class="ri-bar-chart-line" style="font-size:2rem;opacity:.3;"></i>
          <p class="mt-2 mb-0 small">No results recorded yet</p>
        </div>
        <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($topStudents as $i => $s): ?>
          <div class="list-group-item border-0 py-2 px-4 d-flex align-items-center gap-3">
            <div style="width:28px;height:28px;border-radius:50%;background:<?= ['var(--primary)','var(--maroon)','#888','#aaa','#ccc'][$i] ?? '#eee' ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">
              <?= $i + 1 ?>
            </div>
            <div style="flex:1;font-size:.88rem;font-weight:600;"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
            <div style="font-size:.82rem;color:var(--primary);font-weight:700;"><?= round($s['avg_score'], 1) ?>%</div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ── Bottom Row: Recent Assignments + Quick Actions ─────────────────── -->
<div class="row g-4">

  <!-- Recent Assignments -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center py-2 px-4"
           style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <span><i class="ri-file-list-line me-2"></i><strong>Recent Assignments</strong></span>
        <a href="<?= APP_URL ?>/my-class/assignments" style="font-size:.75rem;color:rgba(255,255,255,.7);">All →</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($recentAssignments)): ?>
        <div class="text-center text-muted py-4">
          <i class="ri-file-list-line" style="font-size:2rem;opacity:.3;"></i>
          <p class="mt-2 mb-0 small">No assignments yet</p>
        </div>
        <?php else: ?>
        <?php foreach ($recentAssignments as $a): ?>
        <div class="px-4 py-3" style="border-bottom:1px solid #f5f5f5;">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($a['title']) ?></div>
              <div style="font-size:.75rem;color:#aaa;"><?= htmlspecialchars($a['subject_name']) ?>
                <?php if ($a['due_date']): ?>
                  · Due <?= date('d M', strtotime($a['due_date'])) ?>
                <?php endif; ?>
              </div>
            </div>
            <div style="text-align:right;">
              <div style="font-size:.78rem;font-weight:600;color:var(--primary);"><?= $a['submissions'] ?> / <?= $a['total_students'] ?></div>
              <div style="font-size:.7rem;color:#aaa;">submitted</div>
            </div>
          </div>
          <!-- Submission progress bar -->
          <?php $pct = $a['total_students'] > 0 ? round($a['submissions']/$a['total_students']*100) : 0; ?>
          <div style="height:4px;background:#f0f0f0;border-radius:2px;margin-top:6px;">
            <div style="width:<?= $pct ?>%;height:100%;background:var(--primary);border-radius:2px;"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick Actions Panel -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header py-2 px-4"
           style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <i class="ri-apps-line me-2"></i><strong>Quick Actions</strong>
      </div>
      <div class="card-body p-3">
        <?php
        $actions = [
          ['/my-class/students',   'ri-group-line',             'Manage Students',   'View, export student list'],
          ['/my-class/attendance', 'ri-checkbox-circle-line',   'Mark Attendance',   'Record daily attendance'],
          ['/my-class/results',    'ri-bar-chart-line',         'Class Results',     'View & approve term results'],
          ['/my-class/timetable',  'ri-calendar-schedule-line', 'View Timetable',    'Weekly class schedule'],
          ['/my-class/assignments','ri-file-list-line',         'Assignments',       'Track submitted work'],
          ['/my-class/exams',      'ri-send-plane-line',        'Send Exams',        'Submit to Exam Officer'],
        ];
        foreach ($actions as [$url, $icon, $title, $desc]): ?>
        <a href="<?= APP_URL . $url ?>" class="text-decoration-none d-flex align-items-center gap-3 p-2 mb-1"
           style="border-radius:8px;transition:background .15s;" onmouseover="this.style.background='color-mix(in srgb, var(--primary) 8%, transparent)'" onmouseout="this.style.background=''">
          <div style="width:36px;height:36px;border-radius:8px;background:color-mix(in srgb, var(--primary) 10%, transparent);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">
            <i class="<?= $icon ?>"></i>
          </div>
          <div>
            <div style="font-weight:600;font-size:.85rem;color:#1a1a1a;"><?= $title ?></div>
            <div style="font-size:.72rem;color:#aaa;"><?= $desc ?></div>
          </div>
          <i class="ri-arrow-right-s-line ms-auto" style="color:#ddd;"></i>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>
