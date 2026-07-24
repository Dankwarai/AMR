<?= $this->breadcrumbs(['Home' => '/dashboard', 'Assignments' => '/assignments', $assignment['title'] => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-file-list-line me-2" style="color:var(--primary)"></i><?= htmlspecialchars($assignment['title']) ?></h4>
    <p><?= htmlspecialchars($assignment['subject_name']) ?> &bull; <?= htmlspecialchars($assignment['class_name'].' '.$assignment['arm']) ?></p>
  </div>
  <a href="<?= APP_URL ?>/assignments" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card p-4">
      <h6 class="mb-3">Details</h6>
      <div class="mb-2"><strong>Due:</strong> <?= $assignment['due_date'] ? date('d M Y', strtotime($assignment['due_date'])) : '—' ?></div>
      <div class="mb-2"><strong>Max Score:</strong> <?= $assignment['max_score'] ?></div>
      <div class="mb-3"><strong>Description:</strong><br><span style="font-size:.875rem;"><?= nl2br(htmlspecialchars($assignment['description'] ?? '')) ?></span></div>
      <?php if ($assignment['file_path']): ?>
        <a href="<?= APP_URL ?>/storage/uploads/<?= htmlspecialchars($assignment['file_path']) ?>"
           class="btn btn-outline-primary btn-sm" target="_blank">
          <i class="ri-download-line me-1"></i>Download Attachment
        </a>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <span><i class="ri-upload-line me-2" style="color:var(--primary)"></i>Submissions</span>
        <span class="badge" style="background:var(--primary);"><?= count($submissions) ?></span>
      </div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Student</th><th>Submitted</th><th>File</th><th>Score</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($submissions)): ?>
            <tr><td colspan="5" class="text-center py-4 text-muted">No submissions yet.</td></tr>
            <?php else: ?>
            <?php foreach ($submissions as $s): ?>
            <tr>
              <td>
                <div style="font-weight:600;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
                <code style="font-size:.75rem;"><?= htmlspecialchars($s['student_id']) ?></code>
              </td>
              <td style="font-size:.82rem;"><?= date('d M Y H:i', strtotime($s['submitted_at'])) ?></td>
              <td>
                <?php if ($s['file_path']): ?>
                  <a href="<?= APP_URL ?>/storage/uploads/<?= htmlspecialchars($s['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="ri-download-line"></i>
                  </a>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td>
                <?php if ($s['score'] !== null): ?>
                  <span class="badge" style="background:var(--primary);"><?= $s['score'] ?>/<?= $assignment['max_score'] ?></span>
                <?php else: ?>
                  <span class="badge bg-secondary">Ungraded</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','teacher'])): ?>
                <form method="POST" action="<?= APP_URL ?>/assignments/grade/<?= $s['id'] ?>" class="d-flex gap-1">
        <?= $this->csrfField() ?>
                  <input type="number" name="score" class="form-control form-control-sm" style="width:60px;"
                         min="0" max="<?= $assignment['max_score'] ?>" value="<?= $s['score'] ?? '' ?>">
                  <button type="submit" class="btn btn-sm btn-outline-success"><i class="ri-check-line"></i></button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
