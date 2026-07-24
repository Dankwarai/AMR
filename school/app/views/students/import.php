<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-upload-cloud-line me-2" style="color:var(--primary)"></i>Bulk Import Students</h4>
    <p>Upload a CSV file to register multiple students at once with optional parent linking</p>
  </div>
  <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> Back to Students</a>
</div>

<?php if (isset($results)): ?>
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm bg-primary text-white">
      <div class="card-body text-center py-2">
        <div class="small opacity-75">Total Processed</div>
        <div class="h3 mb-0"><?= $successCount + $errorCount ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="small text-muted">Succeeded</div>
        <div class="h3 mb-0 text-success"><?= $successCount ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="small text-muted">Failed</div>
        <div class="h3 mb-0 text-danger"><?= $errorCount ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white">Import Results</div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Status</th><th>Message</th></tr></thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
          <td><?= $r['row'] ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['email']) ?></td>
          <td>
            <?php if ($r['status'] === 'success'): ?>
              <span class="badge bg-success">Imported</span>
            <?php else: ?>
              <span class="badge bg-danger">Failed</span>
            <?php endif; ?>
          </td>
          <td class="text-muted small"><?= htmlspecialchars($r['message']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white text-end">
    <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary">View Students</a>
    <a href="<?= APP_URL ?>/students/import" class="btn-primary-custom"><i class="ri-upload-cloud-line me-1"></i> Import Another File</a>
  </div>
</div>

<?php else: ?>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header bg-white">Upload CSV File</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/students/import" enctype="multipart/form-data">
          <?= $this->csrfField() ?>

          <div class="mb-3">
            <label class="form-label">Section <span class="text-danger">*</span></label>
            <select name="section_id" id="sectionSelect" class="form-select" required>
              <option value="">— Select Section —</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Class <span class="text-danger">*</span></label>
            <select name="class_id" id="classSelect" class="form-select" required>
              <option value="">— Select Class —</option>
              <?php foreach ($classes as $cls): ?>
                <option value="<?= $cls['id'] ?>" data-section="<?= $cls['section_id'] ?>">
                  <?= htmlspecialchars($cls['name'] . ' ' . $cls['arm']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">CSV File <span class="text-danger">*</span></label>
            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            <div class="form-text">Header row is required. See the template below for the expected format.</div>
          </div>

          <button type="submit" class="btn-primary-custom w-100"><i class="ri-upload-cloud-line me-1"></i> Import</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span>CSV Format Guide</span>
        <a href="<?= APP_URL ?>/my-class/import-template" class="btn btn-sm btn-outline-secondary">
          <i class="ri-download-line me-1"></i> Download Template
        </a>
      </div>
      <div class="card-body">
        <p class="text-muted small mb-2">Your CSV must include a header row with the following columns. <code>first_name</code> and <code>email</code> are required.</p>
        <div class="table-responsive">
          <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light">
              <tr>
                <th>Column</th>
                <th>Required</th>
                <th>Description</th>
              </tr>
            </thead>
            <tbody>
              <tr><td><code>first_name</code></td><td><span class="text-danger">Yes</span></td><td>Student's first name</td></tr>
              <tr><td><code>last_name</code></td><td>No</td><td>Student's last name</td></tr>
              <tr><td><code>email</code></td><td><span class="text-danger">Yes</span></td><td>Student's email (used as login)</td></tr>
              <tr><td><code>phone</code></td><td>No</td><td>Student's phone number</td></tr>
              <tr><td><code>gender</code></td><td>No</td><td><code>male</code>, <code>female</code>, or <code>other</code></td></tr>
              <tr><td><code>date_of_birth</code></td><td>No</td><td>YYYY-MM-DD format</td></tr>
              <tr><td><code>address</code></td><td>No</td><td>Home address</td></tr>
              <tr><td><code>password</code></td><td>No</td><td>Leave empty for auto-generated</td></tr>
              <tr><td colspan="3" class="table-secondary"><strong>Parent / Guardian (optional)</strong></td></tr>
              <tr><td><code>parent_mode</code></td><td>No</td><td><code>skip</code> (default), <code>existing</code>, or <code>new</code></td></tr>
              <tr><td><code>parent_email</code></td><td>If mode=existing/new</td><td>Parent's email (used to match existing or create new)</td></tr>
              <tr><td><code>parent_phone</code></td><td>No</td><td>Phone fallback for existing parent lookup</td></tr>
              <tr><td><code>parent_first_name</code></td><td>If mode=new</td><td>Parent's first name</td></tr>
              <tr><td><code>parent_last_name</code></td><td>No</td><td>Parent's last name</td></tr>
              <tr><td><code>parent_relation</code></td><td>No</td><td>Defaults to <code>Parent</code></td></tr>
            </tbody>
          </table>
        </div>
        <hr class="my-3">
        <p class="small text-muted mb-0">
          <i class="ri-information-line me-1"></i>
          <strong>existing parent:</strong> matched by email first, then phone. If neither matches, the row fails.
          <br>
          <strong>new parent:</strong> a new parent user is created with the provided details.
          <br>
          Leave <code>parent_mode</code> empty or set to <code>skip</code> to register students without a parent link.
        </p>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
