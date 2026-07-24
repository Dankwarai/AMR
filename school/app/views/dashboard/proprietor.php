<?php $currency = $settings['currency'] ?? 'NGN'; ?>

<!-- Owner greeting -->
<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="d-flex align-items-center gap-3">
    <div style="width:64px;height:64px;border-radius:18px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));
                display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#fff;font-weight:800;
                box-shadow:0 8px 20px color-mix(in srgb, var(--primary) 35%, transparent);">
      <?= strtoupper(substr($user['name'] ?? ($user['first_name'] ?? 'P'), 0, 1)) ?>
    </div>
    <div>
      <h4 class="mb-0">Welcome, <?= htmlspecialchars(explode(' ', $user['name'] ?? ($user['first_name'] ?? 'Proprietor'))[0]) ?>
        <span class="badge ms-2" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));font-size:.65rem;vertical-align:middle;padding:4px 10px;border-radius:99px;">
          <i class="ri-vip-crown-2-fill me-1"></i>School Owner
        </span>
      </h4>
      <p class="mb-0 text-muted small">
        <?php
        $sid = \middleware\Auth::sectionId();
        if ($sid):
          $sn = \Database::connect()->prepare("SELECT name FROM sections WHERE id=?");
          $sn->execute([$sid]);
          $label = $sn->fetchColumn();
          if ($label): ?><?= htmlspecialchars($label) ?> &bull; <?php endif;
        endif;
        ?><?= htmlspecialchars($settings['school_name'] ?? '') ?>
      </p>
    </div>
  </div>
  <?php if (!empty($stats['active_term'])): ?>
  <div class="px-3 py-2 bg-white rounded-3 shadow-sm border">
    <div class="small text-muted fw-bold text-uppercase" style="font-size:.65rem;">Active Term</div>
    <div class="fw-bold" style="color:var(--primary);">
      <?= htmlspecialchars($stats['active_term']['session_name'] ?? '') ?> —
      <?= htmlspecialchars($stats['active_term']['name'] ?? '') ?> Term
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Top KPI row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid var(--primary) !important;">
      <div class="stat-icon green"><i class="ri-group-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= $stats['total_students'] ?>"><?= number_format($stats['total_students']) ?></div>
        <div class="stat-label">Total Students</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid var(--maroon) !important;">
      <div class="stat-icon maroon"><i class="ri-user-star-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= $stats['total_teachers'] ?>"><?= number_format($stats['total_teachers']) ?></div>
        <div class="stat-label">Teaching Staff</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid #16a34a !important;">
      <div class="stat-icon green"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $currency ?> <?= number_format($stats['all_time_revenue']) ?></div>
        <div class="stat-label">All-Time Revenue</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <?php
      $collected = $stats['term_revenue'];
      $target    = $stats['term_target'];
      $pct       = $target > 0 ? min(100, round($collected / $target * 100)) : 0;
      $pctColor  = $pct >= 80 ? '#16a34a' : ($pct >= 50 ? '#d97706' : ($settings['color_red'] ?? '#dc2626'));
    ?>
    <div class="stat-card border-0" style="border-left:4px solid <?= $pctColor ?> !important;">
      <div class="stat-icon" style="background:<?= $pctColor ?>22;"><i class="ri-pie-chart-2-line" style="color:<?= $pctColor ?>"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;color:<?= $pctColor ?>;"><?= $pct ?>%</div>
        <div class="stat-label">Term Collection Rate</div>
      </div>
    </div>
  </div>
</div>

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

<!-- Main content -->
<div class="row g-4">

  <!-- Revenue trend chart -->
  <div class="col-lg-8">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-line-chart-line me-2 text-success"></i>Revenue by Term</span>
        <a href="<?= APP_URL ?>/finance" class="btn btn-sm btn-light border-0 fw-bold text-primary">Finance →</a>
      </div>
      <div class="card-body" style="height:260px;position:relative;">
        <canvas id="revChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Current term collection gauge -->
  <div class="col-lg-4">
    <div class="card border-0 h-100">
      <div class="card-header"><i class="ri-funds-line me-2" style="color:var(--primary)"></i>This Term</div>
      <div class="card-body text-center">
        <div style="position:relative;display:inline-block;width:150px;height:150px;">
          <canvas id="gaugeChart" width="150" height="150"></canvas>
          <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;">
            <div style="font-size:1.6rem;font-weight:800;color:<?= $pctColor ?>;"><?= $pct ?>%</div>
            <div class="text-muted fw-bold" style="font-size:.7rem;">COLLECTED</div>
          </div>
        </div>
        <div class="mt-3 d-flex justify-content-around text-center small">
          <div>
            <div class="fw-bold text-success"><?= $currency ?> <?= number_format($collected) ?></div>
            <div class="text-muted">Collected</div>
          </div>
          <div>
            <div class="fw-bold text-danger"><?= $currency ?> <?= number_format(max(0, $target - $collected)) ?></div>
            <div class="text-muted">Outstanding</div>
          </div>
        </div>
        <a href="<?= APP_URL ?>/finance/debtors" class="btn btn-outline-danger btn-sm w-100 mt-3">
          <i class="ri-user-follow-line me-1"></i>View Debtors
        </a>
      </div>
    </div>
  </div>

  <!-- Section breakdown -->
  <div class="col-lg-4">
    <div class="card border-0 h-100">
      <div class="card-header"><i class="ri-building-line me-2" style="color:var(--primary)"></i>Sections Overview</div>
      <div class="card-body p-0">
        <?php foreach ($stats['section_breakdown'] as $sec): ?>
        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-bold"><?= htmlspecialchars($sec['name']) ?></div>
            <div class="small text-muted"><?= (int)$sec['teachers'] ?> teachers &bull; <?= (int)$sec['students'] ?> students</div>
          </div>
          <span class="badge" style="background:var(--primary-light);color:var(--primary);font-size:.75rem;">
            <?= (int)$sec['students'] ?>
          </span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($stats['section_breakdown'])): ?>
        <div class="text-center py-4 text-muted small">No sections found.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Pending actions -->
  <div class="col-lg-4">
    <div class="card border-0 h-100">
      <div class="card-header"><i class="ri-alert-line me-2 text-warning"></i>Needs Attention</div>
      <div class="card-body d-flex flex-column gap-3">
        <a href="<?= APP_URL ?>/results" class="amr-attention-item <?= $stats['pending_approvals'] > 0 ? 'amr-attention-warn' : 'amr-attention-neutral' ?> d-flex align-items-center justify-content-between text-decoration-none p-3 rounded-3">
          <div>
            <div class="fw-bold <?= $stats['pending_approvals'] > 0 ? 'text-warning' : 'text-muted' ?>">Result Approvals</div>
            <div class="small text-muted">Classes awaiting approval</div>
          </div>
          <span class="badge fs-6" style="background:<?= $stats['pending_approvals'] > 0 ? '#f59e0b' : '#94a3b8' ?>;">
            <?= $stats['pending_approvals'] ?>
          </span>
        </a>
        <a href="<?= APP_URL ?>/registrations" class="amr-attention-item <?= $stats['pending_admissions'] > 0 ? 'amr-attention-info' : 'amr-attention-neutral' ?> d-flex align-items-center justify-content-between text-decoration-none p-3 rounded-3">
          <div>
            <div class="fw-bold <?= $stats['pending_admissions'] > 0 ? 'text-primary' : 'text-muted' ?>">New Admissions</div>
            <div class="small text-muted">Online registrations pending</div>
          </div>
          <span class="badge fs-6" style="background:<?= $stats['pending_admissions'] > 0 ? 'var(--primary)' : '#94a3b8' ?>;">
            <?= $stats['pending_admissions'] ?>
          </span>
        </a>
        <?php if ($stats['best_student']): ?>
        <div class="p-3 rounded-3 amr-top-performer">
          <div class="small text-muted fw-bold text-uppercase mb-1" style="font-size:.65rem;letter-spacing:.08em;">Top Performer</div>
          <div class="fw-bold" style="color:var(--primary);"><i class="ri-trophy-line me-1 text-warning"></i><?= htmlspecialchars($stats['best_student']) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick owner links -->
  <div class="col-lg-4">
    <div class="card border-0 h-100">
      <div class="card-header"><i class="ri-dashboard-line me-2" style="color:var(--primary)"></i>Owner Controls</div>
      <div class="card-body d-flex flex-column gap-2 p-3">
        <a href="<?= APP_URL ?>/users" class="btn btn-outline-primary w-100 text-start"><i class="ri-shield-user-line me-2"></i>Manage Users & Roles</a>
        <a href="<?= APP_URL ?>/settings?tab=school" class="btn btn-outline-secondary w-100 text-start"><i class="ri-settings-3-line me-2"></i>School Settings</a>
        <a href="<?= APP_URL ?>/settings?tab=sessions" class="btn btn-outline-secondary w-100 text-start"><i class="ri-calendar-line me-2"></i>Sessions & Terms</a>
        <a href="<?= APP_URL ?>/finance" class="btn btn-outline-success w-100 text-start"><i class="ri-money-dollar-circle-line me-2"></i>Full Finance Board</a>
        <a href="<?= APP_URL ?>/reports" class="btn btn-outline-secondary w-100 text-start"><i class="ri-file-chart-line me-2"></i>School Reports</a>
        <a href="<?= APP_URL ?>/emails" class="btn btn-outline-secondary w-100 text-start"><i class="ri-mail-send-line me-2"></i>Email Center</a>
        <a href="<?= APP_URL ?>/settings?tab=database" class="btn btn-outline-danger w-100 text-start"><i class="ri-database-2-line me-2"></i>Database Backup</a>
      </div>
    </div>
  </div>

  <!-- Audit trail -->
  <div class="col-12">
    <div class="card border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-history-line me-2" style="color:var(--primary)"></i>Recent Activity Log</span>
        <small class="text-muted">Last 10 system actions</small>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle" style="font-size:.84rem;">
            <thead>
              <tr class="small text-muted">
                <th class="ps-4">Action</th>
                <th>Module</th>
                <th>By</th>
                <th class="pe-4 text-end">Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($stats['audit_trail'])): ?>
              <tr><td colspan="4" class="text-center py-4 text-muted">No activity recorded yet.</td></tr>
              <?php else: foreach ($stats['audit_trail'] as $log): ?>
              <tr>
                <td class="ps-4 fw-semibold"><?= htmlspecialchars($log['action']) ?></td>
                <td><span class="badge bg-light text-dark"><?= htmlspecialchars(ucfirst($log['module'] ?? '—')) ?></span></td>
                <td class="text-muted"><?= htmlspecialchars($log['actor'] ?? 'System') ?></td>
                <td class="pe-4 text-end text-muted" style="white-space:nowrap;">
                  <?= date('d M, H:i', strtotime($log['created_at'])) ?>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
(function() {
  const isDark   = document.body.classList.contains('dark-theme');
  const textClr  = isDark ? '#94a3b8' : '#64748b';
  const gridClr  = isDark ? 'rgba(255,255,255,0.06)' : '#f1f5f9';
  const emptyClr = isDark ? 'rgba(255,255,255,0.08)' : '#f1f5f9';

  Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
  Chart.defaults.color       = textClr;

  // Revenue by term bar chart
  const revData = <?= json_encode($stats['rev_by_term']) ?>;
  new Chart(document.getElementById('revChart'), {
    type: 'bar',
    data: {
      labels: revData.map(r => r.session_name + ' — ' + r.term_name),
      datasets: [{
        label: 'Revenue (<?= $currency ?>)',
        data: revData.map(r => parseFloat(r.collected)),
        backgroundColor: <?= json_encode($settings['color_primary'] ?? '#546B41') ?>,
        borderRadius: 10,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { border: { display: false }, grid: { color: gridClr }, beginAtZero: true,
             ticks: { color: textClr, callback: v => '<?= $currency ?> ' + v.toLocaleString() } },
        x: { border: { display: false }, grid: { display: false }, ticks: { color: textClr } }
      }
    }
  });

  // Gauge / doughnut
  new Chart(document.getElementById('gaugeChart'), {
    type: 'doughnut',
    data: {
      datasets: [{
        data: [<?= $pct ?>, <?= 100 - $pct ?>],
        backgroundColor: ['<?= $pctColor ?>', emptyClr],
        borderWidth: 0,
      }]
    },
    options: {
      cutout: '78%',
      rotation: -90,
      circumference: 180,
      plugins: { tooltip: { enabled: false }, legend: { display: false } },
    }
  });
})();
</script>
