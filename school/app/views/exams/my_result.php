<?php
$total = count($questions);
$score = (int)$result['score'];
$pct   = $total ? round(($score / $total) * 100) : 0;
$grade = match(true) {
    $pct >= 70 => ['label' => 'Excellent', 'color' => '#16a34a'],
    $pct >= 50 => ['label' => 'Pass',      'color' => $settings['color_primary'] ?? '#546B41'],
    default    => ['label' => 'Fail',      'color' => $settings['color_red'] ?? '#DC2626'],
};
?>
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-award-line me-2" style="color:var(--primary)"></i>Exam Result</h4>
    <p><?= htmlspecialchars($exam['title']) ?></p>
  </div>
  <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card text-center p-4">
      <div style="font-size:4rem;font-weight:800;color:<?= $grade['color'] ?>;"><?= $score ?><span style="font-size:1.5rem;color:#888;">/ <?= $total ?></span></div>
      <div style="font-size:1.1rem;font-weight:600;color:<?= $grade['color'] ?>;margin:8px 0;"><?= $grade['label'] ?></div>

      <div style="background:#f4f6f9;border-radius:12px;padding:16px;margin:16px 0;">
        <div class="d-flex justify-content-between mb-1"><span style="font-size:.85rem;color:#888;">Score</span><strong><?= $score ?> / <?= $total ?></strong></div>
        <div class="d-flex justify-content-between mb-1"><span style="font-size:.85rem;color:#888;">Percentage</span><strong><?= $pct ?>%</strong></div>
        <div class="d-flex justify-content-between mb-1"><span style="font-size:.85rem;color:#888;">Subject</span><strong><?= htmlspecialchars($exam['subject_name']) ?></strong></div>
        <div class="d-flex justify-content-between"><span style="font-size:.85rem;color:#888;">Submitted</span><strong><?= date('d M Y H:i', strtotime($result['submitted_at'])) ?></strong></div>
        <?php if (!empty($result['external_grade']) && !empty($exam['external_type_id'])): ?>
        <div class="d-flex justify-content-between mt-1">
          <span style="font-size:.85rem;color:#888;">External Grade</span>
          <strong><?= htmlspecialchars($result['external_grade']) ?></strong>
        </div>
        <?php endif; ?>
      </div>

      <!-- Progress bar -->
      <div style="height:10px;background:#e5e7eb;border-radius:5px;overflow:hidden;">
        <div style="width:<?= $pct ?>%;height:100%;background:<?= $grade['color'] ?>;border-radius:5px;transition:width 1s ease;"></div>
      </div>

      <a href="<?= APP_URL ?>/exams" class="btn-primary-custom mt-4 d-inline-block">Back to Exams</a>
    </div>
  </div>
</div>
