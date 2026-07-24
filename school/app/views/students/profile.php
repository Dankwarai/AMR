<?= $this->breadcrumbs(['Home' => '/dashboard', 'Students' => '/students', $student['first_name'].' '.$student['last_name'] => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-user-line me-2" style="color:var(--primary)"></i>Student Profile</h4>
    <p>Full student record, parents and recent results</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/students/<?= $student['id'] ?>/id-card" target="_blank" class="btn btn-outline-secondary">
      <i class="ri-id-card-line me-1"></i> ID Card
    </a>
    <a href="<?= APP_URL ?>/students/<?= $student['id'] ?>/exam-card" target="_blank" class="btn btn-outline-secondary">
      <i class="ri-file-text-line me-1"></i> Exam Card
    </a>
    <?php if (\middleware\Auth::hasAnyRole('super_admin','principal','vice_principal','admin','class_teacher') || \middleware\Auth::isClassMaster()): ?>
    <a href="<?= APP_URL ?>/students/<?= $student['id'] ?>/edit" class="btn-primary-custom">
      <i class="ri-edit-line me-1"></i> Edit
    </a>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary">
      <i class="ri-arrow-left-line me-1"></i> Back
    </a>
  </div>
</div>


<div class="row g-4">
  <!-- Left: profile card -->
  <div class="col-lg-4">
    <div class="card text-center p-4 animate__animated animate__fadeInLeft">
      <div style="margin:0 auto 16px;">
        <?php if ($student['avatar']): ?>
          <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($student['avatar']) ?>"
               style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid var(--maroon);">
        <?php else: ?>
          <div style="width:100px;height:100px;border-radius:50%;background:var(--maroon);color:#fff;
                      display:flex;align-items:center;justify-content:center;font-size:2.2rem;font-weight:700;
                      margin:0 auto;border:4px solid rgba(128,0,0,.3);">
            <?= strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)) ?>
          </div>
        <?php endif; ?>
      </div>

      <h5 class="mb-1"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h5>
      <code class="mb-2 d-block" style="font-size:.85rem;"><?= htmlspecialchars($student['student_id']) ?></code>
      <span class="badge mb-3 <?= $student['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
        <?= $student['is_active'] ? 'Active' : 'Inactive' ?>
      </span>

      <div class="text-start" style="font-size:.875rem;">
        <div class="d-flex gap-2 mb-2"><i class="ri-building-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($student['class_name']) ?></span></div>
        <div class="d-flex gap-2 mb-2"><i class="ri-school-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($student['section_name']) ?></span></div>
        <div class="d-flex gap-2 mb-2"><i class="ri-user-line" style="color:var(--primary);width:20px;"></i>
          <span><?= ucfirst($student['gender'] ?? '—') ?></span></div>
        <div class="d-flex gap-2 mb-2"><i class="ri-cake-line" style="color:var(--primary);width:20px;"></i>
          <span><?= $student['date_of_birth'] ? date('d M Y', strtotime($student['date_of_birth'])) : '—' ?></span></div>
        <div class="d-flex gap-2 mb-2"><i class="ri-mail-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($student['email']) ?></span></div>
        <div class="d-flex gap-2 mb-2"><i class="ri-phone-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($student['phone'] ?? '—') ?></span></div>
        <div class="d-flex gap-2"><i class="ri-map-pin-line" style="color:var(--primary);width:20px;"></i>
          <span><?= htmlspecialchars($student['address'] ?? '—') ?></span></div>
      </div>
    </div>

    <!-- Parents -->
    <div class="card mt-3 animate__animated animate__fadeInLeft" style="animation-delay:.1s">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-parent-line me-2" style="color:var(--maroon)"></i>Parents / Guardians</span>
        <?php if (\middleware\Auth::hasAnyRole('super_admin','principal','accountant')): ?>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#linkParentModal">
          <i class="ri-add-line me-1"></i>Link
        </button>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($parents)): ?>
          <p class="text-center text-muted py-3" style="font-size:.85rem;">
            No parents linked
            <?php if (\middleware\Auth::hasAnyRole('super_admin','principal','accountant')): ?>
              — this student can't be reached by fee reminders or a phone call.
            <?php endif; ?>
          </p>
        <?php else: ?>
          <?php foreach ($parents as $p): ?>
          <div class="d-flex gap-3 p-3 border-bottom">
            <div style="width:38px;height:38px;border-radius:50%;background:var(--primary);color:#fff;
                        display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
              <?= strtoupper(substr($p['first_name'], 0, 1)) ?>
            </div>
            <div>
              <div style="font-weight:600;font-size:.875rem;"><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></div>
              <div style="font-size:.75rem;color:#888;">
                <?= htmlspecialchars($p['relation'] ?? '') ?>
                <?php if (!empty($p['phone'])): ?> &bull; <?= htmlspecialchars($p['phone']) ?><?php endif; ?>
                <?php if (!empty($p['email'])): ?> &bull; <?= htmlspecialchars($p['email']) ?><?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (\middleware\Auth::hasAnyRole('super_admin','principal','accountant')): ?>
  <!-- Link Guardian Modal -->
  <div class="modal fade" id="linkParentModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content" style="border-radius:14px;border:none;">
        <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
          <h5 class="modal-title"><i class="ri-parent-line me-2"></i>Link Guardian</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="<?= APP_URL ?>/students/<?= $student['id'] ?>/link-parent">
          <?= $this->csrfField() ?>
          <div class="modal-body">
            <ul class="nav nav-pills nav-fill mb-3" role="tablist">
              <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#lpExisting" type="button">Existing Parent</button>
              </li>
              <li class="nav-item">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#lpNew" type="button">Add New Parent</button>
              </li>
            </ul>
            <input type="hidden" name="mode" id="lpMode" value="existing">

            <div class="tab-content">
              <div class="tab-pane fade show active" id="lpExisting">
                <div class="mb-3" style="position:relative;">
                  <label class="form-label">Search by name, email or phone</label>
                  <input type="text" id="lpSearch" class="form-control" placeholder="Start typing…" autocomplete="off">
                  <input type="hidden" name="parent_user_id" id="lpUserId">
                  <div id="lpDropdown" class="list-group mt-1" style="display:none;position:absolute;z-index:9999;width:100%;"></div>
                </div>
                <p class="text-muted small" id="lpSelectedName"></p>
              </div>
              <div class="tab-pane fade" id="lpNew">
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control">
                  </div>
                  <div class="col-6">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control">
                  </div>
                </div>
                <div class="mb-2">
                  <label class="form-label">Email</label>
                  <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-2">
                  <label class="form-label">Phone</label>
                  <input type="text" name="phone" class="form-control">
                </div>
              </div>
            </div>

            <div class="mb-0 mt-2">
              <label class="form-label">Relation</label>
              <select name="relation" class="form-select">
                <option value="Parent">Parent</option>
                <option value="Mother">Mother</option>
                <option value="Father">Father</option>
                <option value="Guardian">Guardian</option>
                <option value="Other">Other</option>
              </select>
            </div>
          </div>
          <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn-primary-custom">Link Guardian</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  document.querySelectorAll('#linkParentModal [data-bs-toggle="pill"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', function() {
      document.getElementById('lpMode').value = this.getAttribute('data-bs-target') === '#lpNew' ? 'new' : 'existing';
    });
  });

  let lpSearchTimer;
  document.getElementById('lpSearch').addEventListener('input', function() {
    clearTimeout(lpSearchTimer);
    document.getElementById('lpUserId').value = '';
    const q = this.value.trim();
    if (q.length < 2) { document.getElementById('lpDropdown').style.display = 'none'; return; }
    lpSearchTimer = setTimeout(() => {
      fetch(`<?= APP_URL ?>/api/search-parents?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
          const dd = document.getElementById('lpDropdown');
          if (!data.length) { dd.style.display = 'none'; return; }
          dd.innerHTML = data.map(p =>
            `<button type="button" class="list-group-item list-group-item-action" onclick="lpSelectParent(${p.id},'${p.name.replace(/'/g,"\\'")}','${(p.email||'').replace(/'/g,"\\'")}')">
              ${p.name} <small class="text-muted">${p.email || p.phone || ''}</small>
            </button>`
          ).join('');
          dd.style.display = 'block';
        });
    }, 300);
  });

  function lpSelectParent(id, name, email) {
    document.getElementById('lpUserId').value = id;
    document.getElementById('lpSearch').value = name;
    document.getElementById('lpSelectedName').textContent = `Selected: ${name}${email ? ' (' + email + ')' : ''}`;
    document.getElementById('lpDropdown').style.display = 'none';
  }
  </script>
  <?php endif; ?>

  <!-- Right: results + quick stats -->
  <div class="col-lg-8">
    <!-- Quick stats -->
    <div class="row g-3 mb-3">
      <div class="col-sm-4">
        <div class="stat-card animate__animated animate__fadeInRight">
          <div class="stat-icon green"><i class="ri-bar-chart-line"></i></div>
          <div>
            <div class="stat-value" data-count="<?= count($results) ?>"><?= count($results) ?></div>
            <div class="stat-label">Results</div>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="stat-card animate__animated animate__fadeInRight" style="animation-delay:.1s">
          <div class="stat-icon maroon"><i class="ri-trophy-line"></i></div>
          <div>
            <?php $avg = $results ? round(array_sum(array_column($results, 'total')) / count($results)) : 0; ?>
            <div class="stat-value" data-count="<?= $avg ?>"><?= $avg ?>%</div>
            <div class="stat-label">Avg Score</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent results -->
    <div class="card animate__animated animate__fadeInRight" style="animation-delay:.15s">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-bar-chart-line me-2" style="color:var(--primary)"></i>Recent Results</span>
        <a href="<?= APP_URL ?>/results?student=<?= $student['id'] ?>" style="font-size:.8rem;color:var(--primary);">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($results)): ?>
          <p class="text-center text-muted py-4">No results yet.</p>
        <?php else: ?>
        <table class="table table-custom mb-0">
          <thead><tr><th>Subject</th><th>Term</th><th>Score</th><th>Grade</th><th>Remark</th></tr></thead>
          <tbody>
            <?php foreach ($results as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['subject']) ?></td>
              <td><?= htmlspecialchars($r['term']) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <div style="flex:1;height:6px;background:#f0f0f0;border-radius:3px;">
                    <div style="width:<?= $r['total'] ?>%;height:100%;background:var(--primary);border-radius:3px;"></div>
                  </div>
                  <span style="font-weight:600;font-size:.85rem;"><?= $r['total'] ?></span>
                </div>
              </td>
              <td><span class="badge" style="background:var(--primary);"><?= htmlspecialchars($r['grade'] ?? '—') ?></span></td>
              <td style="font-size:.82rem;"><?= htmlspecialchars($r['remark'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
