<?php
$currency = $settings['currency'] ?? '₦';
$fmt = fn(float $n) => $currency . number_format($n, 2);
$totalIn  = array_sum(array_column($monthly, 'inflow'));
$totalOut = array_sum(array_column($monthly, 'outflow'));
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-water-flash-line me-2" style="color:var(--primary)"></i>Cash Flow</h4>
    <p>Cash movement through Cash in Hand and Bank accounts</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/finance/reports/profit-loss" class="btn btn-outline-secondary"><i class="ri-file-chart-line me-1"></i> P&amp;L</a>
    <a href="<?= APP_URL ?>/finance/reports/balance-sheet" class="btn btn-outline-secondary"><i class="ri-scales-3-line me-1"></i> Balance Sheet</a>
    <a href="<?= APP_URL ?>/finance/reports/cash-flow/export?year=<?= $year ?>" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export CSV
    </a>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-3">
        <label class="form-label">Year</label>
        <input type="number" name="year" class="form-control" value="<?= $year ?>" min="2020" max="2100">
      </div>
      <div class="col-sm-3">
        <button type="submit" class="btn-primary-custom">Run Report</button>
      </div>
    </form>
  </div>
</div>

<!-- Summary -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-arrow-down-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;"><?= $fmt($totalIn) ?></div>
        <div class="stat-label">Cash In (<?= $year ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(220,38,38,.12);color:var(--red);"><i class="ri-arrow-up-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;"><?= $fmt($totalOut) ?></div>
        <div class="stat-label">Cash Out (<?= $year ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-scales-3-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;color:<?= ($totalIn - $totalOut) >= 0 ? 'inherit' : 'var(--red)' ?>;"><?= $fmt($totalIn - $totalOut) ?></div>
        <div class="stat-label">Net Cash Flow</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-bar-chart-2-line me-2" style="color:var(--primary);"></i>Monthly Cash Movement</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($monthly)): ?>
          <p class="text-muted small text-center py-4">No cash movement recorded in <?= $year ?>.</p>
        <?php else: ?>
          <canvas id="cashChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-pie-chart-line me-2" style="color:var(--maroon);"></i>By Source</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($bySource)): ?>
          <p class="text-muted small text-center py-4">No data.</p>
        <?php else: ?>
          <table class="table table-sm mb-0">
            <thead class="small text-muted text-uppercase" style="font-size:.67rem;">
              <tr><th>Source</th><th class="text-end">Cash In</th><th class="text-end">Cash Out</th></tr>
            </thead>
            <tbody class="small">
              <?php foreach ($bySource as $s): ?>
              <tr>
                <td><?= ucfirst($s['source_type']) ?></td>
                <td class="text-end text-success"><?= $fmt((float)$s['inflow']) ?></td>
                <td class="text-end text-danger"><?= $fmt((float)$s['outflow']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($monthly)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const isDark  = document.body.classList.contains('dark-theme');
  const textClr = isDark ? '#94a3b8' : '#64748b';
  const gridClr = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
  const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#546B41';
  const red     = getComputedStyle(document.documentElement).getPropertyValue('--red').trim()     || '#dc2626';

  new Chart(document.getElementById('cashChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($monthly, 'month')) ?>,
      datasets: [
        { label: 'Cash In',  data: <?= json_encode(array_map(fn($r) => round((float)$r['inflow']), $monthly)) ?>,  backgroundColor: primary + 'cc', borderRadius: 6, borderSkipped: false },
        { label: 'Cash Out', data: <?= json_encode(array_map(fn($r) => round((float)$r['outflow']), $monthly)) ?>, backgroundColor: red + 'cc',     borderRadius: 6, borderSkipped: false }
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom', labels: { color: textClr } } },
      scales: {
        y: { beginAtZero: true, grid: { color: gridClr }, ticks: { color: textClr, callback: v => '<?= $currency ?>' + Number(v).toLocaleString() } },
        x: { grid: { display: false }, ticks: { color: textClr } }
      }
    }
  });
});
</script>
<?php endif; ?>
