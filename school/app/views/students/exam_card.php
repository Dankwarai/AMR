<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Exam Card — <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f4f8; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
.card { width: 680px; background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.15); overflow: hidden; }
.card-header { background: <?= $settings['color_primary'] ?? '#546B41' ?>; padding: 20px 28px; display: flex; align-items: center; gap: 16px; }
.card-header img { height: 52px; border-radius: 8px; }
.card-header .school-info { flex: 1; }
.card-header .school-info h2 { color: #fff; font-size: 1.1rem; font-weight: 800; }
.card-header .school-info p  { color: rgba(255,255,255,.75); font-size: .78rem; margin-top: 2px; }
.card-header .card-label { background: rgba(255,255,255,.2); color: #fff; font-size: .75rem; font-weight: 800; padding: 6px 16px; border-radius: 20px; text-transform: uppercase; letter-spacing: .06em; white-space: nowrap; }

.card-body { padding: 24px 28px; }
.student-row { display: flex; gap: 20px; align-items: flex-start; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px dashed #e2e8f0; }
.avatar { width: 80px; height: 80px; border-radius: 10px; object-fit: cover; border: 2px solid <?= $settings['color_primary'] ?? '#546B41' ?>; flex-shrink: 0; }
.avatar-ph { width: 80px; height: 80px; border-radius: 10px; background: <?= $settings['color_primary'] ?? '#546B41' ?>; color: #fff; font-size: 2rem; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; flex: 1; }
.info-item label { font-size: .72rem; font-weight: 700; color: #888; text-transform: uppercase; letter-spacing: .05em; display: block; margin-bottom: 2px; }
.info-item span  { font-size: .9rem; font-weight: 700; color: #1a1a1a; }

.subjects-title { font-size: .8rem; font-weight: 800; color: #888; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 12px; }
.subjects-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.subject-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-size: .82rem; font-weight: 600; color: #1a1a1a; }

.card-footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; }
.card-footer .note { font-size: .75rem; color: #888; max-width: 400px; line-height: 1.5; }
.card-footer .sig  { text-align: center; }
.card-footer .sig .line { width: 120px; border-top: 1.5px solid #1a1a1a; margin: 0 auto 4px; }
.card-footer .sig span  { font-size: .72rem; color: #888; }

.print-btn { margin-top: 20px; background: <?= $settings['color_primary'] ?? '#546B41' ?>; color: #fff; border: none; padding: 12px 32px; border-radius: 10px; font-size: .95rem; font-weight: 700; cursor: pointer; }
@media print { body{background:#fff;padding:0;} .print-btn{display:none;} .card{box-shadow:none;border-radius:0;} @page{size:A5 landscape;margin:10mm;} }
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <?php if (!empty($settings['school_logo'])): ?>
      <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="logo">
    <?php endif; ?>
    <div class="school-info">
      <h2><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h2>
      <p><?= htmlspecialchars($settings['school_address'] ?? '') ?></p>
    </div>
    <div class="card-label">Exam Admission Card</div>
  </div>

  <div class="card-body">
    <div class="student-row">
      <?php if (!empty($student['avatar'])): ?>
        <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($student['avatar']) ?>" class="avatar" alt="photo">
      <?php else: ?>
        <div class="avatar-ph"><?= strtoupper($student['first_name'][0]) ?></div>
      <?php endif; ?>
      <div class="info-grid">
        <div class="info-item"><label>Full Name</label><span><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></span></div>
        <div class="info-item"><label>Student ID</label><span><?= htmlspecialchars($student['student_id']) ?></span></div>
        <div class="info-item"><label>Class</label><span><?= htmlspecialchars($student['class_name'] . ' ' . $student['arm']) ?></span></div>
        <div class="info-item"><label>Section</label><span><?= htmlspecialchars($student['section_name']) ?></span></div>
        <div class="info-item"><label>Term</label><span><?= htmlspecialchars($term['name'] ?? '—') ?></span></div>
        <div class="info-item"><label>Session</label><span><?= htmlspecialchars($term['session_name'] ?? date('Y') . '/' . (date('Y')+1)) ?></span></div>
      </div>
    </div>

    <div class="subjects-title">Registered Subjects (<?= count($subjects) ?>)</div>
    <div class="subjects-grid">
      <?php foreach ($subjects as $s): ?>
        <div class="subject-item"><?= htmlspecialchars($s['name']) ?></div>
      <?php endforeach; ?>
      <?php if (empty($subjects)): ?>
        <div class="subject-item" style="grid-column:span 3;text-align:center;color:#888;">No subjects assigned</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-footer">
    <div class="note">
      This card must be presented at the examination hall. No student will be admitted without this card.
      Card is valid for <?= htmlspecialchars($term['name'] ?? 'current term') ?> examinations only.
    </div>
    <div class="sig">
      <div class="line"></div>
      <span>Principal's Signature</span>
    </div>
  </div>
</div>

<button class="print-btn" onclick="window.print()">🖨 Print Exam Card</button>
</body>
</html>
