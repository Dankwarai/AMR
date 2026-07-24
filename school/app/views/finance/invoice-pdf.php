<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice — <?= htmlspecialchars($student['sid']) ?> — <?= htmlspecialchars($term['name']) ?></title>
<style>
  body { font-family: 'Segoe UI', sans-serif; padding: 30px; max-width: 700px; margin: 0 auto; color: #222; }
  .header { text-align: center; border-bottom: 3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; padding-bottom: 16px; margin-bottom: 20px; }
  .header h2 { color: <?= $settings['color_primary'] ?? '#546B41' ?>; margin: 0; }
  .meta { display: flex; justify-content: space-between; font-size: .85rem; margin-bottom: 20px; }
  .meta div { line-height: 1.6; }
  table.lines { width: 100%; border-collapse: collapse; font-size: .9rem; margin-bottom: 20px; }
  table.lines th { background: #f3f4f6; text-align: left; padding: 8px 10px; }
  table.lines td { padding: 8px 10px; border-bottom: 1px solid #eee; }
  .balance-row td { font-weight: 700; color: <?= $settings['color_maroon'] ?? '#800000' ?>; border-top: 2px solid #333; }
  .due { text-align: center; margin: 16px 0; font-size: .95rem; }
  .footer { text-align: center; margin-top: 30px; font-size: .8rem; color: #888; }
  .no-print { text-align: center; margin-top: 20px; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>
<div class="header">
  <h2><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h2>
  <p style="margin:4px 0;font-size:.85rem;color:#555;">FEE INVOICE</p>
</div>

<div class="meta">
  <div>
    <strong><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></strong><br>
    <?= htmlspecialchars($student['sid']) ?><br>
    <?= htmlspecialchars($student['class_name'] . ' ' . $student['arm']) ?>
  </div>
  <div style="text-align:right;">
    <?= htmlspecialchars($term['session_name'] . ' — ' . $term['name']) ?><br>
    Issued: <?= date('d M Y') ?>
    <?php if (!empty($dueDate)): ?><br>Due: <strong><?= date('d M Y', strtotime($dueDate)) ?></strong><?php endif; ?>
  </div>
</div>

<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
$totalOwed = $totalPaid = 0;
?>
<table class="lines">
  <thead><tr><th>Category</th><th>Amount</th><th>Paid</th><th>Balance</th></tr></thead>
  <tbody>
    <?php if (empty($lines)): ?>
    <tr><td colspan="4">No fees defined for this term.</td></tr>
    <?php else: foreach ($lines as $l):
      $balance = (float)$l['owed'] - (float)$l['paid'];
      $totalOwed += (float)$l['owed'];
      $totalPaid += (float)$l['paid'];
    ?>
    <tr>
      <td><?= htmlspecialchars($l['category']) ?></td>
      <td><?= $fmt($l['owed']) ?></td>
      <td><?= $fmt($l['paid']) ?></td>
      <td><?= $fmt($balance) ?></td>
    </tr>
    <?php endforeach; endif; ?>
  </tbody>
  <tfoot>
    <tr class="balance-row">
      <td colspan="3">Balance Due</td>
      <td><?= $fmt($totalOwed - $totalPaid) ?></td>
    </tr>
  </tfoot>
</table>

<div class="footer">
  <p>Please make payment at the school finance office at your earliest convenience.</p>
  <p><?= htmlspecialchars($settings['school_name'] ?? '') ?> &bull; <?= date('d M Y H:i') ?></p>
</div>

<?php if (empty($isPdf)): ?>
<div class="no-print">
  <button onclick="window.print()" style="background:<?= $settings['color_primary'] ?? '#546B41' ?>;color:#fff;border:none;padding:10px 24px;border-radius:8px;cursor:pointer;">
    🖨 Print Invoice
  </button>
</div>
<?php endif; ?>
</body>
</html>
