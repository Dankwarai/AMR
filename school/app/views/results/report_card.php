<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Card — <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></title>
<style>
  body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 20px; color: #1a1a1a; }
  .header { text-align: center; border-bottom: 3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; padding-bottom: 16px; margin-bottom: 20px; }
  .header h2 { color: <?= $settings['color_primary'] ?? '#546B41' ?>; margin: 0; }
  .header p  { margin: 4px 0; font-size: .9rem; color: #555; }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px; font-size: .875rem; }
  .info-grid div { padding: 6px 10px; background: #f9f9f9; border-radius: 6px; }
  .info-grid strong { color: <?= $settings['color_primary'] ?? '#546B41' ?>; }
  table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  thead th { background: <?= $settings['color_primary'] ?? '#546B41' ?>; color: #fff; padding: 8px 10px; text-align: left; }
  tbody td { padding: 7px 10px; border-bottom: 1px solid #f0f0f0; }
  tbody tr:nth-child(even) { background: #fafafa; }
  .total-row td { font-weight: 700; background: #f0f4ee; }
  .grade-badge { display: inline-block; padding: 2px 8px; border-radius: 4px;
                 background: <?= $settings['color_primary'] ?? '#546B41' ?>; color: #fff; font-size: .8rem; }
  .footer { margin-top: 30px; display: flex; justify-content: space-between; font-size: .8rem; color: #888; }
  @media print {
    body { padding: 0; margin: 0; }
    button, .no-print { display: none !important; }
    table { page-break-inside: avoid; }
    @page { size: A4; margin: 15mm; }
  }
  /* PDF-quality layout */
  .watermark {
    position: fixed; top: 50%; left: 50%;
    transform: translate(-50%,-50%) rotate(-30deg);
    font-size: 5rem; color: color-mix(in srgb, var(--primary) 6%, transparent);
    font-weight: 900; pointer-events: none; z-index: 0;
    white-space: nowrap;
  }
</style>
</head>
<body>

<div class="watermark"><?= htmlspecialchars($settings['school_name'] ?? '') ?></div>

<div class="header">
  <?php if (!empty($settings['school_logo'])): ?>
    <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" style="height:60px;margin-bottom:8px;">
  <?php endif; ?>
  <h2><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h2>
  <p><?= htmlspecialchars($settings['school_motto'] ?? '') ?></p>
  <p style="font-weight:600;font-size:1rem;color:<?= $settings['color_maroon'] ?? '#800000' ?>;">STUDENT REPORT CARD</p>
</div>

<div class="info-grid">
  <div><strong>Name:</strong> <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></div>
  <div><strong>Student ID:</strong> <?= htmlspecialchars($student['student_id']) ?></div>
  <div><strong>Class:</strong> <?= htmlspecialchars($student['class_name']) ?></div>
  <div><strong>Section:</strong> <?= htmlspecialchars($student['section_name']) ?></div>
  <div><strong>Term:</strong> <?= htmlspecialchars($term['name']) ?></div>
  <div><strong>Session:</strong> <?= htmlspecialchars($term['session_name']) ?></div>
</div>

<table>
  <thead>
    <tr><th>Subject</th><th>CA1</th><th>CA2</th><th>Asgn</th><th>Mid</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th></tr>
  </thead>
  <tbody>
    <?php
    $grandTotal = 0; $count = 0;
    foreach ($results as $r):
      $grandTotal += $r['total']; $count++;
    ?>
    <tr>
      <td><?= htmlspecialchars($r['subject_name']) ?></td>
      <td><?= $r['ca1'] ?></td><td><?= $r['ca2'] ?></td>
      <td><?= $r['assignment'] ?></td><td><?= $r['midterm'] ?></td><td><?= $r['exam'] ?></td>
      <td><strong><?= $r['total'] ?></strong></td>
      <td><span class="grade-badge"><?= htmlspecialchars($r['grade'] ?? '—') ?></span></td>
      <td><?= htmlspecialchars($r['remark'] ?? '—') ?></td>
    </tr>
    <?php endforeach; ?>
    <tr class="total-row">
      <td colspan="6">Average Score</td>
      <td><?= $count ? round($grandTotal / $count) : 0 ?></td>
      <td colspan="2"></td>
    </tr>
    <?php if ($currentGpa): ?>
    <tr class="total-row">
      <td colspan="6">GPA (This Term)</td>
      <td colspan="3"><strong><?= $currentGpa['gpa'] ?> / 5.00</strong></td>
    </tr>
    <?php endif; ?>
    <tr class="total-row">
      <td colspan="6">Cumulative GPA (CGPA)</td>
      <td colspan="3"><strong><?= $cgpa ?> / 5.00</strong></td>
    </tr>
  </tbody>
</table>

<?php if (!empty($affectiveScores)): ?>
<h4 style="margin-top:24px;color:<?= $settings['color_primary'] ?? '#546B41' ?>;">Affective &amp; Psychomotor Development</h4>
<table>
  <thead>
    <tr><th>Trait</th><th>Category</th><th>Score</th></tr>
  </thead>
  <tbody>
    <?php foreach ($affectiveScores as $as): ?>
    <tr>
      <td><?= htmlspecialchars($as['trait_name']) ?></td>
      <td><small><?= ucfirst($as['category']) ?></small></td>
      <td><span class="grade-badge"><?= $as['score'] ?></span></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<div class="footer">
  <div>Class Teacher: ___________________________</div>
  <div>Principal: ___________________________</div>
  <div>Date: <?= date('d M Y') ?></div>
</div>

<div style="text-align:center;margin-top:20px;" class="no-print">
  <button onclick="window.print()" style="background:<?= $settings['color_primary'] ?? '#546B41' ?>;color:#fff;border:none;padding:10px 24px;border-radius:8px;cursor:pointer;font-size:.9rem;margin-right:8px;">
    🖨 Print Report Card
  </button>
  <small style="color:#888;display:block;margin-top:6px;">To save as PDF: Print → Change destination to "Save as PDF"</small>
</div>
</body>
</html>
