<?php
$cp = $settings['color_primary'] ?? '#546B41';
$cm = $settings['color_maroon'] ?? '#800000';
$rgb = fn($h) => implode(',', [hexdec(substr($h,1,2)), hexdec(substr($h,3,2)), hexdec(substr($h,5,2))]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Application Status — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
  :root { --primary:<?= $cp ?>; --maroon:<?= $cm ?>; }
  body { background:#f4f6f9; font-family:'Segoe UI',sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:40px 16px; }
  .card { border:none; border-radius:20px; box-shadow:0 8px 40px rgba(0,0,0,.1); max-width:520px; width:100%; }
  .btn-check { background:var(--primary); color:#fff; border:none; padding:12px; border-radius:10px; font-weight:600; width:100%; }
  .btn-check:hover { filter: brightness(0.88); }
  .status-badge { padding:12px 20px; border-radius:12px; font-weight:600; font-size:1rem; text-align:center; }
  .status-new       { background:rgba(59,130,246,.1);  color:#3b82f6; }
  .status-contacted { background:rgba(<?= $rgb($cp) ?>,.12);  color:var(--primary); }
  .status-admitted  { background:rgba(<?= $rgb($cm) ?>,.1);     color:var(--maroon); }
  .child-row { border-left:3px solid var(--primary); padding-left:12px; margin-bottom:10px; }
  .child-row:last-child { margin-bottom:0; }
</style>
</head>
<body>
<div class="card p-4 p-md-5">
  <div class="text-center mb-4">
    <i class="ri-search-line" style="font-size:2.5rem;color:var(--primary);"></i>
    <h5 class="mt-2 fw-bold">Check Application Status</h5>
    <p class="text-muted" style="font-size:.875rem;"><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></p>
  </div>

  <form method="GET" action="<?= APP_URL ?>/status">
    <div class="mb-3">
      <label class="form-label fw-semibold">Your Registered Gmail Address</label>
      <input type="email" name="email" class="form-control" placeholder="Enter the Gmail you registered with"
             value="<?= htmlspecialchars($email ?? '') ?>" required>
    </div>
    <button type="submit" class="btn-check">Check Status</button>
  </form>

  <?php if ($email && $reg): ?>
  <div class="mt-4">
    <hr>
    <div class="mb-3">
      <div style="font-size:.8rem;color:#888;margin-bottom:4px;">Applicant</div>
      <div class="fw-semibold"><?= htmlspecialchars($reg['full_name']) ?></div>
      <?php if ($reg['section']): ?>
        <div style="font-size:.85rem;color:#666;"><?= htmlspecialchars($reg['section']) ?> Section</div>
      <?php endif; ?>
      <div style="font-size:.78rem;color:#aaa;">Submitted: <?= date('d M Y', strtotime($reg['created_at'])) ?></div>
    </div>

    <?php if (!empty($children)): ?>
      <div class="mb-3">
        <div style="font-size:.8rem;color:#888;margin-bottom:8px;">Registered Children</div>
        <?php foreach ($children as $child): ?>
        <div class="child-row">
          <div class="fw-semibold" style="font-size:.9rem;"><?= htmlspecialchars($child['full_name']) ?></div>
          <?php if ($child['section']): ?>
            <div style="font-size:.8rem;color:#666;"><?= htmlspecialchars($child['section']) ?> Section</div>
          <?php endif; ?>
          <div class="d-flex align-items-center gap-2 mt-1">
            <?php
            $childStatusInfo = [
              'new'       => ['icon' => 'ri-time-line',             'label' => 'Under Review'],
              'contacted' => ['icon' => 'ri-phone-line',            'label' => 'Contacted'],
              'admitted'  => ['icon' => 'ri-checkbox-circle-line',  'label' => 'Admitted'],
            ];
            $ci = $childStatusInfo[$child['status']] ?? $childStatusInfo['new'];
            ?>
            <span class="badge" style="background:rgba(<?= $child['status']==='new' ? '59,130,246' : ($child['status']==='admitted' ? $rgb($cm) : $rgb($cp)) ?>,.12);color:<?= $child['status']==='new' ? '#3b82f6' : ($child['status']==='admitted' ? $cm : $cp) ?>;font-size:.72rem;">
              <i class="<?= $ci['icon'] ?> me-1"></i><?= $ci['label'] ?>
            </span>
            <?php if ($child['completeness_score'] > 0): ?>
              <span class="small text-muted"><?= $child['completeness_score'] ?>% complete</span>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <?php
      $statusInfo = [
        'new'       => ['icon' => 'ri-time-line',             'label' => 'Under Review',    'msg' => 'Your application has been received and is being reviewed by the admissions team.'],
        'contacted' => ['icon' => 'ri-phone-line',            'label' => 'Contacted',        'msg' => 'The school has reviewed your application and will be in touch with you shortly.'],
        'admitted'  => ['icon' => 'ri-checkbox-circle-line',  'label' => 'Admitted! 🎉',     'msg' => 'Congratulations! Your admission has been approved. Please check your Gmail for your child\'s login details.'],
      ];
      $info = $statusInfo[$reg['status']] ?? $statusInfo['new'];
      ?>
      <div class="status-badge status-<?= $reg['status'] ?>">
        <i class="<?= $info['icon'] ?> me-2"></i><?= $info['label'] ?>
      </div>
      <p class="text-muted mt-3" style="font-size:.875rem;"><?= $info['msg'] ?></p>
    <?php endif; ?>
  </div>
  <?php elseif ($email && !$reg): ?>
  <div class="mt-4 alert alert-warning rounded-3" style="font-size:.875rem;">
    <i class="ri-error-warning-line me-2"></i>No application found for this Gmail address.
  </div>
  <?php endif; ?>

  <div class="text-center mt-4">
    <a href="<?= APP_URL ?>/" style="font-size:.85rem;color:var(--primary);">← Back to Home</a>
  </div>
</div>
</body>
</html>
