<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ID Card — <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f4f8; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
.id-card { width: 340px; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.2); background: #fff; }
.card-top { background: <?= $settings['color_primary'] ?? '#546B41' ?>; padding: 20px 20px 44px; text-align: center; position: relative; }
.card-top::after { content:''; position:absolute; bottom:-20px; left:0; right:0; height:40px; background:#fff; border-radius:50% 50% 0 0/100% 100% 0 0; }
.card-top img { height: 44px; border-radius: 8px; margin-bottom: 8px; }
.card-top .sname { color:#fff; font-weight:800; font-size:.95rem; }
.card-top .ssub  { color:rgba(255,255,255,.7); font-size:.72rem; margin-top:2px; }
.card-body { padding: 32px 24px 20px; text-align: center; }
.avatar { width:80px; height:80px; border-radius:50%; border:3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; object-fit:cover; display:block; margin:0 auto 12px; }
.avatar-ph { width:80px; height:80px; border-radius:50%; border:3px solid <?= $settings['color_primary'] ?? '#546B41' ?>; background:<?= $settings['color_primary'] ?? '#546B41' ?>; color:#fff; font-size:2rem; font-weight:800; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; }
.sname2 { font-size:1.1rem; font-weight:800; color:#1a1a1a; }
.sid    { font-size:.8rem; color:#888; margin-top:4px; letter-spacing:.05em; }
table.info { width:100%; margin-top:16px; border-collapse:collapse; text-align:left; }
table.info td { padding:6px 8px; font-size:.8rem; }
table.info td:first-child { color:#888; font-weight:600; width:40%; }
table.info td:last-child  { color:#1a1a1a; font-weight:700; }
.card-foot { background:<?= $settings['color_primary'] ?? '#546B41' ?>; padding:12px 20px; display:flex; justify-content:space-between; align-items:center; }
.card-foot span { color:rgba(255,255,255,.8); font-size:.72rem; font-weight:600; }
.card-foot .badge { background:rgba(255,255,255,.2); color:#fff; font-size:.7rem; font-weight:800; padding:3px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:.06em; }
.print-btn { margin-top:24px; background:<?= $settings['color_primary'] ?? '#546B41' ?>; color:#fff; border:none; padding:12px 32px; border-radius:10px; font-size:.95rem; font-weight:700; cursor:pointer; }
@media print { body{background:#fff;padding:0;} .print-btn{display:none;} .id-card{box-shadow:none;} @page{size:340px 520px;margin:0;} }
</style>
</head>
<body>
<div class="id-card">
  <div class="card-top">
    <?php if (!empty($settings['school_logo'])): ?>
      <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="logo"><br>
    <?php endif; ?>
    <div class="sname"><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></div>
    <div class="ssub"><?= htmlspecialchars($settings['school_address'] ?? '') ?></div>
  </div>
  <div class="card-body">
    <?php if (!empty($student['avatar'])): ?>
      <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($student['avatar']) ?>" class="avatar" alt="photo">
    <?php else: ?>
      <div class="avatar-ph"><?= strtoupper($student['first_name'][0]) ?></div>
    <?php endif; ?>
    <div class="sname2"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></div>
    <div class="sid"><?= htmlspecialchars($student['student_id']) ?></div>
    <table class="info">
      <tr><td>Class</td><td><?= htmlspecialchars($student['class_name'] . ' ' . $student['arm']) ?></td></tr>
      <tr><td>Section</td><td><?= htmlspecialchars($student['section_name']) ?></td></tr>
      <tr><td>Gender</td><td><?= ucfirst($student['gender'] ?? '—') ?></td></tr>
      <tr><td>Session</td><td><?= date('Y') . '/' . (date('Y') + 1) ?></td></tr>
    </table>
  </div>
  <div class="card-foot">
    <span><?= htmlspecialchars($settings['school_phone'] ?? '') ?></span>
    <span class="badge">Student ID</span>
  </div>
</div>
<button class="print-btn" onclick="window.print()">🖨 Print ID Card</button>
</body>
</html>
