<?php
$total  = count($students);
$active = count(array_filter($students, fn($s) => $s['is_active']));
?>
<div class="row g-4 mb-5 fade-in-section">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-group-line"></i></div>
      <div><div class="stat-value" data-count="<?= $total ?>"><?= $total ?></div><div class="stat-label">Total Students</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="ri-checkbox-circle-line"></i></div>
      <div><div class="stat-value" data-count="<?= $active ?>"><?= $active ?></div><div class="stat-label">Active</div></div>
    </div>
  </div>
  <?php $iconColors = ['maroon','red','orange','teal']; $ci = 0; ?>
  <?php foreach ($sectionCounts as $sec): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon <?= $iconColors[$ci++ % count($iconColors)] ?>"><i class="ri-book-open-line"></i></div>
      <div><div class="stat-value" data-count="<?= $sec['total'] ?>"><?= $sec['total'] ?></div><div class="stat-label"><?= htmlspecialchars($sec['name']) ?></div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card mb-4 border-0 fade-in-section">
  <div class="card-body p-3">
    <form method="GET" action="<?= APP_URL ?>/students" class="row g-3 align-items-end" id="studentsFilterForm">
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Search</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-0"><i class="ri-search-line text-muted"></i></span>
          <input type="text" name="search" class="form-control bg-light border-0" placeholder="Name or Student ID…" value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold text-muted">Section</label>
        <select name="section" class="form-select bg-light border-0" data-filter-onchange="1">
          <option value="">All Sections</option>
          <?php foreach ($sections as $sec): ?>
            <option value="<?= $sec['id'] ?>" <?= $section == $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sec['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold text-muted">Class</label>
        <select name="class" class="form-select bg-light border-0" data-filter-onchange="1">
          <option value="">All Classes</option>
          <?php foreach ($classes as $cls): ?>
            <option value="<?= $cls['id'] ?>" <?= $class == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['name'] . ' ' . $cls['arm']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100"><i class="ri-filter-3-line me-1"></i> Filter</button>
        <?php if ($search || $section || $class): ?>
          <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary"><i class="ri-close-line"></i></a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Student</th><th>Student ID</th><th>Class</th><th>Section</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php if (empty($students)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No students found.</td></tr>
          <?php else: ?>
          <?php foreach ($students as $s): ?>
          <tr class="fade-in-section">
            <td data-label="Student">
              <div class="d-flex align-items-center gap-3">
                <div class="avatar-circle" style="width:36px;height:36px;font-size:.85rem;background:var(--primary);color:#fff;">
                  <?= strtoupper(substr($s['first_name'], 0, 1) . substr($s['last_name'], 0, 1)) ?>
                </div>
                <div>
                  <div class="fw-semibold"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
                  <div style="font-size:.75rem;color:#888;"><?= htmlspecialchars($s['email']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Student ID"><span class="badge bg-light text-dark border-0">#<?= htmlspecialchars($s['student_id']) ?></span></td>
            <td data-label="Class"><div class="fw-semibold"><?= htmlspecialchars($s['class_name']) ?></div></td>
            <td data-label="Section">
              <span class="badge" style="background:var(--primary-light);color:var(--primary);">
                <?= htmlspecialchars($s['section_name']) ?>
              </span>
            </td>
            <td data-label="Status">
              <span class="badge <?= $s['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                <?= $s['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-2 justify-content-end">
                <a href="<?= APP_URL ?>/students/<?= $s['id'] ?>/profile"
                   class="btn btn-sm btn-light text-primary border-0" aria-label="View <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?> profile"><i class="ri-eye-line"></i></a>
                <?php if (\middleware\Auth::hasAnyRole('super_admin','principal','vice_principal','admin','class_teacher') || \middleware\Auth::isClassMaster()): ?>
                <a href="<?= APP_URL ?>/students/<?= $s['id'] ?>/edit"
                   class="btn btn-sm btn-light text-info border-0" aria-label="Edit <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>"><i class="ri-edit-line"></i></a>
                <?php endif; ?>
                <?php if (\middleware\Auth::hasAnyRole('super_admin','principal')): ?>
                <button class="btn btn-sm btn-light text-secondary border-0"
                        onclick="openArchiveModal(<?= $s['id'] ?>, '<?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name'], ENT_QUOTES) ?>')"
                        aria-label="Archive <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>" title="Archive to Alumni">
                  <i class="ri-graduation-cap-line"></i>
                </button>
                <?php endif; ?>
                <?php if (\middleware\Auth::hasAnyRole('super_admin')): ?>
                <button class="btn btn-sm btn-light text-danger border-0"
                        onclick="confirmDelete(<?= $s['id'] ?>, '<?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>')"
                        aria-label="Delete <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>">
                  <i class="ri-delete-bin-line"></i>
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

<?php foreach ($students as $s): ?>
<form id="del-<?= $s['id'] ?>" method="POST" action="<?= APP_URL ?>/students/<?= $s['id'] ?>/delete" style="display:none;">
    <?= $this->csrfField() ?>
</form>
<?php endforeach; ?>

<script>
<?php if (isset($ajax) && $ajax): ?>
document.querySelectorAll('[data-bs-toggle="modal"]').forEach(el => {
  if (!el.dataset.bsTarget && !el.getAttribute('href')) return;
});
<?php endif; ?>
function confirmDelete(id, name) {
  Swal.fire({
    title: 'Delete Student?',
    text: `"${name}" and all their records will be removed.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--red').trim(),
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-danger px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(r => { if (r.isConfirmed) document.getElementById('del-' + id).submit(); });
}
</script>
