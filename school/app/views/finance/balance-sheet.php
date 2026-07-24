<?php
$currency = $settings['currency'] ?? '₦';
$fmt = fn(float $n) => $currency . number_format($n, 2);
$balanced = abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01;
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-scales-3-line me-2" style="color:var(--primary)"></i>Balance Sheet</h4>
    <p>Assets, liabilities and equity as of a given date</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/finance/reports/profit-loss" class="btn btn-outline-secondary"><i class="ri-file-chart-line me-1"></i> P&amp;L</a>
    <a href="<?= APP_URL ?>/finance/reports/cash-flow" class="btn btn-outline-secondary"><i class="ri-water-flash-line me-1"></i> Cash Flow</a>
    <a href="<?= APP_URL ?>/finance/reports/balance-sheet/export?as_of=<?= htmlspecialchars($asOf) ?>" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export CSV
    </a>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-4">
        <label class="form-label">As of</label>
        <input type="date" name="as_of" class="form-control" value="<?= htmlspecialchars($asOf) ?>">
      </div>
      <div class="col-sm-3">
        <button type="submit" class="btn-primary-custom">Run Report</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>As of <?= date('d M Y', strtotime($asOf)) ?></span>
    <span class="badge <?= $balanced ? 'bg-success' : 'bg-danger' ?>">
      <?= $balanced ? 'Balanced ✓' : 'Out of balance!' ?>
    </span>
  </div>
  <div class="card-body">

    <h6 class="fw-bold mb-3" style="color:var(--primary);"><i class="ri-safe-2-line me-1"></i>Assets</h6>
    <table class="table table-sm mb-4">
      <tbody>
        <?php foreach ($assets as $a): ?>
        <tr>
          <td><span class="text-muted small me-2"><?= htmlspecialchars($a['code']) ?></span><?= htmlspecialchars($a['name']) ?></td>
          <td class="text-end"><?= $fmt((float)$a['balance']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="fw-bold border-top"><td>Total Assets</td><td class="text-end"><?= $fmt($totalAssets) ?></td></tr>
      </tfoot>
    </table>

    <h6 class="fw-bold mb-3 text-danger"><i class="ri-hand-coin-line me-1"></i>Liabilities</h6>
    <table class="table table-sm mb-4">
      <tbody>
        <?php if (empty($liabilities)): ?>
        <tr><td class="text-muted">No liabilities recorded.</td><td></td></tr>
        <?php else: foreach ($liabilities as $a): ?>
        <tr>
          <td><span class="text-muted small me-2"><?= htmlspecialchars($a['code']) ?></span><?= htmlspecialchars($a['name']) ?></td>
          <td class="text-end"><?= $fmt((float)$a['balance']) ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
      <tfoot>
        <tr class="fw-bold border-top"><td>Total Liabilities</td><td class="text-end"><?= $fmt($totalLiabilities) ?></td></tr>
      </tfoot>
    </table>

    <h6 class="fw-bold mb-3" style="color:var(--maroon);"><i class="ri-building-line me-1"></i>Equity</h6>
    <table class="table table-sm mb-4">
      <tbody>
        <?php foreach ($equityAccounts as $a): ?>
        <tr>
          <td><span class="text-muted small me-2"><?= htmlspecialchars($a['code']) ?></span><?= htmlspecialchars($a['name']) ?></td>
          <td class="text-end"><?= $fmt((float)$a['balance']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <td>Net Income (to date)</td>
          <td class="text-end" style="color:<?= $netIncome >= 0 ? 'var(--primary)' : 'var(--red)' ?>;"><?= $fmt($netIncome) ?></td>
        </tr>
      </tbody>
      <tfoot>
        <tr class="fw-bold border-top"><td>Total Equity</td><td class="text-end"><?= $fmt($totalEquity) ?></td></tr>
      </tfoot>
    </table>

    <div class="d-flex justify-content-between align-items-center px-3 py-3" style="background:color-mix(in srgb, var(--primary) 8%, transparent);border-radius:10px;">
      <span class="fw-bold">Liabilities + Equity</span>
      <span class="fw-bold"><?= $fmt($totalLiabilities + $totalEquity) ?></span>
    </div>

  </div>
</div>
