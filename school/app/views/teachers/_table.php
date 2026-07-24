<!-- Stats row -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-user-star-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= count($teachers) ?>"><?= count($teachers) ?></div>
        <div class="stat-label">Total Teachers</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-checkbox-circle-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= count(array_filter($teachers, fn($t) => $t['is_active'])) ?>">
          <?= count(array_filter($teachers, fn($t) => $t['is_active'])) ?>
        </div>
        <div class="stat-label">Active</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon red"><i class="ri-close-circle-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= count(array_filter($teachers, fn($t) => !$t['is_active'])) ?>">
          <?= count(array_filter($teachers, fn($t) => !$t['is_active'])) ?>
        </div>
        <div class="stat-label">Inactive</div>
      </div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/teachers" class="row g-2 align-items-end" id="teachersFilterForm">
      <div class="col-md-5">
        <input type="text" name="search" class="form-control" placeholder="Search by name or employee ID…"
               value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-md-4">
        <select name="section" class="form-select">
          <option value="">All Sections</option>
          <?php foreach ($sections as $sec): ?>
            <option value="<?= $sec['id'] ?>" <?= $section == $sec['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($sec['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn-primary-custom flex-fill"><i class="ri-search-line me-1"></i>Search</button>
        <a href="<?= APP_URL ?>/teachers" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr>
            <th>Teacher</th>
            <th>Employee ID</th>
            <th>Department</th>
            <th>Section</th>
            <th>Contact</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($teachers)): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">No teachers found.</td></tr>
          <?php else: ?>
          <?php foreach ($teachers as $t): ?>
          <tr class="animate__animated animate__fadeIn">
            <td>
              <div class="d-flex align-items-center gap-2">
                <?php if ($t['avatar']): ?>
                  <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($t['avatar']) ?>"
                       style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                <?php else: ?>
                  <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;
                              display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;">
                    <?= strtoupper(substr($t['first_name'], 0, 1) . substr($t['last_name'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <div style="font-weight:600;"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></div>
                  <div style="font-size:.75rem;color:#888;"><?= htmlspecialchars($t['qualification'] ?? '—') ?></div>
                </div>
              </div>
            </td>
            <td><code><?= htmlspecialchars($t['employee_id']) ?></code></td>
            <td><?= htmlspecialchars($t['department'] ?? '—') ?></td>
            <td>
              <span class="badge" style="background:var(--primary-light);color:var(--primary);">
                <?= htmlspecialchars($t['section_name'] ?? 'All') ?>
              </span>
            </td>
            <td>
              <div style="font-size:.82rem;"><?= htmlspecialchars($t['email']) ?></div>
              <div style="font-size:.75rem;color:#888;"><?= htmlspecialchars($t['phone'] ?? '') ?></div>
            </td>
            <td>
              <?php if ($t['is_active']): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex gap-1">
                <a href="<?= APP_URL ?>/teachers/<?= $t['id'] ?>/profile"
                   class="btn btn-sm btn-outline-secondary" title="View Profile">
                  <i class="ri-eye-line"></i>
                </a>
                <a href="<?= APP_URL ?>/teachers/<?= $t['id'] ?>/edit"
                   class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="ri-edit-line"></i>
                </a>
                <form id="tog-<?= $t['id'] ?>" method="POST" action="<?= APP_URL ?>/teachers/<?= $t['id'] ?>/toggle" style="display:inline"><?= $this->csrfField() ?>
                <button type="submit" class="btn btn-sm <?= $t['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                        title="<?= $t['is_active'] ? 'Deactivate' : 'Activate' ?>">
                  <i class="ri-toggle-line"></i>
                </button>
                </form>
                <button class="btn btn-sm btn-outline-danger" title="Delete"
                        onclick="confirmDelete(<?= $t['id'] ?>, '<?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>')">
                  <i class="ri-delete-bin-line"></i>
                </button>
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

<!-- Hidden delete forms -->
<?php foreach ($teachers as $t): ?>
<form id="del-<?= $t['id'] ?>" method="POST" action="<?= APP_URL ?>/teachers/<?= $t['id'] ?>/delete" style="display:none;">
        <?= $this->csrfField() ?>
  <input type="hidden" name="_method" value="DELETE">
</form>
<?php endforeach; ?>

<script>
function confirmDelete(id, name) {
  Swal.fire({
    title: 'Delete Teacher?',
    text: `"${name}" will be permanently removed.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--red').trim(),
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete',
  }).then(r => { if (r.isConfirmed) document.getElementById('del-' + id).submit(); });
}
</script>
