<?php
$cp = $settings['color_primary'] ?? '#546B41';
$cm = $settings['color_maroon'] ?? '#800000';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($type) ?> Certificates — <?= htmlspecialchars($session['name'] ?? '') ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: 'Georgia', serif; background:#fff; }

  .cert-page {
    width: 210mm;
    min-height: 148mm;
    margin: 0 auto;
    padding: 14mm 16mm;
    page-break-after: always;
    border: 12px double <?= $cp ?>;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
  }
  .cert-page:last-child { page-break-after: avoid; }

  .cert-corner {
    position: absolute;
    width: 40px; height: 40px;
    border-color: <?= $cm ?>;
    border-style: solid;
    opacity: .5;
  }
  .cert-corner.tl { top:8px; left:8px;  border-width:3px 0 0 3px; }
  .cert-corner.tr { top:8px; right:8px; border-width:3px 3px 0 0; }
  .cert-corner.bl { bottom:8px; left:8px;  border-width:0 0 3px 3px; }
  .cert-corner.br { bottom:8px; right:8px; border-width:0 3px 3px 0; }

  .school-name { font-size:22px; font-weight:bold; color:<?= $cp ?>; letter-spacing:1px; margin-bottom:4px; }
  .cert-title  { font-size:32px; font-weight:bold; color:<?= $cm ?>; margin:10px 0 6px; letter-spacing:2px; text-transform:uppercase; }
  .cert-sub    { font-size:13px; color:#555; margin-bottom:14px; }
  .cert-body   { font-size:14px; color:#333; line-height:1.8; margin-bottom:14px; }
  .student-name { font-size:26px; font-weight:bold; color:#1a1a1a; border-bottom:2px solid <?= $cp ?>; display:inline-block; padding:0 20px 4px; margin:8px 0; }
  .cert-class  { font-size:13px; color:#666; margin-bottom:10px; }
  .cert-footer { display:flex; justify-content:space-between; width:100%; margin-top:20px; font-size:12px; }
  .sig-line    { border-top:1px solid #333; width:140px; padding-top:4px; text-align:center; color:#555; }
  .cert-seal   { width:60px; height:60px; border-radius:50%; background:<?= $cp ?>1a; border:2px solid <?= $cp ?>; display:flex; align-items:center; justify-content:center; font-size:10px; color:<?= $cp ?>; font-weight:bold; }
  .session-badge { font-size:11px; background:#f0f4ec; color:<?= $cp ?>; padding:3px 10px; border-radius:20px; margin-bottom:8px; display:inline-block; }

  @media print {
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display:none; }
  }
</style>
</head>
<body>

<div class="no-print" style="background:#1a1a1a;color:#fff;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;">
  <span style="font-size:.9rem;">📄 <?= count($students) ?> certificate(s) — <?= htmlspecialchars($type) ?> | <?= htmlspecialchars($session['name'] ?? '') ?></span>
  <button onclick="window.print()" style="background:<?= $cp ?>;color:#fff;border:none;padding:8px 20px;border-radius:6px;cursor:pointer;font-size:.85rem;">🖨 Print / Save PDF</button>
</div>

<?php foreach ($students as $s): ?>
<div class="cert-page">
  <div class="cert-corner tl"></div>
  <div class="cert-corner tr"></div>
  <div class="cert-corner bl"></div>
  <div class="cert-corner br"></div>

  <?php if (!empty($settings['school_logo'])): ?>
    <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" style="height:55px;margin-bottom:6px;">
  <?php endif; ?>

  <div class="school-name"><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></div>
  <?php if (!empty($settings['school_motto'])): ?>
    <div style="font-size:11px;color:#888;font-style:italic;margin-bottom:6px;">"<?= htmlspecialchars($settings['school_motto']) ?>"</div>
  <?php endif; ?>

  <div class="cert-title"><?= htmlspecialchars($type) ?></div>
  <div class="cert-sub">This is to certify that</div>

  <div class="student-name"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
  <div class="cert-class">of <strong><?= htmlspecialchars($s['class_name'] . ' ' . $s['arm']) ?></strong> — <?= htmlspecialchars($s['section_name']) ?> Section</div>

  <div class="cert-body">
    has successfully completed the academic requirements<br>
    and is hereby awarded this certificate of <strong><?= htmlspecialchars($type) ?></strong>.
  </div>

  <div class="session-badge">Academic Session: <?= htmlspecialchars($session['name'] ?? '') ?></div>

  <div class="cert-footer">
    <div class="sig-line">Principal / Head Teacher</div>
    <div class="cert-seal">SEAL</div>
    <div class="sig-line">Date: <?= date('d / m / Y') ?></div>
  </div>
</div>
<?php endforeach; ?>

<?php if (empty($students)): ?>
<div style="text-align:center;padding:60px;color:#888;">No active students found for the selected criteria.</div>
<?php endif; ?>

</body>
</html>
