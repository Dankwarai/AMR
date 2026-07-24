<?php
$currency = $settings['currency'] ?? '₦';
$fmt = fn(float $n) => $currency . number_format($n, 2);
$netAllTime = $allTime['income'] - $allTime['expense'];
$netTerm    = $termTotals['income'] - $termTotals['expense'];
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-line-chart-line me-2" style="color:var(--primary)"></i>Finance Dashboard</h4>
    <p>Income, expenses and net position — powered by the general ledger</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/finance/reports/profit-loss" class="btn btn-outline-secondary">
      <i class="ri-file-chart-line me-1"></i> P&amp;L
    </a>
    <a href="<?= APP_URL ?>/finance/reports/balance-sheet" class="btn btn-outline-secondary">
      <i class="ri-scales-3-line me-1"></i> Balance Sheet
    </a>
    <a href="<?= APP_URL ?>/finance/reports/cash-flow" class="btn btn-outline-secondary">
      <i class="ri-water-flash-line me-1"></i> Cash Flow
    </a>
    <a href="<?= APP_URL ?>/finance/expenses" class="btn btn-outline-secondary">
      <i class="ri-shopping-bag-3-line me-1"></i> Expenses
    </a>
  </div>
</div>

<?php if (!empty($termRow)): ?>
<p class="text-muted small mb-3">Term figures for <strong><?= htmlspecialchars($termRow['session_name']) ?> &bull; <?= htmlspecialchars($termRow['name']) ?></strong></p>
<?php endif; ?>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon green"><i class="ri-arrow-up-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;"><?= $fmt($termTotals['income']) ?></div>
        <div class="stat-label">Income (This Term)</div>
        <div class="text-muted" style="font-size:.68rem;">All-time: <?= $fmt($allTime['income']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:rgba(220,38,38,.12);color:var(--red);"><i class="ri-arrow-down-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;"><?= $fmt($termTotals['expense']) ?></div>
        <div class="stat-label">Expenses (This Term)</div>
        <div class="text-muted" style="font-size:.68rem;">All-time: <?= $fmt($allTime['expense']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0 <?= $netTerm < 0 ? 'border-danger border-start border-3' : '' ?>">
      <div class="stat-icon maroon"><i class="ri-scales-3-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;color:<?= $netTerm < 0 ? 'var(--red)' : 'inherit' ?>;"><?= $fmt($netTerm) ?></div>
        <div class="stat-label">Net Income (This Term)</div>
        <div class="text-muted" style="font-size:.68rem;">All-time: <?= $fmt($netAllTime) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:var(--primary-light);color:var(--primary);"><i class="ri-bank-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.05rem;"><?= $fmt($allTime['cash']) ?></div>
        <div class="stat-label">Cash &amp; Bank Balance</div>
        <div class="text-muted" style="font-size:.68rem;">All-time position</div>
      </div>
    </div>
  </div>
</div>

<!-- Main Grid -->
<div class="row g-4">

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-bar-chart-2-line me-2" style="color:var(--primary);"></i>Income vs Expense (<?= date('Y') ?>)</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($monthlyTrend)): ?>
          <p class="text-muted small text-center py-4">No ledger activity yet this year.</p>
        <?php else: ?>
          <canvas id="trendChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-pie-chart-line me-2" style="color:var(--maroon);"></i>Expense Breakdown</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($expenseByCategory)): ?>
          <p class="text-muted small text-center py-4">No expenses recorded this year.</p>
        <?php else: ?>
          <canvas id="expenseChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-pie-chart-2-line me-2" style="color:var(--primary);"></i>Income Breakdown</h6>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($incomeByCategory)): ?>
          <p class="text-muted small text-center py-4">No income recorded this year.</p>
        <?php else: ?>
          <canvas id="incomeChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold mb-0"><i class="ri-history-line me-2" style="color:var(--primary);"></i>Recent Ledger Entries</h6>
      </div>
      <div class="card-body px-4 py-2">
        <?php if (empty($recentEntries)): ?>
          <p class="text-muted small text-center py-3">No ledger entries yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="small text-muted text-uppercase" style="font-size:.67rem;">
                <tr><th>Date</th><th>Description</th><th>Source</th><th class="text-end">Amount</th></tr>
              </thead>
              <tbody class="small">
                <?php foreach ($recentEntries as $r): ?>
                <tr>
                  <td class="text-muted"><?= date('d M', strtotime($r['entry_date'])) ?></td>
                  <td><?= htmlspecialchars($r['description']) ?></td>
                  <td><span class="badge bg-light text-dark"><?= ucfirst($r['source_type']) ?></span></td>
                  <td class="text-end fw-semibold"><?= $fmt((float)$r['amount']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const isDark  = document.body.classList.contains('dark-theme');
  const textClr = isDark ? '#94a3b8' : '#64748b';
  const gridClr = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
  const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#546B41';
  const red     = getComputedStyle(document.documentElement).getPropertyValue('--red').trim()     || '#dc2626';
  const maroon  = getComputedStyle(document.documentElement).getPropertyValue('--maroon').trim()  || '#800000';
  const palette = [primary, maroon, '#d97706', '#2563eb', '#059669', '#7c3aed', '#db2777', '#64748b'];

  const trendEl = document.getElementById('trendChart');
  if (trendEl) {
    new Chart(trendEl, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($monthlyTrend, 'month')) ?>,
        datasets: [
          { label: 'Income',   data: <?= json_encode(array_map(fn($r) => round((float)$r['income']), $monthlyTrend)) ?>,  backgroundColor: primary + 'cc', borderRadius: 6, borderSkipped: false },
          { label: 'Expenses', data: <?= json_encode(array_map(fn($r) => round((float)$r['expense']), $monthlyTrend)) ?>, backgroundColor: red + 'cc',     borderRadius: 6, borderSkipped: false }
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
  }

  const expEl = document.getElementById('expenseChart');
  if (expEl) {
    new Chart(expEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($expenseByCategory, 'category')) ?>,
        datasets: [{ data: <?= json_encode(array_map(fn($r) => round((float)$r['total']), $expenseByCategory)) ?>, backgroundColor: palette, borderWidth: 0 }]
      },
      options: { plugins: { legend: { position: 'bottom', labels: { color: textClr, boxWidth: 10, font: { size: 10 } } } } }
    });
  }

  const incEl = document.getElementById('incomeChart');
  if (incEl) {
    new Chart(incEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($incomeByCategory, 'category')) ?>,
        datasets: [{ data: <?= json_encode(array_map(fn($r) => round((float)$r['total']), $incomeByCategory)) ?>, backgroundColor: palette, borderWidth: 0 }]
      },
      options: { plugins: { legend: { position: 'bottom', labels: { color: textClr, boxWidth: 10, font: { size: 10 } } } } }
    });
  }
});
</script>
