<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-group-line me-2" style="color:var(--primary)"></i>Students — <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?></h4>
    <p><?= htmlspecialchars($class['section_name']) ?> &mdash; <?= count($students) ?> student(s)</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/my-class/import-template" class="btn btn-outline-secondary btn-sm">
      <i class="ri-download-line me-1"></i>Import Template
    </a>
    <a href="<?= APP_URL ?>/my-class/export-students" class="btn-primary-custom btn-sm">
      <i class="ri-upload-line me-1"></i>Export CSV
    </a>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr><th>Student</th><th>Reg No</th><th>Gender</th><th>Phone</th><th>Email</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">No students in this class.</td></tr>
          <?php else: foreach ($students as $s): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="user-avatar" style="width:32px;height:32px;font-size:.75rem;background:var(--primary);">
                  <?= strtoupper(substr($s['first_name'], 0, 1)) ?>
                </div>
                <strong><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></strong>
              </div>
            </td>
            <td><code><?= htmlspecialchars($s['student_id']) ?></code></td>
            <td><?= ucfirst($s['gender'] ?? '—') ?></td>
            <td><?= htmlspecialchars($s['phone'] ?? '—') ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td>
              <span class="badge" style="background:<?= $s['is_active'] ? 'var(--primary-light)' : 'rgba(220,38,38,.1)' ?>;color:<?= $s['is_active'] ? 'var(--primary)' : 'var(--red)' ?>;">
                <?= $s['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-2">
                <a href="<?= APP_URL ?>/students/<?= $s['id'] ?>/profile" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="View Profile">
                  <i class="ri-eye-line"></i>
                </a>
                <a href="<?= APP_URL ?>/students/<?= $s['id'] ?>/edit" class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip" title="Edit Student">
                  <i class="ri-edit-line"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
