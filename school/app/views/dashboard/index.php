<?php
$iconMap = [
    'students'          => ['icon' => 'ri-group-line',               'color' => 'green',  'label' => 'Total Students'],
    'teachers'          => ['icon' => 'ri-user-star-line',           'color' => 'maroon', 'label' => 'Total Teachers'],
    'total_users'       => ['icon' => 'ri-shield-user-line',          'color' => 'blue',   'label' => 'System Accounts'],
    'classes'           => ['icon' => 'ri-building-line',            'color' => 'blue',   'label' => 'Classes'],
    'payments'          => ['icon' => 'ri-money-dollar-circle-line', 'color' => 'green',  'label' => 'Term Revenue'],
    'pending_approvals' => ['icon' => 'ri-time-line',                'color' => 'red',    'label' => 'Result Approvals'],
    'best_student'      => ['icon' => 'ri-trophy-line',              'color' => 'maroon', 'label' => 'Best Student'],
    'assignments'       => ['icon' => 'ri-file-list-line',           'color' => 'blue',   'label' => 'Assignments'],
    'class_master_of'   => ['icon' => 'ri-user-star-line',           'color' => 'maroon', 'label' => 'Class Master Of'],
    'total_collected'   => ['icon' => 'ri-money-dollar-circle-line', 'color' => 'green',  'label' => 'Total Collected'],
    'invoices'          => ['icon' => 'ri-bill-line',                'color' => 'maroon', 'label' => 'Invoices'],
    'subjects'          => ['icon' => 'ri-book-open-line',           'color' => 'blue',   'label' => 'My Subjects'],
    'children'          => ['icon' => 'ri-parent-line',              'color' => 'green',  'label' => 'My Children'],
    'active_exams'      => ['icon' => 'ri-computer-line',            'color' => 'red',    'label' => 'Live CBT Exams'],
    'pending_admissions' => ['icon' => 'ri-user-received-line',      'color' => 'blue',   'label' => 'New Admissions'],
];
?>

<div class="page-header mb-5 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="d-flex align-items-center gap-3">
    <div class="user-avatar" role="img" aria-label="<?= htmlspecialchars($user['name'] ?? $user['first_name'] ?? 'User') ?> avatar" style="width:60px;height:60px;font-size:1.5rem;border-radius:18px;">
      <?= strtoupper(substr($user['name'] ?? ($user['first_name'] ?? 'U'), 0, 1)) ?>
    </div>
    <div>
      <h4 class="mb-0">Welcome back, <?= htmlspecialchars(explode(' ', $user['name'] ?? ($user['first_name'] ?? 'User'))[0]) ?> <i class="ri-hand-wave-line"></i></h4>
      <p class="mb-0 text-muted small">
        <?= in_array($role, ['head_master']) ? 'Head Master' : ucfirst(str_replace('_', ' ', $role)) ?>
        <?php
        $sid = \middleware\Auth::sectionId();
        if ($sid):
          $sn = \Database::connect()->prepare("SELECT name FROM sections WHERE id=?");
          $sn->execute([$sid]);
          $label = $sn->fetchColumn();
          if ($label): ?> &bull; <?= htmlspecialchars($label) ?><?php endif;
        endif;
        ?> &bull; <?= htmlspecialchars($settings['school_name'] ?? '') ?>
      </p>
    </div>
  </div>
  
  <?php if (!empty($stats['active_term'])): ?>
  <div class="d-flex align-items-center gap-2 px-3 py-2 bg-white rounded-3 shadow-sm border border-light">
    <div class="text-center border-end pe-3 me-2">
      <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Session</div>
      <div class="fw-bold text-primary"><?= htmlspecialchars($stats['active_term']['session_name'] ?? 'N/A') ?></div>
    </div>
    <div class="text-center">
      <div class="small text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Current Term</div>
      <div class="fw-bold text-success"><?= htmlspecialchars($stats['active_term']['name'] ?? 'N/A') ?> Term</div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (in_array($role, ['super_admin', 'proprietor'])): ?>
<!-- Brand Colors Quick-Edit -->
<form method="POST" action="<?= APP_URL ?>/settings/save" class="mb-4">
  <?= $this->csrfField() ?>
  <input type="hidden" name="tab" value="school">
  <div class="card border-0 shadow-sm">
    <div class="card-body py-3 px-4">
      <div class="d-flex align-items-center gap-4 flex-wrap">
        <span class="fw-semibold small" style="color:var(--primary);white-space:nowrap;">
          <i class="ri-palette-line me-1"></i>Brand Colors
        </span>
        <?php foreach ([
          'color_primary' => 'Sidebar & Buttons',
          'color_white'   => 'Surfaces & Cards',
          'color_red'     => 'Alerts & Badges',
          'color_maroon'  => 'Accent / Stats',
        ] as $ck => $cl): ?>
        <div class="d-flex align-items-center gap-2">
          <input type="color" name="<?= $ck ?>"
                 value="<?= htmlspecialchars($settings[$ck] ?? match($ck) {
                     'color_primary' => '#546B41',
                     'color_white'   => '#ffffff',
                     'color_red'     => '#DC2626',
                     default         => '#800000',
                 }) ?>"
                 class="form-control-color border-0 rounded-3" style="width:36px;height:36px;cursor:pointer;padding:2px;"
                 oninput="liveColorPreview(this)" title="<?= $cl ?>">
          <span class="text-muted" style="font-size:.72rem;"><?= $cl ?></span>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-sm btn-primary-custom ms-auto px-3">
          <i class="ri-save-line me-1"></i>Apply
        </button>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>

<!-- Stat Cards -->
<div class="row g-4 mb-5 fade-in-section">
  <?php foreach ($stats as $key => $value):
    if ($value === null || in_array($key, ['enrollment', 'total_expected', 'debt_profile', 'assessment_progress', 'active_term', 'best_per_class'])) continue;

    if ($key === 'class_master_of') {
        if (!$value) continue;
        $meta = $iconMap['class_master_of'];
    ?>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card border-0">
        <div class="stat-icon maroon"><i class="<?= $meta['icon'] ?>"></i></div>
        <div>
          <div class="stat-value" style="font-size:1.1rem;"><?= htmlspecialchars($value) ?></div>
          <div class="stat-label"><?= $meta['label'] ?></div>
        </div>
      </div>
    </div>
    <?php continue; } ?>

    <?php if ($key === 'best_student'): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card border-0">
        <div class="stat-icon maroon"><i class="ri-trophy-line"></i></div>
        <div>
          <div class="stat-value" style="font-size:.95rem;line-height:1.3;"><?= htmlspecialchars($value) ?></div>
          <div class="stat-label">Best Student</div>
        </div>
      </div>
    </div>
    <?php continue; endif; ?>

    <?php if ($key === 'pending_approvals' && $value > 0): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card border-0" style="border-left: 4px solid var(--red);">
        <div class="stat-icon red"><i class="ri-time-line"></i></div>
        <div>
          <div class="stat-value" data-count="<?= (int)$value ?>"><?= (int)$value ?></div>
          <div class="stat-label">Result Review <a href="<?= APP_URL ?>/results" class="text-danger ms-1 text-decoration-none fw-bold" aria-label="View result reviews">View →</a></div>
        </div>
      </div>
    </div>
    <?php continue; endif; ?>

    <?php if ($key === 'active_exams'): ?>
    <div class="col-sm-6 col-xl-3">
      <a href="<?= APP_URL ?>/exams" class="text-decoration-none">
        <div class="stat-card border-0">
          <div class="stat-icon red"><i class="ri-computer-line"></i></div>
          <div>
            <div class="stat-value" data-count="<?= (int)$value ?>"><?= (int)$value ?></div>
            <div class="stat-label">Live CBT Exams <span class="text-danger ms-1">→</span></div>
          </div>
        </div>
      </a>
    </div>
    <?php continue; endif; ?>

    <?php if ($key === 'pending_admissions' && $value > 0): ?>
    <div class="col-sm-6 col-xl-3">
      <a href="<?= APP_URL ?>/registrations" class="text-decoration-none">
        <div class="stat-card border-0 animate__animated animate__fadeInUp" style="border-left: 4px solid var(--accent);">
          <div class="stat-icon blue"><i class="ri-user-received-line"></i></div>
          <div>
            <div class="stat-value" data-count="<?= (int)$value ?>"><?= (int)$value ?></div>
            <div class="stat-label">New Admissions <span class="text-primary ms-1">Review →</span></div>
          </div>
        </div>
      </a>
    </div>
    <?php continue; endif; ?>

    <?php
    $meta = $iconMap[$key] ?? ['icon' => 'ri-bar-chart-line', 'color' => 'green', 'label' => ucfirst($key)];
    $isAmount = in_array($key, ['payments','total_collected']);
    $dataPrefix = $isAmount ? ($settings['currency'] ?? 'NGN') . ' ' : '';
  ?>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon <?= $meta['color'] ?>"><i class="<?= $meta['icon'] ?>"></i></div>
      <div>
        <div class="stat-value" data-count="<?= (int)$value ?>" data-prefix="<?= $dataPrefix ?>"><?= $dataPrefix . number_format((float)$value) ?></div>
        <div class="stat-label"><?= $meta['label'] ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Main Content Row -->
<div class="row g-4 fade-in-section">
  
  <?php if (in_array($role, ['super_admin','principal','proprietor'])): ?>
  <!-- Nigerian Standard: Debt Profile Card -->
  <div class="col-lg-4">
    <div class="card border-0 h-100 shadow-sm" style="background: linear-gradient(135deg, #fff 0%, #fdf2f2 100%);">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="ri-money-dollar-circle-line me-2 text-danger"></i>Debt Profile</span>
        <a href="<?= APP_URL ?>/finance/debtors" class="small text-danger text-decoration-none fw-bold">Full List →</a>
      </div>
      <div class="card-body">
        <div class="text-center mb-4">
          <div class="display-6 fw-bold text-danger"><?= ($settings['currency'] ?? 'NGN') ?> <?= number_format($stats['debt_profile']['total_debt'] ?? 0) ?></div>
          <div class="small text-muted text-uppercase fw-bold ls-1">Total Outstanding Debt</div>
        </div>
        <div class="d-flex justify-content-around text-center gap-2">
          <div class="p-2 flex-grow-1 bg-white rounded-3 border border-light">
            <div class="h5 mb-0 fw-bold text-success"><?= $stats['debt_profile']['cleared'] ?></div>
            <div class="small text-muted" style="font-size: 0.65rem;">Cleared</div>
          </div>
          <div class="p-2 flex-grow-1 bg-white rounded-3 border border-light">
            <div class="h5 mb-0 fw-bold text-danger"><?= $stats['debt_profile']['debtors'] ?></div>
            <div class="small text-muted" style="font-size: 0.65rem;">Debtors</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Nigerian Standard: Assessment Progress Card -->
  <div class="col-lg-4">
    <div class="card border-0 h-100 shadow-sm">
      <div class="card-header border-0 bg-transparent py-3">
        <span class="fw-bold"><i class="ri-edit-2-line me-2 text-primary"></i>Assessment Progress</span>
      </div>
      <div class="card-body">
        <?php $prog = $stats['assessment_progress']; ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1 small">
            <span class="text-muted">1st Continuous Assessment (CA1)</span>
            <span class="fw-bold"><?= $prog['ca1'] ?>%</span>
          </div>
          <div class="progress" style="height: 6px; background: #f0f0f0;">
            <div class="progress-bar bg-primary" style="width: <?= $prog['ca1'] ?>%"></div>
          </div>
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1 small">
            <span class="text-muted">2nd Continuous Assessment (CA2)</span>
            <span class="fw-bold"><?= $prog['ca2'] ?>%</span>
          </div>
          <div class="progress" style="height: 6px; background: #f0f0f0;">
            <div class="progress-bar bg-info" style="width: <?= $prog['ca2'] ?>%"></div>
          </div>
        </div>
        <div>
          <div class="d-flex justify-content-between mb-1 small">
            <span class="text-muted">Terminal Examination Marks</span>
            <span class="fw-bold"><?= $prog['exam'] ?>%</span>
          </div>
          <div class="progress" style="height: 6px; background: #f0f0f0;">
            <div class="progress-bar bg-success" style="width: <?= $prog['exam'] ?>%"></div>
          </div>
        </div>
        <div class="mt-4 pt-2 text-center border-top">
          <span class="small text-muted">Total Entries: <strong><?= number_format($prog['total_entries']) ?></strong> records</span>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 h-100 shadow-sm">
      <div class="card-header border-0 bg-transparent py-3">
        <span class="fw-bold"><i class="ri-apps-line me-2 text-maroon"></i>Quick Broadsheets</span>
      </div>
      <div class="card-body p-0">
        <div class="list-group list-group-flush">
          <?php 
          // Get top 5 classes by name for quick access
          $quickClasses = array_slice($stats['best_per_class'] ?? [], 0, 5); 
          foreach ($quickClasses as $c): ?>
          <a href="<?= APP_URL ?>/results/broadsheet?class_name=<?= urlencode($c['class_name']) ?>" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-bold small"><?= htmlspecialchars($c['class_name'] . ' ' . $c['arm']) ?></div>
              <div class="text-muted" style="font-size: 0.7rem;">Academic Summary</div>
            </div>
            <i class="ri-arrow-right-s-line text-muted"></i>
          </a>
          <?php endforeach; ?>
          <?php if (empty($quickClasses)): ?>
          <div class="text-center py-5 text-muted small">No class data available.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Student Enrollment</span>
        <div class="dropdown">
          <button class="btn btn-sm btn-light border-0" data-bs-toggle="dropdown"><i class="ri-more-2-fill"></i></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#">All Sections</a></li>
          </ul>
        </div>
      </div>
      <div class="card-body" style="height:320px; position:relative;">
        <canvas id="enrollChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header border-0 bg-transparent">Fee Revenue Projection</div>
      <div class="card-body">
        <div style="height:250px; position:relative;">
          <canvas id="feeChart"></canvas>
        </div>
        <div class="mt-4">
          <div class="d-flex justify-content-between mb-2">
            <span class="small text-muted">Collected</span>
            <span class="small fw-bold text-success"><?= $dataPrefix . number_format($stats['payments'] ?? 0) ?></span>
          </div>
          <div class="progress" style="height:8px;border-radius:10px;background:#f1f5f9;">
            <?php 
              $collected = (float)($stats['payments'] ?? 0);
              $expected = (float)($stats['total_expected'] ?? 0);
              $percent = $expected > 0 ? ($collected / $expected) * 100 : 0;
            ?>
            <div class="progress-bar bg-success" style="width: <?= min(100, $percent) ?>%;border-radius:10px;"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php elseif ($role === 'vice_principal'): ?>
  <div class="col-lg-8">
    <div class="card border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Attendance — Last 7 Days</span>
        <a href="<?= APP_URL ?>/attendance/report" class="btn btn-sm btn-light text-primary border-0 fw-bold">Full Report</a>
      </div>
      <div class="card-body" style="height:280px;position:relative;">
        <canvas id="vpAttendChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0">
      <div class="card-header">Today's Attendance</div>
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="text-success fw-bold"><i class="ri-checkbox-circle-line me-1"></i>Present</span>
          <span class="fs-4 fw-bold"><?= (int)($presentToday ?? 0) ?></span>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
          <span class="text-danger fw-bold"><i class="ri-close-circle-line me-1"></i>Absent</span>
          <span class="fs-4 fw-bold"><?= (int)($absentToday ?? 0) ?></span>
        </div>
        <hr>
        <p class="small text-muted mb-2 fw-bold">Pending Assignments</p>
        <?php foreach (($pendingAssignments ?? []) as $a): ?>
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-truncate me-2"><?= htmlspecialchars($a['title']) ?></span>
          <span class="badge bg-light text-dark"><?= $a['class_name'] ?></span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($pendingAssignments ?? [])): ?>
        <p class="small text-muted">No pending assignments.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php elseif ($role === 'exams_officer'): ?>
  <div class="col-lg-8">
    <div class="card border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Result Entry Progress</span>
        <span class="badge bg-light text-primary border-0">Current Term</span>
      </div>
      <div class="card-body" style="max-height:320px; overflow-y:auto;">
        <?php if (!empty($progress)): ?>
          <?php foreach ($progress as $p): 
            $perc = $p['total_subjects'] > 0 ? ($p['uploaded_subjects'] / $p['total_subjects']) * 100 : 0;
            $color = $perc == 100 ? 'success' : ($perc > 50 ? 'primary' : 'warning');
          ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <span class="small fw-bold"><?= htmlspecialchars($p['name']) ?></span>
              <span class="small text-muted"><?= $p['uploaded_subjects'] ?>/<?= $p['total_subjects'] ?> Subjects</span>
            </div>
            <div class="progress" style="height:6px; background:#f1f5f9;">
              <div class="progress-bar bg-<?= $color ?>" style="width: <?= $perc ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-center py-5">No classes found</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0">
      <div class="card-header">Academic Performance</div>
      <div class="card-body">
        <div style="height:200px; position:relative;">
          <canvas id="performanceChart"></canvas>
        </div>
        <div class="mt-3 d-flex flex-column gap-2">
          <a href="<?= APP_URL ?>/results" class="btn btn-sm btn-outline-primary w-100"><i class="ri-bar-chart-line me-1"></i>Enter / Review Results</a>
          <a href="<?= APP_URL ?>/exams/create" class="btn btn-sm btn-outline-secondary w-100"><i class="ri-add-line me-1"></i>Create CBT Exam</a>
          <a href="<?= APP_URL ?>/reports" class="btn btn-sm btn-outline-secondary w-100"><i class="ri-file-chart-line me-1"></i>Generate Reports</a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="col-lg-6">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-trophy-line me-1"></i>Best Student per Class</span>
        <span class="badge bg-light text-primary border-0">Performance</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle" aria-label="Best students per class">
            <caption class="visually-hidden">Best performing students in each class</caption>
            <thead>
              <tr class="small text-muted">
                <th class="ps-4" scope="col">Class</th>
                <th scope="col">Student</th>
                <th class="text-end pe-4" scope="col">Avg Score</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($stats['best_per_class'])): ?>
              <tr><td colspan="3" class="text-center py-5 text-muted">No approved results yet.</td></tr>
              <?php else: foreach ($stats['best_per_class'] as $b): ?>
              <tr>
                <td class="ps-4">
                  <div class="fw-bold text-dark"><?= htmlspecialchars($b['class_name'] . ' ' . $b['arm']) ?></div>
                </td>
                <td>
                  <div class="small fw-semibold text-primary"><?= htmlspecialchars($b['first_name'] . ' ' . $b['last_name']) ?></div>
                </td>
                <td class="text-end pe-4">
                  <span class="badge bg-success-subtle text-success border-0"><?= number_format($b['avg_total'], 1) ?>%</span>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Today's Schedule</span>
        <a href="<?= APP_URL ?>/timetable" class="btn btn-sm btn-light text-primary border-0 fw-bold">View All</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <tbody id="todaySchedule">
              <tr><td class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Recent Notifications</span>
        <a href="<?= APP_URL ?>/notifications" class="btn btn-sm btn-light text-primary border-0 fw-bold">Mark all as read</a>
      </div>
      <div class="card-body" id="notifList">
        <div class="skeleton mb-3" style="height:60px;width:100%;opacity:0.5;"></div>
        <div class="skeleton mb-3" style="height:60px;width:100%;opacity:0.3;"></div>
        <div class="skeleton" style="height:60px;width:100%;opacity:0.1;"></div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
// Chart customization
const isDark    = document.body.classList.contains('dark-theme');
const textClr   = isDark ? '#94a3b8' : '#64748b';
const gridClr   = isDark ? 'rgba(255,255,255,0.06)' : '#f1f5f9';
const emptyClr  = isDark ? 'rgba(255,255,255,0.08)' : '#f1f5f9';
Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color = textClr;

<?php if (in_array($role, ['super_admin','principal','proprietor'])): ?>
// Enrollment Chart
const ctxEnroll = document.getElementById('enrollChart').getContext('2d');
const enrollmentData = <?= json_encode($stats['enrollment'] ?? []) ?>;
const enrollLabels = Object.keys(enrollmentData);
const enrollValues = Object.values(enrollmentData);

new Chart(ctxEnroll, {
  type: 'bar',
  data: {
    labels: enrollLabels,
    datasets: [{
      label: 'Students',
      data: enrollValues,
      backgroundColor: <?= json_encode($settings['color_primary'] ?? '#546B41') ?>,
      borderRadius: 12,
      barThickness: 40,
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { border: { display: false }, grid: { color: gridClr }, ticks: { color: textClr }, beginAtZero: true },
      x: { border: { display: false }, grid: { display: false }, ticks: { color: textClr } }
    }
  }
});

// Fee Collection Chart
const collected = <?= (float)($stats['payments'] ?? 0) ?>;
const expected = <?= (float)($stats['total_expected'] ?? 0) ?>;
const outstanding = Math.max(0, expected - collected);

new Chart(document.getElementById('feeChart'), {
  type: 'doughnut',
  data: {
    labels: ['Collected', 'Outstanding'],
    datasets: [{
      data: [collected, outstanding],
      backgroundColor: [<?= json_encode($settings['color_primary'] ?? '#546B41') ?>, emptyClr],
      borderWidth: 0,
      hoverOffset: 4
    }]
  },
  options: { 
  responsive: true, 
  maintainAspectRatio: false,
  cutout: '75%', 
  plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
  }
  });
  <?php endif; ?>

  <?php if ($role === 'vice_principal'): ?>
  <?php $trend = $attendanceTrend ?? []; ?>
  new Chart(document.getElementById('vpAttendChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($trend, 'date')) ?>,
      datasets: [
        { label: 'Present', data: <?= json_encode(array_map('intval', array_column($trend, 'present'))) ?>, backgroundColor: <?= json_encode($settings['color_primary'] ?? '#546B41') ?>, borderRadius: 6 },
        { label: 'Absent',  data: <?= json_encode(array_map('intval', array_column($trend, 'absent'))) ?>,  backgroundColor: '<?= $settings['color_red'] ?? '#DC2626' ?>', borderRadius: 6 }
      ]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } }, scales:{ x:{ grid:{ display:false } }, y:{ beginAtZero:true, border:{ display:false } } } }
  });
  <?php endif; ?>

  <?php if ($role === 'exams_officer'): ?>
  new Chart(document.getElementById('performanceChart'), {
  type: 'line',
  data: {
  labels: <?= json_encode(array_column($perfData ?? [], 'name')) ?: '["1st Term","2nd Term","3rd Term"]' ?>,
  datasets: [{
    label: 'Average Score',
    data: <?= json_encode(array_map('floatval', array_column($perfData ?? [], 'avg_score'))) ?: '[0,0,0]' ?>,
    borderColor: <?= json_encode($settings['color_primary'] ?? '#546B41') ?>,
    backgroundColor: 'color-mix(in srgb, var(--primary) 10%, transparent)',
    fill: true,
    tension: 0.4
  }]
  },
  options: { 
  responsive: true, 
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    y: { beginAtZero: true, max: 100 },
    x: { grid: { display: false } }
  }
  }
  });
  <?php endif; ?>
// Load today's schedule via AJAX
fetch('<?= APP_URL ?>/api/today-schedule')
  .then(r => r.json())
  .then(data => {
    const tbody = document.getElementById('todaySchedule');
    if (!data.length) { tbody.innerHTML = '<tr><td class="text-center py-5 text-muted">No activities today</td></tr>'; return; }
    tbody.innerHTML = data.map(a =>
      `<tr>
        <td class="ps-4">
          <div class="fw-bold text-dark">${a.name}</div>
          <div class="small text-muted">${a.section ?? 'All Sections'}</div>
        </td>
        <td class="text-end pe-4">
          <span class="badge bg-light text-primary border-0">${a.start_time} – ${a.end_time}</span>
        </td>
      </tr>`
    ).join('');
  }).catch(() => {
    document.getElementById('todaySchedule').innerHTML = '<tr><td class="text-center py-5 text-muted">—</td></tr>';
  });

// Redundant notification fetch removed for performance.
})();
</script>

<style>
.hover-bg-light:hover { background: #f8fafc !important; cursor: pointer; }
.transition-all { transition: all 0.2s ease; }
.ls-1 { letter-spacing: 1px; }
</style>
