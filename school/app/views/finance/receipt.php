<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt — <?= htmlspecialchars($payment['receipt_no']) ?></title>
<style>
  body { font-family: 'Segoe UI', sans-serif; padding: 30px; max-width: 500px; margin: 0 auto; }
  .header { text-align: center; border-bottom: 3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; padding-bottom: 16px; margin-bottom: 20px; }
  .header h2 { color: <?= $settings['color_primary'] ?? '#546B41' ?>; margin: 0; }
  .receipt-no { text-align: center; font-size: 1.1rem; font-weight: 700; color: <?= $settings['color_maroon'] ?? '#800000' ?>; margin-bottom: 20px; }
  .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0; font-size: .9rem; }
  .row strong { color: #333; }
  .amount { font-size: 1.4rem; font-weight: 700; color: <?= $settings['color_primary'] ?? '#546B41' ?>; text-align: center; margin: 20px 0; }
  .footer { text-align: center; margin-top: 30px; font-size: .8rem; color: #888; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>
<div class="header">
  <h2><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h2>
  <p style="margin:4px 0;font-size:.85rem;color:#555;">OFFICIAL PAYMENT RECEIPT</p>
</div>

<div class="receipt-no">Receipt No: <?= htmlspecialchars($payment['receipt_no']) ?></div>

<div class="row"><span>Student Name</span><strong><?= htmlspecialchars($payment['first_name'].' '.$payment['last_name']) ?></strong></div>
<div class="row"><span>Student ID</span><strong><?= htmlspecialchars($payment['student_id']) ?></strong></div>
<div class="row"><span>Class</span><strong><?= htmlspecialchars($payment['class_name']) ?></strong></div>
<div class="row"><span>Fee Category</span><strong><?= htmlspecialchars($payment['category']) ?></strong></div>
<div class="row"><span>Payment Date</span><strong><?= date('d M Y', strtotime($payment['payment_date'])) ?></strong></div>

<div class="amount"><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($payment['amount_paid'], 2) ?></div>

<div class="footer">
  <p>Thank you for your payment.</p>
  <p><?= htmlspecialchars($settings['school_name'] ?? '') ?> &bull; <?= date('d M Y H:i') ?></p>
</div>

<?php if (empty($isPdf)): ?>
<div class="no-print" style="text-align:center;margin-top:20px;">
  <button onclick="window.print()" style="background:<?= $settings['color_primary'] ?? '#546B41' ?>;color:#fff;border:none;padding:10px 24px;border-radius:8px;cursor:pointer;">
    🖨 Print Receipt
  </button>
  <a href="<?= APP_URL ?>/finance/receipt/<?= $payment['id'] ?>/pdf" target="_blank" style="display:inline-block;background:#fff;color:<?= $settings['color_primary'] ?? '#546B41' ?>;border:1px solid <?= $settings['color_primary'] ?? '#546B41' ?>;padding:10px 24px;border-radius:8px;cursor:pointer;text-decoration:none;margin-left:8px;">
    ⬇ Download PDF
  </a>
</div>
<?php endif; ?>
</body>
</html>
