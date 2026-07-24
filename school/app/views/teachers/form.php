<?php $isEdit = isset($teacher); ?>

<?= $this->breadcrumbs(['Home' => '/dashboard', 'Teachers' => '/teachers', ($isEdit ? 'Edit Teacher' : 'Register Teacher') => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4>
      <i class="ri-<?= $isEdit ? 'edit' : 'user-add' ?>-line me-2" style="color:var(--primary)"></i>
      <?= $isEdit ? 'Edit Teacher' : 'Register New Teacher' ?>
    </h4>
    <p><?= $isEdit ? 'Update staff information and credentials' : 'Add a new teaching staff member to the system' ?></p>
  </div>
  <a href="<?= APP_URL ?>/teachers" class="btn btn-outline-secondary">
    <i class="ri-arrow-left-line me-1"></i> Back to Teachers
  </a>
</div>

<form method="POST"
      action="<?= $isEdit ? APP_URL . '/teachers/' . $teacher['id'] . '/update' : APP_URL . '/teachers/store' ?>"
      enctype="multipart/form-data"
      id="teacherForm">
        <?= $this->csrfField() ?>

  <div class="row g-4">

    <!-- LEFT: Avatar + Quick Info -->
    <div class="col-lg-3">
      <div class="card h-100">
        <div class="card-body text-center py-4">
          <!-- Avatar Upload -->
          <div id="avatarPreview" onclick="document.getElementById('avatarInput').click()"
               style="width:110px;height:110px;border-radius:50%;margin:0 auto 12px;
                      background:var(--primary);display:flex;align-items:center;justify-content:center;
                      overflow:hidden;cursor:pointer;border:3px solid color-mix(in srgb, var(--primary) 25%, transparent);
                      transition:opacity .2s;"
               onmouseover="this.style.opacity='.8'" onmouseout="this.style.opacity='1'">
            <?php if ($isEdit && !empty($teacher['avatar'])): ?>
              <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($teacher['avatar']) ?>"
                   style="width:100%;height:100%;object-fit:cover;" id="avatarImg">
            <?php else: ?>
              <i class="ri-user-line" style="font-size:2.8rem;color:#fff;" id="avatarIcon"></i>
            <?php endif; ?>
          </div>
          <input type="file" name="avatar" id="avatarInput" accept="image/*" class="d-none">
          <div style="font-size:.78rem;color:var(--primary);cursor:pointer;font-weight:500;"
               onclick="document.getElementById('avatarInput').click()">
            <i class="ri-camera-line me-1"></i>Upload Photo
          </div>
          <div style="font-size:.7rem;color:#aaa;margin-top:4px;">JPG, PNG or WebP · Max 2MB</div>

          <hr class="my-3">

          <!-- Employee ID -->
          <div class="text-start">
            <label class="form-label" style="font-size:.78rem;font-weight:600;color:#666;">EMPLOYEE ID</label>
            <input type="text" name="employee_id" class="form-control form-control-sm text-center fw-bold"
                   value="<?= htmlspecialchars($teacher['employee_id'] ?? '') ?>"
                   placeholder="Auto-generated"
                   style="letter-spacing:1px;font-family:monospace;">
            <div style="font-size:.68rem;color:#aaa;margin-top:3px;">Leave blank to auto-generate</div>
          </div>

          <hr class="my-3">

          <!-- Status (edit only) -->
          <?php if ($isEdit): ?>
          <div class="text-start">
            <label class="form-label" style="font-size:.78rem;font-weight:600;color:#666;">STATUS</label>
            <select name="is_active" class="form-select form-select-sm">
              <option value="1" <?= ($teacher['is_active'] ?? 1) ? 'selected' : '' ?>>✅ Active</option>
              <option value="0" <?= !($teacher['is_active'] ?? 1) ? 'selected' : '' ?>>⛔ Inactive</option>
            </select>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- RIGHT: Form Sections -->
    <div class="col-lg-9">

      <!-- ── PERSONAL INFORMATION ─────────────────────────── -->
      <div class="card mb-4">
        <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
          <i class="ri-user-line me-2"></i><strong>Personal Information</strong>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">First Name <span class="text-danger">*</span></label>
              <input type="text" name="first_name" class="form-control"
                     value="<?= htmlspecialchars($teacher['first_name'] ?? '') ?>"
                     placeholder="e.g. Abubakar" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Last Name <span class="text-danger">*</span></label>
              <input type="text" name="last_name" class="form-control"
                     value="<?= htmlspecialchars($teacher['last_name'] ?? '') ?>"
                     placeholder="e.g. Muhammad" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Gender</label>
              <select name="gender" class="form-select">
                <option value="">— Select —</option>
                <option value="male"   <?= ($teacher['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= ($teacher['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                <option value="other"  <?= ($teacher['gender'] ?? '') === 'other'  ? 'selected' : '' ?>>Other</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Date of Birth</label>
              <input type="date" name="date_of_birth" class="form-control"
                     value="<?= htmlspecialchars($teacher['date_of_birth'] ?? '') ?>"
                     max="<?= date('Y-m-d', strtotime('-18 years')) ?>">
            </div>
          </div>
        </div>
      </div>

      <!-- ── CONTACT & ACCESS ────────────────────────────── -->
      <div class="card mb-4">
        <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
          <i class="ri-contacts-line me-2"></i><strong>Contact & Account Access</strong>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Email Address <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="ri-mail-line"></i></span>
                <input type="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($teacher['email'] ?? '') ?>"
                       placeholder="teacher@school.edu" required>
              </div>
              <?php if ($isEdit): ?>
              <div style="font-size:.7rem;color:#aaa;margin-top:3px;"><i class="ri-information-line"></i> Changing email updates login credentials</div>
              <?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number</label>
              <div class="input-group">
                <span class="input-group-text"><i class="ri-phone-line"></i></span>
                <input type="text" name="phone" class="form-control"
                       value="<?= htmlspecialchars($teacher['phone'] ?? '') ?>"
                       placeholder="+234 800 000 0000">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">
                <?= $isEdit ? 'New Password' : 'Password' ?>
                <?= $isEdit ? '<small class="text-muted">(optional)</small>' : '<span class="text-danger">*</span>' ?>
              </label>
              <div class="input-group">
                <span class="input-group-text"><i class="ri-lock-line"></i></span>
                <input type="password" name="password" id="pwd" class="form-control"
                       placeholder="<?= $isEdit ? 'Leave blank to keep current password' : 'Min 8 characters' ?>"
                       <?= $isEdit ? '' : 'required minlength="8"' ?>>
                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd()" tabindex="-1">
                  <i class="ri-eye-line" id="eyeIcon"></i>
                </button>
              </div>
            </div>
            <?php if (!$isEdit): ?>
            <div class="col-md-6">
              <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="ri-lock-2-line"></i></span>
                <input type="password" name="password_confirm" id="pwd2" class="form-control"
                       placeholder="Re-enter password" required>
              </div>
              <div id="pwdMatch" style="font-size:.72rem;margin-top:3px;"></div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- ── PROFESSIONAL DETAILS ───────────────────────── -->
      <div class="card mb-4">
        <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
          <i class="ri-graduation-cap-line me-2"></i><strong>Professional Details</strong>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <input type="text" name="department" class="form-control"
                     value="<?= htmlspecialchars($teacher['department'] ?? '') ?>"
                     placeholder="e.g. Sciences, Languages, Mathematics">
            </div>
            <div class="col-md-6">
              <label class="form-label">Qualification</label>
              <input type="text" name="qualification" class="form-control"
                     value="<?= htmlspecialchars($teacher['qualification'] ?? '') ?>"
                     placeholder="e.g. B.Ed, M.Sc, PGDE">
            </div>
            <div class="col-md-6">
              <label class="form-label">Certificate (PDF, JPG, PNG)</label>
              <input type="file" name="certificate" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
              <?php if ($isEdit && !empty($teacher['certificate_file'])): ?>
                <div class="mt-1">
                  <a href="<?= APP_URL ?>/public/uploads/<?= htmlspecialchars($teacher['certificate_file']) ?>" target="_blank" class="small">
                    <i class="ri-file-line me-1"></i> View current certificate
                  </a>
                </div>
              <?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label">Section Assignment</label>
              <select name="section_id" class="form-select" required>
                <option value="">— Select Section —</option>
                <?php foreach ($sections as $sec): ?>
                  <option value="<?= $sec['id'] ?>"
                    <?= ($teacher['section_id'] ?? '') == $sec['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sec['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div style="font-size:.7rem;color:#aaa;margin-top:3px;">Determines which classes this teacher can be assigned to</div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── BANK DETAILS ────────────────────────── -->
      <div class="card mb-4">
        <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
          <i class="ri-bank-line me-2"></i><strong>Bank Details (for Payroll)</strong>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Bank Name</label>
              <input type="text" name="bank_name" class="form-control"
                     value="<?= htmlspecialchars($teacher['bank_name'] ?? '') ?>"
                     placeholder="e.g. GTBank">
            </div>
            <div class="col-md-4">
              <label class="form-label">Account Number</label>
              <input type="text" name="account_number" class="form-control"
                     value="<?= htmlspecialchars($teacher['account_number'] ?? '') ?>"
                     placeholder="10-digit number" maxlength="10" pattern="\d{10}">
            </div>
            <div class="col-md-4">
              <label class="form-label">Account Name</label>
              <input type="text" name="account_name" class="form-control"
                     value="<?= htmlspecialchars($teacher['account_name'] ?? '') ?>"
                     placeholder="e.g. Abubakar Muhammad">
            </div>
          </div>
        </div>
      </div>

      <!-- ── ACTIONS ─────────────────────────────────────── -->
      <div class="d-flex gap-3 justify-content-end">
        <a href="<?= APP_URL ?>/teachers" class="btn btn-outline-secondary px-4">
          <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button type="submit" class="btn-primary-custom px-5" id="submitBtn">
          <i class="ri-save-line me-1"></i><?= $isEdit ? 'Update Teacher' : 'Register Teacher' ?>
        </button>
      </div>

    </div><!-- /col-lg-9 -->
  </div><!-- /row -->
</form>

<script>
// Avatar preview
document.getElementById('avatarInput').addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('avatarPreview').innerHTML =
      `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
  };
  reader.readAsDataURL(file);
});

// Toggle password visibility
function togglePwd() {
  const pwd  = document.getElementById('pwd');
  const icon = document.getElementById('eyeIcon');
  pwd.type   = pwd.type === 'password' ? 'text' : 'password';
  icon.className = pwd.type === 'password' ? 'ri-eye-line' : 'ri-eye-off-line';
}

<?php if (!$isEdit): ?>
// Password match indicator
const pwd  = document.getElementById('pwd');
const pwd2 = document.getElementById('pwd2');
const info = document.getElementById('pwdMatch');
function checkMatch() {
  if (!pwd2.value) { info.textContent = ''; return; }
  if (pwd.value === pwd2.value) {
    info.innerHTML = '<span style="color:var(--primary)"><i class="ri-check-line"></i> Passwords match</span>';
  } else {
    info.innerHTML = '<span style="color:var(--red)"><i class="ri-close-line"></i> Passwords do not match</span>';
  }
}
pwd.addEventListener('input', checkMatch);
pwd2.addEventListener('input', checkMatch);

// Prevent submit if passwords don't match
document.getElementById('teacherForm').addEventListener('submit', function (e) {
  if (pwd.value !== pwd2.value) {
    e.preventDefault();
    info.innerHTML = '<span style="color:var(--red)"><i class="ri-close-line"></i> Passwords do not match</span>';
    pwd2.focus();
  }
});
<?php endif; ?>
</script>
