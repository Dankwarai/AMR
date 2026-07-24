<?php $tabQS = fn(string $t) => http_build_query(array_filter(['tab' => $t, 'search' => $search !== '' ? $search : null])); ?>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'staff' ? 'active' : '' ?>" href="<?= APP_URL ?>/users?<?= $tabQS('staff') ?>">
      <i class="ri-shield-user-line me-1"></i>Staff <span class="badge bg-light text-dark ms-1"><?= $staffCount ?></span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'students' ? 'active' : '' ?>" href="<?= APP_URL ?>/users?<?= $tabQS('students') ?>">
      <i class="ri-graduation-cap-line me-1"></i>Students <span class="badge bg-light text-dark ms-1"><?= $studentsCount ?></span>
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'parents' ? 'active' : '' ?>" href="<?= APP_URL ?>/users?<?= $tabQS('parents') ?>">
      <i class="ri-parent-line me-1"></i>Parents <span class="badge bg-light text-dark ms-1"><?= $parentsCount ?></span>
    </a>
  </li>
</ul>

<form method="GET" action="<?= APP_URL ?>/users" class="d-flex flex-wrap gap-2 align-items-center mb-3" id="usersFilterForm">
  <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
  <div class="input-group" style="max-width:280px;">
    <span class="input-group-text bg-light border-0"><i class="ri-search-line text-muted"></i></span>
    <input type="text" name="search" class="form-control bg-light border-0" placeholder="Search name or email…" value="<?= htmlspecialchars($search) ?>">
  </div>
  <?php if ($tab === 'students'): ?>
  <select name="class_id" class="form-select" style="max-width:220px;" data-filter-onchange="1">
    <option value="">All Classes</option>
    <?php foreach ($classes as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="year" class="form-select" style="max-width:150px;" data-filter-onchange="1">
    <option value="">All Years</option>
    <?php foreach ($years as $y): ?>
      <option value="<?= (int)$y ?>" <?= $year === (string)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($classId > 0 || $year !== ''): ?>
    <a href="<?= APP_URL ?>/users?<?= $tabQS('students') ?>" class="btn btn-sm btn-outline-secondary">Clear filters</a>
  <?php endif; ?>
  <?php endif; ?>
  <button type="submit" class="btn btn-sm btn-outline-primary"><i class="ri-search-line"></i></button>
</form>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr>
            <th>#</th><th>Name</th><th>Email</th>
            <?php if ($tab === 'students'): ?><th>Class</th><?php endif; ?>
            <th>Primary Role</th><th>Status</th><th>Last Login</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($users)): ?>
          <tr><td colspan="<?= $tab === 'students' ? 8 : 7 ?>" class="text-center py-4 text-muted">No <?= $tab ?> accounts<?= $search !== '' ? ' match "' . htmlspecialchars($search) . '"' : '' ?>.</td></tr>
          <?php endif; ?>
          <?php foreach ($users as $i => $u): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <?php if ($tab === 'students'): ?>
            <td><?= $u['class_name'] ? htmlspecialchars($u['class_name'] . ' ' . $u['class_arm']) : '—' ?></td>
            <?php endif; ?>
            <td>
              <span class="badge" style="background:var(--primary);"><?= ucfirst(str_replace('_', ' ', $u['role_names'] ?? 'User')) ?></span>
            </td>
            <td>
              <span class="badge <?= $u['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td><?= $u['last_login'] ? date('d M Y H:i', strtotime($u['last_login'])) : '—' ?></td>
            <td>
              <button class="btn btn-sm btn-outline-secondary" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)">
                <i class="ri-edit-line"></i>
              </button>
              <form id="del-usr-<?= $u['id'] ?>" method="POST" action="<?= APP_URL ?>/users/<?= $u['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
              <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-usr-<?= $u['id'] ?>'), '<?= htmlspecialchars(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''), ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ============================================================
     CENTRALIZED CREATE MODAL (Dynamic)
============================================================ -->
<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-light">
        <h5 class="modal-title fw-bold">Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/users/store">
        <?= $this->csrfField() ?>
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-bold">Select Role / Position <span class="text-danger">*</span></label>
              <div class="row g-2 p-3 bg-light rounded border">
                <?php foreach ($roles as $r): ?>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input role-radio" type="radio" name="role_id" value="<?= (int)$r['id'] ?>" id="role_<?= $r['id'] ?>" data-fields='<?= htmlspecialchars($r['required_fields'] ?? '[]', ENT_QUOTES) ?>' data-name="<?= strtolower($r['name']) ?>">
                    <label class="form-check-label small" for="role_<?= $r['id'] ?>">
                      <span><?= htmlspecialchars($r['display_name']) ?></span>
                    </label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. John Doe">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required placeholder="name@school.com">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Password</label>
              <input type="password" name="password" class="form-control" placeholder="Default: welcome123">
            </div>

            <!-- Dynamic Fields Container -->
            <div id="dynamicFields" class="row g-3 p-0 m-0">
              <div class="col-md-6 d-none" data-field="section_id" id="cr_section_wrap">
                <label class="form-label fw-bold">Academic Section</label>
                <select name="section_id" class="form-select">
                  <option value="">— Select Section —</option>
                  <?php foreach (\Database::connect()->query("SELECT * FROM sections") as $sec): ?>
                    <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6 d-none" data-field="class_id">
                <label class="form-label fw-bold">Assign Class</label>
                <select name="class_id" class="form-select">
                  <option value="">— Select Class —</option>
                  <?php foreach (\Database::connect()->query("SELECT c.*, s.name as sname FROM classes c JOIN sections s ON s.id=c.section_id") as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['sname'] . ' - ' . $c['name'] . ' ' . $c['arm']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6 d-none" data-field="qualification">
                <label class="form-label fw-bold">Qualification</label>
                <input type="text" name="qualification" class="form-control" placeholder="e.g. B.Ed">
              </div>
              <div class="col-md-6 d-none" data-field="department">
                <label class="form-label fw-bold">Department</label>
                <input type="text" name="department" class="form-control" placeholder="e.g. Sciences">
              </div>
              <div class="col-md-6 d-none" data-field="gender">
                <label class="form-label fw-bold">Gender</label>
                <select name="gender" class="form-select">
                  <option value="">— Select —</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                </select>
              </div>
              <div class="col-md-6 d-none" data-field="dob">
                <label class="form-label fw-bold">Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control">
              </div>
            </div>
            <div class="col-12 d-none mt-3" id="crRoleSectionsWrap">
              <label class="form-label fw-bold">Assign Sections <small class="text-muted">(Select one or more)</small></label>
              <div class="row g-2 p-2 bg-light rounded border">
                <?php foreach (\Database::connect()->query("SELECT * FROM sections") as $sec): ?>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input cr-section-cb" type="checkbox" name="role_sections[]" value="<?= $sec['id'] ?>" id="cr_sec_<?= $sec['id'] ?>">
                    <label class="form-check-label small" for="cr_sec_<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light border-0">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4 fw-bold">Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ============================================================
     EDIT MODAL
============================================================ -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-light">
        <h5 class="modal-title fw-bold">Edit User Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" id="editForm">
        <?= $this->csrfField() ?>
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">Full Name</label>
              <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Email Address</label>
              <input type="email" name="email" id="edit_email" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Academic Section</label>
              <select name="section_id" id="edit_section_id" class="form-select">
                <option value="">— No Section —</option>
                <?php foreach (\Database::connect()->query("SELECT * FROM sections") as $sec): ?>
                  <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Account Status</label>
              <select name="is_active" id="edit_is_active" class="form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Assign Roles <small class="text-muted">(Select at least one)</small></label>
              <div class="row g-2 p-2 bg-light rounded border">
                <?php foreach ($roles as $r): ?>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input edit-role-radio" type="radio" name="role" value="<?= $r['id'] ?>" id="edit_role_<?= $r['id'] ?>" data-role-name="<?= strtolower($r['name']) ?>">
                    <label class="form-check-label small" for="edit_role_<?= $r['id'] ?>"><?= htmlspecialchars($r['display_name']) ?></label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-12 d-none" id="editRoleSectionsWrap">
              <label class="form-label fw-bold mt-2">Assign Sections <small class="text-muted">(Select one or more)</small></label>
              <div class="row g-2 p-2 bg-light rounded border">
                <?php foreach (\Database::connect()->query("SELECT * FROM sections") as $sec): ?>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input edit-section-cb" type="checkbox" name="role_sections[]" value="<?= $sec['id'] ?>" id="edit_sec_<?= $sec['id'] ?>">
                    <label class="form-check-label small" for="edit_sec_<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-12 mt-4 pt-3 border-top">
              <label class="form-label fw-bold text-danger">Reset Password <small class="text-muted">(Optional - leave blank to keep current)</small></label>
              <input type="password" name="password" class="form-control" placeholder="Enter new password to reset">
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4 fw-bold">Save All Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Role-based dynamic form fields in Create Modal (Radio buttons)
document.querySelectorAll('.role-radio').forEach(rb => {
  rb.addEventListener('change', function() {
    const allFields = new Set();
    let isStudent = false;
    let isPrincipal = false;

    if (this.checked) {
      const fields = JSON.parse(this.dataset.fields || '[]');
      fields.forEach(f => allFields.add(f));
      if (this.dataset.name === 'student') isStudent = true;
      if (this.dataset.name === 'principal' || this.dataset.name === 'vice_principal' || this.dataset.name === 'head_master') isPrincipal = true;
      // Auto-default section: Head Master → Primary, Principal → Secondary
      const secSelect = document.querySelector('[data-field="section_id"] select');
      if (this.dataset.name === 'head_master' && secSelect) secSelect.value = '1';
      if (this.dataset.name === 'principal' && secSelect) secSelect.value = '2';
    }

    // Hide all dynamic fields first
    document.querySelectorAll('#dynamicFields [data-field]').forEach(div => {
      div.classList.add('d-none');
    });

    // Show needed ones
    allFields.forEach(f => {
      const div = document.querySelector(`#dynamicFields [data-field="${f}"]`);
      if (div) div.classList.remove('d-none');
    });

    // Special cases: Students and Principals
    if (isStudent) {
      document.querySelector('[data-field="class_id"]')?.classList.remove('d-none');
      document.querySelector('[data-field="section_id"]')?.classList.remove('d-none');
    }
    if (isPrincipal) {
      document.querySelector('[data-field="section_id"]')?.classList.remove('d-none');
    }
    // Show section checkboxes for accountant
    const crSecWrap = document.getElementById('crRoleSectionsWrap');
    if (this.dataset.name === 'accountant') {
      crSecWrap?.classList.remove('d-none');
    } else {
      crSecWrap?.classList.add('d-none');
    }
  });
});

function editUser(u) {
  document.getElementById('edit_name').value  = u.first_name + ' ' + u.last_name;
  document.getElementById('edit_email').value = u.email;
  document.getElementById('edit_is_active').value = u.is_active;
  document.getElementById('edit_section_id').value = u.section_id || '';
  document.getElementById('editForm').action  = '<?= APP_URL ?>/users/' + u.id + '/update';
  
  // Clear all radio buttons and section checkboxes
  document.querySelectorAll('.edit-role-radio').forEach(rb => rb.checked = false);
  document.querySelectorAll('.edit-section-cb').forEach(cb => cb.checked = false);
  document.getElementById('editRoleSectionsWrap').classList.add('d-none');

  // Check assigned role (use first role_id as primary)
  if (u.role_ids) {
    const ids = u.role_ids.split(',');
    if (ids.length) {
      const rb = document.getElementById('edit_role_' + ids[0]);
      if (rb) rb.checked = true;
      showEditRoleSections(rb);
    }
  }

  new bootstrap.Modal(document.getElementById('editModal')).show();
}

function showEditRoleSections(radio) {
  const wrap = document.getElementById('editRoleSectionsWrap');
  if (!radio || !radio.checked) { wrap.classList.add('d-none'); return; }
  if (radio.dataset.roleName === 'accountant') {
    wrap.classList.remove('d-none');
  } else {
    wrap.classList.add('d-none');
  }
}

// Toggle section checkboxes when role radio changes in edit modal
document.querySelectorAll('.edit-role-radio').forEach(rb => {
  rb.addEventListener('change', function() {
    showEditRoleSections(this);
  });
});

// ── Section → Class cascade in Create modal ──────────────────
(function() {
  const secSel   = document.querySelector('[data-field="section_id"] select');
  const clsSel   = document.querySelector('[data-field="class_id"] select');
  if (!secSel || !clsSel) return;

  async function loadClasses(sectionId) {
    const url = `<?= APP_URL ?>/api/classes-by-section` + (sectionId ? `?section_id=${sectionId}` : '');
    try {
      const res  = await fetch(url);
      const list = await res.json();
      clsSel.innerHTML = '<option value="">— Select Class —</option>';
      list.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = `${c.section_name} — ${c.name} ${c.arm || ''}`;
        clsSel.appendChild(opt);
      });
    } catch(e) {}
  }

  secSel.addEventListener('change', () => loadClasses(secSel.value));
})();

// Auto-open create modal if ?add=role is present
window.addEventListener('DOMContentLoaded', () => {
  const urlParams = new URLSearchParams(window.location.search);
  const addRole = urlParams.get('add');
  if (addRole) {
    const select = document.getElementById('roleSelect');
    if (select) {
      for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].text.toLowerCase().includes(addRole.toLowerCase())) {
          select.selectedIndex = i;
          select.dispatchEvent(new Event('change'));
          break;
        }
      }
    }
    new bootstrap.Modal(document.getElementById('createModal')).show();
  }
});
</script>
