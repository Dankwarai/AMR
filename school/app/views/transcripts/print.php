<?php
$cp = $settings['color_primary'] ?? '#546B41';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Transcript — <?= htmlspecialchars($data['student_first'].' '.$data['student_last']) ?></title>
<style>
  @page { margin: 20mm; size: A4; }
  body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; margin:0; padding:20mm; color:#000; }
  .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid <?= $cp ?>; padding-bottom: 10px; }
  .header h1 { margin:0; font-size: 18pt; color: <?= $cp ?>; }
  .header p { margin:2px 0; font-size: 11pt; }
  .info { margin-bottom: 20px; }
  .info table { width:100%; }
  .info td { padding:2px 5px; }
  table.results { width:100%; border-collapse: collapse; margin-bottom: 20px; }
  table.results th, table.results td { border:1px solid #333; padding:4px 6px; text-align:center; font-size:10pt; }
  table.results th { background:<?= $cp ?>; color:#fff; }
  .term-title { font-size:13pt; font-weight:bold; margin:15px 0 5px 0; color:<?= $cp ?>; border-bottom:1px solid <?= $cp ?>; }
  .cgpa { text-align:center; font-size:14pt; font-weight:bold; margin-top:20px; padding-top:15px; border-top:2px solid <?= $cp ?>; }
  .footer { text-align:center; margin-top:30px; font-size:10pt; color:#666; }

  .page-break { page-break-after: always; }
</style>
</head>
<body>
<div class="header">
  <h1><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h1>
  <p><?= htmlspecialchars($settings['school_address'] ?? '') ?></p>
  <p>Academic Transcript</p>
</div>

<div class="info">
  <table>
    <tr><td><strong>Student:</strong> <?= htmlspecialchars($data['student_first'].' '.$data['student_last']) ?></td><td><strong>Reg No:</strong> <?= $data['reg_no'] ?></td></tr>
    <tr><td><strong>Class:</strong> <?= htmlspecialchars($data['class_name'].' '.$data['arm']) ?></td><td><strong>Section:</strong> <?= htmlspecialchars($data['section_name']) ?></td></tr>
  </table>
</div>

<?php foreach ($data['terms_data'] as $idx => $td): ?>
<div class="term-title"><?= htmlspecialchars($td['term']['session_name']) ?> — <?= htmlspecialchars($td['term']['term_name']) ?> (GPA: <?= $td['gpa'] ?>)</div>
<table class="results">
  <thead><tr><th>#</th><th>Subject</th><th>CA1</th><th>CA2</th><th>Asgn</th><th>Mid</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th></tr></thead>
  <tbody>
    <?php if (empty($td['results'])): ?>
    <tr><td colspan="10" style="text-align:center;color:#999;">No results</td></tr>
    <?php else: ?>
    <?php foreach ($td['results'] as $i => $r): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td style="text-align:left"><?= htmlspecialchars($r['subject_name']) ?></td>
      <td><?= $r['ca1'] ?></td><td><?= $r['ca2'] ?></td><td><?= $r['assignment'] ?></td><td><?= $r['midterm'] ?></td><td><?= $r['exam'] ?></td>
      <td><strong><?= $r['total'] ?></strong></td><td><?= $r['grade'] ?></td><td><?= htmlspecialchars($r['remark'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>
<?php if ($idx < count($data['terms_data']) - 1): ?><div class="page-break"></div><?php endif; ?>
<?php endforeach; ?>

<div class="cgpa">Cumulative GPA (CGPA): <?= $data['cgpa'] ?></div>

<div class="footer">
  Generated on <?= date('d F Y') ?> | <?= htmlspecialchars($settings['school_name'] ?? '') ?>
</div>
</body>
</html>
