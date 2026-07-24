<?php $isEdit = isset($student); ?>

<?= $this->breadcrumbs(['Home' => '/dashboard', 'Students' => '/students', ($isEdit ? 'Edit Student' : 'Add Student') => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start fade-in-section visible">
  <div>
    <h4><i class="ri-<?= $isEdit ? 'edit' : 'user-add' ?>-line me-2" style="color:var(--primary)"></i>
      <?= $isEdit ? 'Edit Student' : 'Admit New Student' ?>
    </h4>
    <p><?= $isEdit ? 'Update student information' : 'Register a new student into the system' ?></p>
  </div>
  <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary">
    <i class="ri-arrow-left-line me-1"></i> Back
  </a>
</div>

<div class="card fade-in-section">
  <div class="card-body">
    <form method="POST"
          action="<?= $isEdit ? APP_URL . '/students/' . $student['id'] . '/update' : APP_URL . '/students/store' ?>"
          enctype="multipart/form-data">
        <?= $this->csrfField() ?>

      <!-- Avatar -->
      <div class="text-center mb-4">
        <div id="avatarPreview" style="width:90px;height:90px;border-radius:50%;margin:0 auto 10px;
             background:var(--maroon);display:flex;align-items:center;justify-content:center;
             overflow:hidden;cursor:pointer;border:3px solid rgba(128,0,0,.3);">
          <?php if ($isEdit && $student['avatar']): ?>
            <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($student['avatar']) ?>"
                 style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
            <i class="ri-user-line" style="font-size:2.2rem;color:#fff;"></i>
          <?php endif; ?>
        </div>
        <label for="avatar" style="font-size:.8rem;color:var(--primary);cursor:pointer;">
          <i class="ri-camera-line me-1"></i>Upload Photo
        </label>
        <input type="file" name="avatar" id="avatar" accept="image/*" class="d-none">
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">First Name <span class="text-danger">*</span></label>
          <input type="text" name="first_name" class="form-control"
                 value="<?= htmlspecialchars($student['first_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control"
                 value="<?= htmlspecialchars($student['last_name'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Email <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($student['email'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control"
                 value="<?= htmlspecialchars($student['phone'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Section <span class="text-danger">*</span></label>
          <select name="section_id" id="sectionSelect" class="form-select" required>
            <option value="">— Select Section —</option>
            <?php foreach ($sections as $sec): ?>
              <option value="<?= $sec['id'] ?>"
                <?= ($student['section_id'] ?? '') == $sec['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($sec['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Class <span class="text-danger">*</span></label>
          <select name="class_id" id="classSelect" class="form-select" required>
            <option value="">— Select Class —</option>
            <?php foreach ($classes as $cls): ?>
              <option value="<?= $cls['id'] ?>"
                      data-section="<?= $cls['section_id'] ?>"
                <?= ($student['class_id'] ?? '') == $cls['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cls['name'] . ' ' . $cls['arm']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="date_of_birth" class="form-control"
                 value="<?= htmlspecialchars($student['date_of_birth'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">— Select —</option>
            <option value="male"   <?= ($student['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= ($student['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
            <option value="other"  <?= ($student['gender'] ?? '') === 'other'  ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= $isEdit ? 'New Password' : 'Password' ?></label>
          <input type="password" name="password" class="form-control"
                 placeholder="<?= $isEdit ? 'Leave blank to keep current' : 'Default: Student ID' ?>">
        </div>

        <div class="col-12">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($student['address'] ?? '') ?></textarea>
        </div>

        <?php if ($isEdit): ?>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="is_active" class="form-select">
            <option value="1" <?= $student['is_active'] ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= !$student['is_active'] ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <?php if (!$isEdit): ?>
      <hr class="my-4">
      <div class="mb-2">
        <h6 class="mb-1"><i class="ri-parent-line me-2" style="color:var(--maroon)"></i>Parent / Guardian</h6>
        <p class="text-muted small mb-3">
          Optional here, but without it this student can't be reached by fee reminders or a phone call.
          You can always add one later from the student's profile.
        </p>
      </div>
      <ul class="nav nav-pills mb-3" role="tablist">
        <li class="nav-item"><button type="button" class="nav-link active" data-parent-mode="none">Skip for now</button></li>
        <li class="nav-item"><button type="button" class="nav-link" data-parent-mode="existing">Link Existing Parent</button></li>
        <li class="nav-item"><button type="button" class="nav-link" data-parent-mode="new">Add New Parent</button></li>
      </ul>
      <input type="hidden" name="parent_mode" id="parentMode" value="none">

      <div id="parentExistingPane" class="d-none mb-3" style="position:relative;">
        <label class="form-label">Search by name, email or phone</label>
        <input type="text" id="parentSearch" class="form-control" placeholder="Start typing…" autocomplete="off">
        <input type="hidden" name="parent_user_id" id="parentUserId">
        <div id="parentDropdown" class="list-group mt-1" style="display:none;position:absolute;z-index:9999;width:100%;"></div>
        <p class="text-muted small mt-2 mb-0" id="parentSelectedName"></p>
      </div>

      <div id="parentNewPane" class="d-none">
        <div class="row g-3 mb-1">
          <div class="col-md-6">
            <label class="form-label">Parent First Name</label>
            <input type="text" name="parent_first_name" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Parent Last Name</label>
            <input type="text" name="parent_last_name" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Parent Email</label>
            <input type="email" name="parent_email" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Parent Phone</label>
            <input type="text" name="parent_phone" class="form-control">
          </div>
        </div>
      </div>

      <div id="parentRelationPane" class="d-none mt-1" style="max-width:260px;">
        <label class="form-label">Relation</label>
        <select name="parent_relation" class="form-select">
          <option value="Parent">Parent</option>
          <option value="Mother">Mother</option>
          <option value="Father">Father</option>
          <option value="Guardian">Guardian</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <?php endif; ?>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-primary-custom">
          <i class="ri-save-line me-1"></i><?= $isEdit ? 'Update Student' : 'Admit Student' ?>
        </button>
        <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
// Avatar preview
document.getElementById('avatar').addEventListener('change', function() {
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('avatarPreview').innerHTML =
      `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
  };
  reader.readAsDataURL(this.files[0]);
});

// Section → Class cascade (replaces broken option-hide which doesn't work in Firefox)
const sectionSel = document.getElementById('sectionSelect');
const classSel   = document.getElementById('classSelect');

async function loadClassOptions(sectionId, selectedClassId) {
  const url = `<?= APP_URL ?>/api/classes-by-section` + (sectionId ? `?section_id=${sectionId}` : '');
  try {
    const res  = await fetch(url);
    const list = await res.json();
    classSel.innerHTML = '<option value="">— Select Class —</option>';
    list.forEach(c => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = `${c.name} ${c.arm || ''}`.trim();
      if (selectedClassId && String(c.id) === String(selectedClassId)) opt.selected = true;
      classSel.appendChild(opt);
    });
  } catch(e) { console.warn('Class load error:', e); }
}

sectionSel.addEventListener('change', () => loadClassOptions(sectionSel.value, null));

// On edit: pre-populate classes for the existing section
<?php if ($isEdit && !empty($student['section_id'])): ?>
loadClassOptions(<?= (int)$student['section_id'] ?>, <?= (int)($student['class_id'] ?? 0) ?>);
<?php endif; ?>

<?php if (!$isEdit): ?>
// Parent / Guardian mode toggle
document.querySelectorAll('[data-parent-mode]').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('[data-parent-mode]').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    const mode = this.dataset.parentMode;
    document.getElementById('parentMode').value = mode;
    document.getElementById('parentExistingPane').classList.toggle('d-none', mode !== 'existing');
    document.getElementById('parentNewPane').classList.toggle('d-none', mode !== 'new');
    document.getElementById('parentRelationPane').classList.toggle('d-none', mode === 'none');
  });
});

let parentSearchTimer;
document.getElementById('parentSearch').addEventListener('input', function() {
  clearTimeout(parentSearchTimer);
  document.getElementById('parentUserId').value = '';
  const q = this.value.trim();
  if (q.length < 2) { document.getElementById('parentDropdown').style.display = 'none'; return; }
  parentSearchTimer = setTimeout(() => {
    fetch(`<?= APP_URL ?>/api/search-parents?q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => {
        const dd = document.getElementById('parentDropdown');
        if (!data.length) { dd.style.display = 'none'; return; }
        dd.innerHTML = data.map(p =>
          `<button type="button" class="list-group-item list-group-item-action" onclick="selectExistingParent(${p.id},'${p.name.replace(/'/g,"\\'")}','${(p.email||'').replace(/'/g,"\\'")}')">
            ${p.name} <small class="text-muted">${p.email || p.phone || ''}</small>
          </button>`
        ).join('');
        dd.style.display = 'block';
      });
  }, 300);
});

function selectExistingParent(id, name, email) {
  document.getElementById('parentUserId').value = id;
  document.getElementById('parentSearch').value = name;
  document.getElementById('parentSelectedName').textContent = `Selected: ${name}${email ? ' (' + email + ')' : ''}`;
  document.getElementById('parentDropdown').style.display = 'none';
}
<?php endif; ?>
</script>
