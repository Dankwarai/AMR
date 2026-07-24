<?= $this->breadcrumbs(['Home' => '/dashboard', 'Teachers' => '/teachers', $teacher['first_name'].' '.$teacher['last_name'] => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-user-star-line me-2" style="color:var(--primary)"></i>Teacher Profile</h4>
    <p>Full profile and assigned subjects</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/teachers/<?= $teacher['id'] ?>/edit" class="btn-primary-custom">
      <i class="ri-edit-line me-1"></i> Edit
    </a>
    <a href="<?= APP_URL ?>/teachers" class="btn btn-outline-secondary">
      <i class="ri-arrow-left-line me-1"></i> Back
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Profile card -->
  <div class="col-lg-4">
    <div class="card text-center p-4 animate__animated animate__fadeInLeft">
      <div style="margin: 0 auto 16px;">
        <?php if ($teacher['avatar']): ?>
          <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($teacher['avatar']) ?>"
               style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid var(--primary);">
        <?php else: ?>
          <div style="width:100px;height:100px;border-radius:50%;background:var(--primary);color:#fff;
                      display:flex;align-items:center;justify-content:center;font-size:2.2rem;font-weight:700;
                      margin:0 auto;border:4px solid color-mix(in srgb, var(--primary) 30%, transparent);">
            <?= strtoupper(substr($teacher['first_name'], 0, 1) . substr($teacher['last_name'], 0, 1)) ?>
          </div>
        <?php endif; ?>
      </div>

      <h5 class="mb-1"><?= htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) ?></h5>
      <p class="text-muted mb-2" style="font-size:.85rem;"><?= htmlspecialchars($teacher['qualification'] ?? '') ?></p>

      <span class="badge mb-3 <?= $teacher['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
        <?= $teacher['is_active'] ? 'Active' : 'Inactive' ?>
      </span>

      <div class="text-start" style="font-size:.875rem;">
        <div class="d-flex gap-2 mb-2">
          <i class="ri-id-card-line" style="color:var(--primary);width:20px;"></i>
          <span><strong>ID:</strong> <?= htmlspecialchars($teacher['employee_id']) ?></span>
        </div>
        <div class="d-flex gap-2 mb-2">
          <i class="ri-mail-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($teacher['email']) ?></span>
        </div>
        <div class="d-flex gap-2 mb-2">
          <i class="ri-phone-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($teacher['phone'] ?? '—') ?></span>
        </div>
        <div class="d-flex gap-2 mb-2">
          <i class="ri-building-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($teacher['department'] ?? '—') ?></span>
        </div>
        <div class="d-flex gap-2 mb-2">
          <i class="ri-school-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($teacher['section_name'] ?? 'All Sections') ?></span>
        </div>
        <div class="d-flex gap-2">
          <i class="ri-calendar-line" style="color:var(--primary);width:20px;"></i>
          <span>Joined <?= date('d M Y', strtotime($teacher['created_at'])) ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Assigned subjects -->
  <div class="col-lg-8">
    <div class="card animate__animated animate__fadeInRight">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-book-open-line me-2" style="color:var(--primary)"></i>Assigned Classes & Subjects</span>
        <span class="badge" style="background:var(--primary);"><?= count($subjects) ?></span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($subjects)): ?>
          <p class="text-center text-muted py-4">No subjects assigned yet.</p>
        <?php else: ?>
        <table class="table table-custom mb-0">
          <thead><tr><th>Class</th><th>Subject</th></tr></thead>
          <tbody>
            <?php foreach ($subjects as $s): ?>
            <tr>
              <td>
                <span class="badge" style="background:var(--primary-light);color:var(--primary);">
                  <?= htmlspecialchars($s['class_name']) ?>
                </span>
              </td>
              <td><?= htmlspecialchars($s['subject_name']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

    <!-- Quick stats -->
    <div class="row g-3 mt-1">
      <div class="col-sm-4">
        <div class="stat-card">
          <div class="stat-icon green"><i class="ri-book-open-line"></i></div>
          <div>
            <div class="stat-value" data-count="<?= count($subjects) ?>"><?= count($subjects) ?></div>
            <div class="stat-label">Subjects</div>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="stat-card">
          <div class="stat-icon maroon"><i class="ri-building-line"></i></div>
          <div>
            <div class="stat-value" data-count="<?= count(array_unique(array_column($subjects, 'class_name'))) ?>">
              <?= count(array_unique(array_column($subjects, 'class_name'))) ?>
            </div>
            <div class="stat-label">Classes</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
