<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payslip — <?= htmlspecialchars($salary['employee_id']) ?> — <?= htmlspecialchars($salary['month']) ?></title>
<style>
  body { font-family: 'Segoe UI', sans-serif; padding: 26px; max-width: 520px; margin: 0 auto; color: #222; }
  .header { text-align: center; border-bottom: 3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; padding-bottom: 14px; margin-bottom: 18px; }
  .header h2 { color: <?= $settings['color_primary'] ?? '#546B41' ?>; margin: 0; font-size: 1.25rem; }
  .meta { font-size: .82rem; margin-bottom: 16px; }
  .meta .row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #f0f0f0; }
  table.pay { width: 100%; border-collapse: collapse; font-size: .85rem; margin-bottom: 14px; }
  table.pay th { background: #f3f4f6; text-align: left; padding: 7px 10px; }
  table.pay td { padding: 7px 10px; border-bottom: 1px solid #eee; }
  .net { display: flex; justify-content: space-between; padding: 10px 12px; background: color-mix(in srgb, var(--primary) 10%, transparent); border-radius: 8px; font-weight: 700; font-size: 1rem; color: <?= $settings['color_primary'] ?? '#546B41' ?>; }
  .footer { text-align: center; margin-top: 24px; font-size: .75rem; color: #888; }
</style>
</head>
<body>
<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
$totalDeductions = array_sum(array_column($deductions, 'amount'));
$netPay = (float)$salary['amount'] - $totalDeductions;
?>
<div class="header">
  <h2><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h2>
  <p style="margin:4px 0;font-size:.8rem;color:#555;">STAFF PAYSLIP — <?= htmlspecialchars(strtoupper($salary['month'])) ?></p>
</div>

<div class="meta">
  <div class="row"><span>Employee</span><strong><?= htmlspecialchars($salary['first_name'].' '.$salary['last_name']) ?></strong></div>
  <div class="row"><span>Employee ID</span><strong><?= htmlspecialchars($salary['employee_id']) ?></strong></div>
  <?php if (!empty($salary['bank_name'])): ?>
  <div class="row"><span>Bank</span><strong><?= htmlspecialchars($salary['bank_name'].' — '.$salary['account_number']) ?></strong></div>
  <?php endif; ?>
  <div class="row"><span>Status</span><strong><?= ucfirst($salary['status']) ?><?= $salary['payment_date'] ? ' (' . date('d M Y', strtotime($salary['payment_date'])) . ')' : '' ?></strong></div>
</div>

<table class="pay">
  <thead><tr><th>Earnings / Deductions</th><th style="text-align:right;">Amount</th></tr></thead>
  <tbody>
    <tr>
      <td><strong>Gross Salary</strong></td>
      <td style="text-align:right;"><strong><?= $fmt($salary['amount']) ?></strong></td>
    </tr>
    <?php foreach ($deductions as $d): ?>
    <tr>
      <td><?= htmlspecialchars($d['label']) ?> <span style="color:#888;font-size:.75rem;">(<?= ucfirst($d['dtype']) ?>)</span></td>
      <td style="text-align:right;color:#dc2626;">− <?= $fmt($d['amount']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if ($totalDeductions > 0): ?>
    <tr>
      <td><strong>Total Deductions</strong></td>
      <td style="text-align:right;color:#dc2626;"><strong>− <?= $fmt($totalDeductions) ?></strong></td>
    </tr>
    <?php endif; ?>
  </tbody>
</table>

<div class="net">
  <span>Net Pay</span>
  <span><?= $fmt($netPay) ?></span>
</div>

<div class="footer">
  <p>This payslip is system-generated and valid without a signature.</p>
  <p><?= htmlspecialchars($settings['school_name'] ?? '') ?> &bull; <?= date('d M Y H:i') ?></p>
</div>
</body>
</html>
