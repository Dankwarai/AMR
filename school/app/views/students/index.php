<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4>Student Management</h4>
    <p>Manage all students across sections and classes</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (\middleware\Auth::hasAnyRole('super_admin','principal')): ?>
    <a href="<?= APP_URL ?>/students/promote" class="btn btn-outline-secondary">
      <i class="ri-arrow-up-circle-line me-1"></i> Promote Students
    </a>
    <a href="<?= APP_URL ?>/students/create" class="btn-primary-custom">
      <i class="ri-user-add-line me-2"></i> Admit Student
    </a>
    <a href="<?= APP_URL ?>/students/import" class="btn btn-outline-secondary">
      <i class="ri-upload-cloud-line me-1"></i> Bulk Import
    </a>
    <?php endif; ?>
  </div>
</div>

<div id="studentsTableContainer">
  <?php require APP . '/views/students/_table.php'; ?>
</div>

<!-- Archive to Alumni Modal -->
<div class="modal fade" id="archiveModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="archiveForm" method="POST" class="modal-content">
      <?= $this->csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title">Archive <span id="archiveStudentName"></span> to Alumni</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Reason</label>
          <select name="reason" class="form-select" required>
            <option value="graduated">Graduated</option>
            <option value="transferred">Transferred</option>
            <option value="withdrawn">Withdrawn</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Notes (optional)</label>
          <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>
        <p class="small text-muted mb-0">The student's account will be deactivated and moved to the Alumni directory.</p>
      </div>
      <div class="modal-footer border-0">
        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Archive to Alumni</button>
      </div>
    </form>
  </div>
</div>

<script>
function openArchiveModal(id, name) {
  document.getElementById('archiveForm').action = '<?= APP_URL ?>/students/' + id + '/archive-alumni';
  document.getElementById('archiveStudentName').textContent = name;
  new bootstrap.Modal(document.getElementById('archiveModal')).show();
}

document.addEventListener('submit', function(e) {
  const form = e.target.closest('#studentsFilterForm');
  if (!form) return;
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form));
  params.set('ajax', '1');
  fetch('<?= APP_URL ?>/students?' + params.toString())
    .then(r => r.text())
    .then(html => {
      document.getElementById('studentsTableContainer').innerHTML = html;
      history.replaceState(null, '', '<?= APP_URL ?>/students?' + params.toString());
    });
});

document.addEventListener('change', function(e) {
  if (e.target.matches('[data-filter-onchange]') && e.target.closest('#studentsFilterForm')) {
    const form = e.target.closest('#studentsFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch('<?= APP_URL ?>/students?' + params.toString())
      .then(r => r.text())
      .then(html => {
        document.getElementById('studentsTableContainer').innerHTML = html;
        history.replaceState(null, '', '<?= APP_URL ?>/students?' + params.toString());
      });
  }
});
</script>
