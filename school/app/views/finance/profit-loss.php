<?php
$currency = $settings['currency'] ?? '₦';
$fmt = fn(float $n) => $currency . number_format($n, 2);
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-file-chart-line me-2" style="color:var(--primary)"></i>Profit &amp; Loss Statement</h4>
    <p>Income minus expenses for the selected period</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/finance/reports/balance-sheet" class="btn btn-outline-secondary"><i class="ri-scales-3-line me-1"></i> Balance Sheet</a>
    <a href="<?= APP_URL ?>/finance/reports/cash-flow" class="btn btn-outline-secondary"><i class="ri-water-flash-line me-1"></i> Cash Flow</a>
    <a href="<?= APP_URL ?>/finance/reports/profit-loss/export?from=<?= htmlspecialchars($from) ?>&to=<?= htmlspecialchars($to) ?>" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export CSV
    </a>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-sm-4">
        <label class="form-label">From</label>
        <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">To</label>
        <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
      </div>
      <div class="col-sm-4">
        <button type="submit" class="btn-primary-custom">Run Report</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <?= htmlspecialchars(date('d M Y', strtotime($from))) ?> — <?= htmlspecialchars(date('d M Y', strtotime($to))) ?>
  </div>
  <div class="card-body">

    <h6 class="fw-bold text-success mb-3"><i class="ri-arrow-up-circle-line me-1"></i>Income</h6>
    <table class="table table-sm mb-4">
      <tbody>
        <?php if (empty($incomeRows)): ?>
        <tr><td class="text-muted">No income recorded for this period.</td></tr>
        <?php else: foreach ($incomeRows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['category']) ?></td>
          <td class="text-end"><?= $fmt((float)$r['total']) ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
      <tfoot>
        <tr class="fw-bold border-top">
          <td>Total Income</td>
          <td class="text-end text-success"><?= $fmt($totalIncome) ?></td>
        </tr>
      </tfoot>
    </table>

    <h6 class="fw-bold text-danger mb-3"><i class="ri-arrow-down-circle-line me-1"></i>Expenses</h6>
    <table class="table table-sm mb-4">
      <tbody>
        <?php if (empty($expenseRows)): ?>
        <tr><td class="text-muted">No expenses recorded for this period.</td></tr>
        <?php else: foreach ($expenseRows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['category']) ?></td>
          <td class="text-end"><?= $fmt((float)$r['total']) ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
      <tfoot>
        <tr class="fw-bold border-top">
          <td>Total Expenses</td>
          <td class="text-end text-danger"><?= $fmt($totalExpense) ?></td>
        </tr>
      </tfoot>
    </table>

    <div class="d-flex justify-content-between align-items-center px-3 py-3" style="background:<?= $netIncome >= 0 ? 'rgba(34,197,94,.1)' : 'rgba(220,38,38,.1)' ?>;border-radius:10px;">
      <span class="fw-bold fs-5">Net Income</span>
      <span class="fw-bold fs-5" style="color:<?= $netIncome >= 0 ? 'var(--primary)' : 'var(--red)' ?>;"><?= $fmt($netIncome) ?></span>
    </div>

  </div>
</div>
