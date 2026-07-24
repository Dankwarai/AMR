<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-book-open-line me-2" style="color:var(--primary)"></i>Subjects</h4>
    <p>Manage all subjects per section</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#subjectModal">
    <i class="ri-add-line me-1"></i> Add Subject
  </button>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Subject</th><th>Code</th><th>Category</th><th>Section</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($subjects)): ?>
        <tr><td colspan="5" class="text-center py-4 text-muted">No subjects yet.</td></tr>
        <?php else: ?>
        <?php foreach ($subjects as $s): ?>
        <tr>
          <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
          <td><code><?= htmlspecialchars($s['code'] ?? '—') ?></code></td>
          <td><?php if ($s['category']): ?><span class="badge bg-secondary"><?= htmlspecialchars($s['category']) ?></span><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
          <td><span class="badge" style="background:var(--primary-light);color:var(--primary);"><?= htmlspecialchars($s['section_name']) ?></span></td>
          <td>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-outline-primary"
                      onclick="editSubject(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name']) ?>', '<?= htmlspecialchars($s['code'] ?? '') ?>', <?= $s['section_id'] ?>, '<?= htmlspecialchars($s['category'] ?? '') ?>')">
                <i class="ri-edit-line"></i>
              </button>
              <form id="del-sub-<?= $s['id'] ?>" method="POST" action="<?= APP_URL ?>/subjects/<?= $s['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
              <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-sub-<?= $s['id'] ?>'), '<?= htmlspecialchars($s['name'] ?? 'Subject #'.$s['id'], ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="subjectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title" id="modalTitle">Add Subject</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="subjectForm" method="POST" action="<?= APP_URL ?>/subjects/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Section</label>
            <select name="section_id" id="secSelect" class="form-select" required>
              <option value="">— Select —</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject Name</label>
            <input type="text" name="name" id="subName" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject Code</label>
            <input type="text" name="code" id="subCode" class="form-control" placeholder="e.g. MTH101">
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category" id="subCategory" class="form-select">
              <option value="">— None —</option>
              <option value="Core">Core</option>
              <option value="Elective">Elective</option>
              <option value="Vocational">Vocational</option>
              <option value="Science">Science</option>
              <option value="Arts">Arts</option>
              <option value="Commercial">Commercial</option>
            </select>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editSubject(id, name, code, sectionId, category) {
  document.getElementById('modalTitle').textContent = 'Edit Subject';
  document.getElementById('subName').value = name;
  document.getElementById('subCode').value = code;
  document.getElementById('subCategory').value = category || '';
  document.getElementById('secSelect').value = sectionId;
  document.getElementById('subjectForm').action = '<?= APP_URL ?>/subjects/' + id + '/update';
  new bootstrap.Modal(document.getElementById('subjectModal')).show();
}
document.getElementById('subjectModal').addEventListener('hidden.bs.modal', () => {
  document.getElementById('subjectForm').action = '<?= APP_URL ?>/subjects/store';
  document.getElementById('modalTitle').textContent = 'Add Subject';
  document.getElementById('subjectForm').reset();
});
</script>
