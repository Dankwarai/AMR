<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-building-line me-2" style="color:var(--primary)"></i>Classes & Subjects</h4>
    <p>Manage classes, arms, class masters and subject assignments</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#classModal" onclick="resetClassModal()">
    <i class="ri-add-line me-1"></i> Add Class
  </button>
</div>

<!-- Stats -->
<?php
$totalClasses   = count($classes);
$withMaster     = count(array_filter($classes, fn($c) => !empty($c['class_master_id'])));
$withSubjects   = count(array_filter($classes, fn($c) => ($c['subject_count'] ?? 0) > 0));
?>
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-building-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= $totalClasses ?>"><?= $totalClasses ?></div>
        <div class="stat-label">Total Classes</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-user-star-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= $withMaster ?>"><?= $withMaster ?></div>
        <div class="stat-label">With Class Master</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-book-open-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= $withSubjects ?>"><?= $withSubjects ?></div>
        <div class="stat-label">Have Subjects</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr>
            <th>Class</th>
            <th>Arm</th>
            <th>Section</th>
            <th>Class Master</th>
            <th class="text-center">Students</th>
            <th class="text-center">Subjects</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($classes)): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">No classes yet. Create one above.</td></tr>
          <?php else: ?>
          <?php foreach ($classes as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
            <td>
              <span class="badge" style="background:color-mix(in srgb, var(--primary) 10%, transparent);color:var(--primary);font-size:.78rem;">
                <?= htmlspecialchars($c['arm']) ?>
              </span>
            </td>
            <td>
              <span class="badge" style="background:var(--primary-light);color:var(--primary);">
                <?= htmlspecialchars($c['section_name']) ?>
              </span>
            </td>
            <td>
              <?php if (!empty($c['class_master_name'])): ?>
                <span class="badge" style="background:rgba(128,0,0,.1);color:var(--maroon);">
                  <i class="ri-user-star-line me-1"></i><?= htmlspecialchars($c['class_master_name']) ?>
                </span>
              <?php else: ?>
                <span class="text-muted" style="font-size:.8rem;">— Not assigned</span>
              <?php endif; ?>
            </td>
            <td class="text-center"><?= $c['student_count'] ?></td>
            <td class="text-center">
              <?php $sc = $c['subject_count'] ?? 0; ?>
              <span class="badge <?= $sc > 0 ? 'bg-success' : 'bg-secondary' ?>">
                <?= $sc ?> subject<?= $sc != 1 ? 's' : '' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-primary" title="Edit Class"
                        onclick="editClass(<?= $c['id'] ?>, '<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($c['arm'], ENT_QUOTES) ?>', <?= $c['section_id'] ?>, <?= $c['class_master_id'] ?? 'null' ?>)">
                  <i class="ri-edit-line"></i>
                </button>
                <button class="btn btn-sm btn-outline-secondary" title="Manage Subjects"
                        onclick="manageSubjects(<?= $c['id'] ?>, '<?= htmlspecialchars($c['section_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($c['name'] . ' ' . $c['arm'], ENT_QUOTES) ?>', <?= $c['section_id'] ?>)">
                  <i class="ri-book-open-line"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" title="Delete Class"
                        onclick="confirmDelete(<?= $c['id'] ?>, '<?= htmlspecialchars($c['name'] . ' ' . $c['arm'], ENT_QUOTES) ?>')">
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
<?php foreach ($classes as $c): ?>
<form id="del-<?= $c['id'] ?>" method="POST" action="<?= APP_URL ?>/classes/<?= $c['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
<?php endforeach; ?>

<!-- ══════════════════════════════════════════════════════════════
     ADD / EDIT CLASS MODAL
══════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="classModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="background:var(--primary);color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title" id="classModalTitle">
          <i class="ri-add-line me-2"></i>Add New Class
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="classForm" method="POST" action="<?= APP_URL ?>/classes/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <input type="hidden" name="_id" id="classId">

          <div class="row g-3">
            <!-- Section -->
            <div class="col-md-6">
              <label class="form-label fw-semibold">Section <span class="text-danger">*</span></label>
              <select name="section_id" id="modalSectionId" class="form-select" required onchange="filterTeachersBySection(this.value)">
                <option value="">— Select Section —</option>
                <?php foreach ($sections as $sec): ?>
                  <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Class Name -->
            <div class="col-md-4">
              <label class="form-label fw-semibold">Class Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="className" class="form-control"
                     placeholder="e.g. SS1, JSS 2, Primary 3" required>
            </div>

            <!-- Arm -->
            <div class="col-md-2">
              <label class="form-label fw-semibold">Arm</label>
              <input type="text" name="arm" id="classArm" class="form-control"
                     placeholder="A" maxlength="5" value="A">
            </div>

            <!-- Class Master -->
            <div class="col-12">
              <label class="form-label fw-semibold">
                Class Master <small class="text-muted fw-normal">(optional — teacher responsible for this class)</small>
              </label>
              <select name="class_master_id" id="classMasterId" class="form-select">
                <option value="">— Select Section first to filter teachers —</option>
              </select>
              <div class="mt-1" style="font-size:.72rem;color:#aaa;">
                <i class="ri-information-line me-1"></i>Only teachers assigned to the selected section are shown.
                <a href="<?= APP_URL ?>/teachers/create" class="ms-1" target="_blank">+ Add new teacher</a>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom" id="classSubmitBtn">
            <i class="ri-save-line me-1"></i>Save Class
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════════
     MANAGE SUBJECTS MODAL
══════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="subjectModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="background:var(--primary);color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title">
          <i class="ri-book-open-line me-2"></i>Subjects — <span id="subjectModalClass"></span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <!-- Assigned subjects list -->
        <div id="subjectList" class="mb-3">
          <div class="text-center text-muted py-3"><i class="ri-loader-4-line"></i> Loading…</div>
        </div>
        <hr>
        <!-- Assign new subject -->
        <div style="font-size:.85rem;font-weight:600;color:#555;margin-bottom:8px;">
          <i class="ri-add-circle-line me-1"></i>Assign New Subject
        </div>
        <form id="assignForm" method="POST">
        <?= $this->csrfField() ?>
          <div class="row g-2 align-items-end">
            <div class="col-md-5">
              <label class="form-label" style="font-size:.78rem;">Subject</label>
              <select name="subject_id" id="subjectSelect" class="form-select" required>
                <option value="">— Select Subject —</option>
                <?php
                // Scope subjects to the logged-in user's section (or all for super_admin)
                $mySid = \middleware\Auth::sectionId();
                $subjectModel = new \models\Subject;
                $allSubjects  = $mySid
                    ? $subjectModel->all("section_id=? OR section_id IS NULL", [$mySid])
                    : $subjectModel->all();
                foreach ($allSubjects as $sub): ?>
                  <option value="<?= $sub['id'] ?>" data-section="<?= $sub['section_id'] ?>">
                    <?= htmlspecialchars($sub['name']) ?>
                    <?= $sub['code'] ? ' (' . htmlspecialchars($sub['code']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label" style="font-size:.78rem;">Assign Teacher <small class="text-muted">(optional)</small></label>
              <select name="teacher_id" id="subjectTeacherId" class="form-select">
                <option value="">— No Teacher —</option>
                <?php
                $allTeachers = \Database::connect()->query(
                    "SELECT u.id AS uid, u.first_name, u.last_name, u.section_id
                     FROM teachers t JOIN users u ON u.id = t.user_id
                     WHERE u.is_active = 1 ORDER BY u.first_name"
                )->fetchAll();
                foreach ($allTeachers as $t): ?>
                  <option value="<?= $t['uid'] ?>" data-section="<?= $t['section_id'] ?>">
                    <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn-primary-custom w-100">
                <i class="ri-add-line me-1"></i>Assign
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
// ── All teachers data (for client-side filtering) ───────────────────────────
const allTeachersData = <?= json_encode(array_map(fn($t) => [
    'id'        => $t['id'],
    'name'      => trim($t['first_name'] . ' ' . $t['last_name']),
    'section_id'=> $t['section_id'],
], $teachers)) ?>;

// ── Filter Class Master dropdown by section ─────────────────────────────────
function filterTeachersBySection(sectionId, selectedId = null) {
  const sel = document.getElementById('classMasterId');
  sel.innerHTML = '<option value="">— No Class Master —</option>';

  const filtered = sectionId
    ? allTeachersData.filter(t => !t.section_id || String(t.section_id) === String(sectionId))
    : allTeachersData;

  if (!filtered.length) {
    sel.innerHTML += '<option disabled>No teachers in this section</option>';
  } else {
    filtered.forEach(t => {
      const opt = document.createElement('option');
      opt.value = t.id;
      opt.textContent = t.name;
      if (selectedId && String(t.id) === String(selectedId)) opt.selected = true;
      sel.appendChild(opt);
    });
  }
}

// ── Add Class Modal ─────────────────────────────────────────────────────────
function resetClassModal() {
  document.getElementById('classModalTitle').innerHTML = '<i class="ri-add-line me-2"></i>Add New Class';
  document.getElementById('classId').value = '';
  document.getElementById('className').value = '';
  document.getElementById('classArm').value = 'A';
  document.getElementById('modalSectionId').value = '';
  document.getElementById('classSubmitBtn').innerHTML = '<i class="ri-save-line me-1"></i>Save Class';
  document.getElementById('classForm').action = '<?= APP_URL ?>/classes/store';
  filterTeachersBySection('');
}

function editClass(id, name, arm, sectionId, classMasterId) {
  document.getElementById('classModalTitle').innerHTML = '<i class="ri-edit-line me-2"></i>Edit Class';
  document.getElementById('classId').value       = id;
  document.getElementById('className').value     = name;
  document.getElementById('classArm').value      = arm;
  document.getElementById('modalSectionId').value = sectionId;
  document.getElementById('classForm').action    = '<?= APP_URL ?>/classes/' + id + '/update';
  document.getElementById('classSubmitBtn').innerHTML = '<i class="ri-save-line me-1"></i>Update Class';

  filterTeachersBySection(sectionId, classMasterId);
  new bootstrap.Modal(document.getElementById('classModal')).show();
}

// ── Manage Subjects Modal ───────────────────────────────────────────────────
let currentClassSectionId = null;

function manageSubjects(classId, sectionName, className, sectionId) {
  currentClassSectionId = sectionId;
  document.getElementById('subjectModalClass').textContent = sectionName + ' — ' + className;
  document.getElementById('assignForm').action = '<?= APP_URL ?>/classes/' + classId + '/assign-subject';

  // Filter subjects by section
  document.querySelectorAll('#subjectSelect option').forEach(opt => {
    if (!opt.value) { opt.hidden = false; return; }
    opt.hidden = opt.dataset.section && opt.dataset.section !== String(sectionId);
  });

  // Filter teachers by section
  document.querySelectorAll('#subjectTeacherId option').forEach(opt => {
    if (!opt.value) { opt.hidden = false; return; }
    opt.hidden = opt.dataset.section && opt.dataset.section !== String(sectionId);
  });

  // Load existing subjects
  const el = document.getElementById('subjectList');
  el.innerHTML = '<div class="text-center text-muted py-3"><i class="ri-loader-4-line ri-spin"></i> Loading…</div>';

  fetch('<?= APP_URL ?>/api/class-subjects/' + classId)
    .then(r => r.json())
    .then(data => {
      if (!data.length) {
        el.innerHTML = '<div class="text-muted text-center py-3"><i class="ri-book-open-line" style="font-size:1.5rem;opacity:.3;"></i><p class="mt-1 mb-0">No subjects assigned yet.</p></div>';
        return;
      }
      el.innerHTML =
        '<table class="table table-sm mb-0">' +
        '<thead><tr><th>Subject</th><th>Teacher Assigned</th><th></th></tr></thead><tbody>' +
        data.map(s => `
          <tr>
            <td>
              <strong>${s.subject_name}</strong>
              ${s.code ? '<small class="text-muted"> · ' + s.code + '</small>' : ''}
            </td>
            <td>
              ${s.first_name
                ? '<span class="badge" style="background:var(--primary-light);color:var(--primary);">' +
                  '<i class="ri-user-line me-1"></i>' + s.first_name + ' ' + s.last_name + '</span>'
                : '<span class="text-muted" style="font-size:.8rem;">— Unassigned</span>'}
            </td>
            <td class="text-end">
              <a href="#"
                 class="btn btn-sm btn-outline-danger"
                 onclick="confirmDeleteHref('<?= APP_URL ?>/classes/' + classId + '/remove-subject/' + s.subject_id, 'Subject'); return false;">
                <i class="ri-delete-bin-line"></i>
              </a>
            </td>
          </tr>`).join('') +
        '</tbody></table>';
    })
    .catch(() => {
      el.innerHTML = '<div class="text-danger text-center py-2">Failed to load subjects.</div>';
    });

  new bootstrap.Modal(document.getElementById('subjectModal')).show();
}

// ── Delete confirmation ─────────────────────────────────────────────────────
function confirmDelete(id, name) {
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Delete Class?',
      text: `"${name}" and all related data will be removed.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--red').trim() || '#dc2626',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, delete',
    }).then(r => { if (r.isConfirmed) document.getElementById('del-' + id).submit(); });
  } else {
    if (confirm(`Delete "${name}"?`)) document.getElementById('del-' + id).submit();
  }
}
</script>
