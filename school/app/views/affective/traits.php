<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-list-settings-line me-2" style="color:var(--primary)"></i>Manage Affective Traits</h4>
    <p>Add or remove traits used in affective & psychomotor assessment</p>
  </div>
  <a href="<?= APP_URL ?>/affective" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> Back to Assessment</a>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header bg-white">Add Trait</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/affective/traits/store">
          <?= $this->csrfField() ?>
          <div class="mb-3">
            <label class="form-label">Trait Name</label>
            <input name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
              <option value="affective">Affective</option>
              <option value="psychomotor">Psychomotor</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary-custom"><i class="ri-add-line me-1"></i> Add Trait</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <div class="card">
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Trait</th><th>Category</th><th>Status</th><th style="width:60px"></th></tr></thead>
          <tbody>
            <?php foreach ($traits as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['name']) ?></td>
              <td><span class="badge bg-<?= $t['category']==='affective'?'info':'secondary' ?>"><?= ucfirst($t['category']) ?></span></td>
              <td><span class="badge <?= $t['is_active']?'bg-success':'bg-secondary' ?>"><?= $t['is_active']?'Active':'Inactive' ?></span></td>
              <td>
                <form method="POST" action="<?= APP_URL ?>/affective/traits/<?= $t['id'] ?>/delete" onsubmit="return confirm('Delete this trait?')">
                  <?= $this->csrfField() ?>
                  <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
