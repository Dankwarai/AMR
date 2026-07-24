<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-graduation-cap-line me-2" style="color:var(--primary)"></i>External Exam Types</h4>
    <p>Configure WAEC, NECO, JAMB and other external exam grading patterns</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header bg-white">Add External Exam Type</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/external-exams/store">
          <?= $this->csrfField() ?>
          <div class="mb-3">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input name="name" class="form-control" required placeholder="e.g. WAEC, NECO, JAMB">
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2" placeholder="e.g. West African Examinations Council"></textarea>
          </div>
          <button type="submit" class="btn btn-primary-custom"><i class="ri-add-line me-1"></i> Add Type</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <div class="card">
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Name</th><th>Description</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($types as $t): ?>
            <tr>
              <td><strong><?= htmlspecialchars($t['name']) ?></strong></td>
              <td><?= htmlspecialchars($t['description'] ?? '-') ?></td>
              <td>
                <form method="POST" action="<?= APP_URL ?>/external-exams/<?= $t['id'] ?>/toggle" style="display:inline"><?= $this->csrfField() ?>
                <button type="submit" class="badge border-0 <?= $t['is_active']?'bg-success':'bg-secondary' ?>" style="cursor:pointer">
                  <?= $t['is_active']?'Active':'Inactive' ?>
                </button>
                </form>
              </td>
              <td>
                <a href="<?= APP_URL ?>/external-exams/<?= $t['id'] ?>/grading" class="btn btn-sm btn-outline-primary">
                  <i class="ri-settings-line me-1"></i> Grading Scale
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
