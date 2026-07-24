<?php
$currency = $settings['currency'] ?? '₦';
$fmt = fn(float $n) => $currency . number_format($n, 2);
?>

<!-- Page Header -->
<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="d-flex align-items-center gap-3">
    <div class="user-avatar" style="width:60px;height:60px;font-size:1.5rem;border-radius:18px;">
      <?= strtoupper(substr($user['name'] ?? $user['first_name'] ?? 'A', 0, 1)) ?>
    </div>
    <div>
      <h4 class="mb-0">Welcome, <?= htmlspecialchars(explode(' ', $user['name'] ?? ($user['first_name'] ?? 'Accountant'))[0]) ?> <i class="ri-hand-wave-line"></i></h4>
      <p class="mb-0 text-muted small">
        Accountant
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
  <?php if (!empty($termRow)): ?>
  <div class="d-flex align-items-center gap-2 px-3 py-2 bg-white rounded-3 shadow-sm border border-light">
    <div class="text-center border-end pe-3 me-2">
      <div class="small text-muted text-uppercase fw-bold" style="font-size:.65rem;">Session</div>
      <div class="fw-bold" style="color:var(--primary);"><?= htmlspecialchars($termRow['session_name'] ?? '') ?></div>
    </div>
    <div class="text-center">
      <div class="small text-muted text-uppercase fw-bold" style="font-size:.65rem;">Term</div>
      <div class="fw-bold text-success"><?= htmlspecialchars($termRow['name'] ?? '') ?></div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Net Income bridge — connects the daily ops view to the full Finance Dashboard -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3 py-3">
    <div class="d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:<?= $stats['net_income'] >= 0 ? 'var(--primary-light)' : 'rgba(220,38,38,.12)' ?>;color:<?= $stats['net_income'] >= 0 ? 'var(--primary)' : 'var(--red)' ?>;">
        <i class="ri-scales-3-line"></i>
      </div>
      <div>
        <div class="text-muted small text-uppercase fw-bold" style="font-size:.68rem;">Net Income (All-Time)</div>
        <div class="fw-bold" style="font-size:1.15rem;color:<?= $stats['net_income'] >= 0 ? 'inherit' : 'var(--red)' ?>;"><?= $fmt($stats['net_income']) ?></div>
      </div>
    </div>
    <a href="<?= APP_URL ?>/finance/dashboard" class="btn btn-outline-primary btn-sm">
      View Full Finance Dashboard <i class="ri-arrow-right-line ms-1"></i>
    </a>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-4 mb-4 fade-in-section">

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:var(--primary-light);color:var(--primary);">
        <i class="ri-money-dollar-circle-line"></i>
      </div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($stats['term_collected']) ?></div>
        <div class="stat-label">Term Collected</div>
        <?php if ($stats['term_target'] > 0): ?>
        <div class="progress mt-2" style="height:4px;border-radius:2px;">
          <div class="progress-bar bg-success" style="width:<?= min(100,$stats['collection_rate']) ?>%"></div>
        </div>
        <div class="text-muted" style="font-size:.68rem;"><?= $stats['collection_rate'] ?>% of target</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:rgba(251,191,36,.15);color:#d97706;">
        <i class="ri-funds-line"></i>
      </div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($stats['term_target']) ?></div>
        <div class="stat-label">Term Target</div>
        <div class="text-muted" style="font-size:.68rem;"><?= $stats['cleared'] ?> cleared / <?= $stats['debtors'] ?> debtors</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0 <?= $stats['debtors'] > 0 ? 'border-danger border-start border-3' : '' ?>">
      <div class="stat-icon" style="background:rgba(220,38,38,.12);color:var(--red);">
        <i class="ri-user-unfollow-line"></i>
      </div>
      <div>
        <div class="stat-value"><?= $stats['debtors'] ?></div>
        <div class="stat-label">Debtors This Term</div>
        <div class="text-muted" style="font-size:.68rem;">Outstanding: <?= $fmt($stats['total_debt']) ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:var(--maroon-light);color:var(--maroon);">
        <i class="ri-bill-line"></i>
      </div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($stats['all_time']) ?></div>
        <div class="stat-label">All-Time Collected</div>
        <div class="text-muted" style="font-size:.68rem;"><?= number_format($stats['invoices']) ?> transactions</div>
      </div>
    </div>
  </div>

</div>

<!-- Main Grid -->
<div class="row g-4">

  <!-- Monthly Collection Chart -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-bar-chart-2-line me-2" style="color:var(--primary);"></i>Monthly Collection (<?= date('Y') ?>)</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($monthlyData)): ?>
          <p class="text-muted small text-center py-4">No payment data for this year.</p>
        <?php else: ?>
          <canvas id="monthlyChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Collection Rate Gauge -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-pie-chart-line me-2" style="color:var(--maroon);"></i>Term Fee Collection Rate</h6>
      </div>
      <div class="card-body d-flex flex-column align-items-center justify-content-center py-4">
        <div style="position:relative;width:160px;height:160px;" class="mb-3">
          <canvas id="gaugeChart" width="160" height="160"></canvas>
          <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;">
            <div class="fw-bold fs-4" style="color:var(--primary);"><?= $stats['collection_rate'] ?>%</div>
            <div class="text-muted" style="font-size:.7rem;">Collected</div>
          </div>
        </div>
        <div class="d-flex gap-4 text-center">
          <div>
            <div class="fw-bold text-success" style="font-size:.9rem;"><?= $fmt($stats['term_collected']) ?></div>
            <div class="text-muted" style="font-size:.7rem;">Paid</div>
          </div>
          <div>
            <div class="fw-bold text-danger" style="font-size:.9rem;"><?= $fmt(max(0, $stats['term_target'] - $stats['term_collected'])) ?></div>
            <div class="text-muted" style="font-size:.7rem;">Outstanding</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Payments -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="ri-history-line me-2" style="color:var(--primary);"></i>Recent Payments</h6>
        <a href="<?= APP_URL ?>/finance" class="btn btn-sm btn-outline-secondary px-3">View All</a>
      </div>
      <div class="card-body px-4 py-2">
        <?php if (empty($recentPayments)): ?>
          <p class="text-muted small text-center py-3">No payments recorded yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="small text-muted text-uppercase" style="font-size:.67rem;">
                <tr>
                  <th>Receipt</th>
                  <th>Student</th>
                  <th>Category</th>
                  <th class="text-end">Amount</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody class="small">
                <?php foreach ($recentPayments as $p): ?>
                <tr>
                  <td><span class="badge bg-light text-dark"><?= htmlspecialchars($p['receipt_no'] ?? '—') ?></span></td>
                  <td>
                    <div><?= htmlspecialchars($p['student_name']) ?></div>
                    <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($p['class_name']) ?></div>
                  </td>
                  <td><?= htmlspecialchars($p['category'] ?? '—') ?></td>
                  <td class="text-end fw-semibold text-success"><?= $fmt((float)$p['amount_paid']) ?></td>
                  <td class="text-muted"><?= date('d M', strtotime($p['payment_date'])) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Top Debtors -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="ri-alert-line me-2" style="color:var(--red);"></i>Top Debtors</h6>
        <a href="<?= APP_URL ?>/finance" class="btn btn-sm btn-outline-secondary px-3">Debtors List</a>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($topDebtors)): ?>
          <div class="text-center py-4">
            <i class="ri-checkbox-circle-line fs-2 text-success"></i>
            <p class="text-success small mt-2 mb-0">All fees cleared!</p>
          </div>
        <?php else: ?>
          <?php foreach ($topDebtors as $d):
            $pct = $d['expected'] > 0 ? round($d['paid_amt'] / $d['expected'] * 100) : 0;
          ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <div>
                <div class="small fw-semibold"><?= htmlspecialchars($d['student_name']) ?></div>
                <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($d['class_name']) ?></div>
              </div>
              <span class="badge text-danger fw-bold" style="background:rgba(220,38,38,.1);">
                <?= $fmt((float)$d['balance']) ?>
              </span>
            </div>
            <div class="progress" style="height:5px;border-radius:3px;">
              <div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php if (!empty($monthlyData)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const isDark   = document.body.classList.contains('dark-theme');
  const textClr  = isDark ? '#94a3b8' : '#64748b';
  const gridClr  = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
  const emptyClr = isDark ? 'rgba(255,255,255,0.08)' : '#f1f5f9';
  const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#546B41';
  const maroon  = getComputedStyle(document.documentElement).getPropertyValue('--maroon').trim()  || '#800000';

  // Monthly bar chart
  const mc = document.getElementById('monthlyChart');
  if (mc) {
    new Chart(mc, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
        datasets: [{
          label: 'Collected',
          data: <?= json_encode(array_map(fn($r) => round((float)$r['collected']), $monthlyData)) ?>,
          backgroundColor: primary + 'cc',
          borderRadius: 6,
          borderSkipped: false,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: gridClr }, ticks: { color: textClr, callback: v => '<?= $currency ?>' + Number(v).toLocaleString() } },
          x: { grid: { display: false }, ticks: { color: textClr } }
        }
      }
    });
  }

  // Gauge doughnut
  const gc = document.getElementById('gaugeChart');
  if (gc) {
    const pct = <?= (float)$stats['collection_rate'] ?>;
    new Chart(gc, {
      type: 'doughnut',
      data: {
        datasets: [{
          data: [pct, 100 - pct],
          backgroundColor: [primary, emptyClr],
          borderWidth: 0,
          hoverOffset: 0,
        }]
      },
      options: {
        cutout: '75%',
        rotation: -90,
        circumference: 180,
        plugins: { legend: { display: false }, tooltip: { enabled: false } },
      }
    });
  }
});
</script>
<?php endif; ?>
