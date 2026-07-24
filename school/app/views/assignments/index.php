<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-file-list-line me-2" style="color:var(--primary)"></i>Assignments</h4>
    <p>Manage and track assignments and submissions</p>
  </div>
  <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','teacher'])): ?>
  <a href="<?= APP_URL ?>/assignments/create" class="btn-primary-custom">
    <i class="ri-add-line me-1"></i> New Assignment
  </a>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Title</th><th>Subject</th><th>Class</th><th>Due Date</th><th>Submissions</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($assignments)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No assignments yet.</td></tr>
          <?php else: ?>
          <?php foreach ($assignments as $a): ?>
          <?php $overdue = $a['due_date'] && strtotime($a['due_date']) < time(); ?>
          <tr class="animate__animated animate__fadeIn">
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($a['title']) ?></div>
              <div style="font-size:.75rem;color:#888;">Max: <?= $a['max_score'] ?> pts</div>
            </td>
            <td><?= htmlspecialchars($a['subject_name']) ?></td>
            <td><?= htmlspecialchars($a['class_name'] . ' ' . $a['arm']) ?></td>
            <td>
              <?php if ($a['due_date']): ?>
                <span class="badge <?= $overdue ? 'bg-danger' : 'bg-success' ?>">
                  <?= date('d M Y', strtotime($a['due_date'])) ?>
                </span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td>
              <span class="badge" style="background:var(--primary);"><?= $a['submission_count'] ?></span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <a href="<?= APP_URL ?>/assignments/<?= $a['id'] ?>/view"
                   class="btn btn-sm btn-outline-secondary"><i class="ri-eye-line"></i></a>
                <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','teacher'])): ?>
                <form id="del-asn-<?= $a['id'] ?>" method="POST" action="<?= APP_URL ?>/assignments/<?= $a['id'] ?>/delete" style="display:none;"></form>
                <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-asn-<?= $a['id'] ?>'), '<?= htmlspecialchars($a['title'] ?? 'Assignment #'.$a['id'], ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
                <?php endif; ?>
                <?php if (!empty(\middleware\Auth::user()['student_id'])): ?>
                <button class="btn btn-sm btn-outline-primary"
                        onclick="submitModal(<?= $a['id'] ?>)">
                  <i class="ri-upload-line"></i> Submit
                </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Submit Modal (student) -->
<div class="modal fade" id="submitModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Submit Assignment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="submitForm" method="POST" enctype="multipart/form-data">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <label class="form-label">Upload File (PDF, DOC, image)</label>
          <input type="file" name="file" class="form-control">
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Submit</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function submitModal(id) {
  document.getElementById('submitForm').action = '<?= APP_URL ?>/assignments/' + id + '/submit';
  new bootstrap.Modal(document.getElementById('submitModal')).show();
}
</script>
