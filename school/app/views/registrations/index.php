<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-user-received-line me-2" style="color:var(--primary)"></i>Online Registrations</h4>
    <p>Enquiries submitted from the public landing page</p>
  </div>
  <div class="d-flex gap-2">
    <?php foreach ([''=>'All','new'=>'New','contacted'=>'Contacted','admitted'=>'Admitted'] as $val => $lbl): ?>
    <a href="<?= APP_URL ?>/registrations<?= $val ? '?status='.$val : '' ?>"
       class="btn btn-sm <?= $status===$val ? 'btn-primary-custom' : 'btn-outline-secondary' ?>">
      <?= $lbl ?>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
    <div id="bulkActions" style="display:none;">
      <span class="text-muted small me-3"><span id="selectedCount">0</span> selected</span>
      <button class="btn btn-sm btn-outline-success fw-bold" onclick="openBulkModal()">
        <i class="ri-checkbox-multiple-line me-1"></i> Bulk Admit
      </button>
    </div>
    <div class="ms-auto small text-muted">
      <i class="ri-information-line me-1"></i> Use checkboxes for bulk actions
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr>
            <th width="40"><input type="checkbox" id="selectAll" onclick="toggleAll(this)"></th>
            <th>Parent / Applicant</th>
            <th>Email</th>
            <th>Children</th>
            <th>Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($registrations)): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">No registrations yet.</td></tr>
          <?php else: foreach ($registrations as $r):
            $children = $childrenByReg[$r['id']] ?? [];
            $allAdmitted = !empty($children) && count(array_filter($children, fn($c) => $c['status'] === 'admitted')) === count($children);
          ?>
          <tr class="reg-row-<?= $r['id'] ?>">
            <td>
              <?php if (!$allAdmitted): ?>
                <input type="checkbox" class="reg-check" value="<?= $r['id'] ?>" onclick="updateBulkState()">
              <?php endif; ?>
            </td>
            <td>
              <strong><?= htmlspecialchars($r['full_name']) ?></strong>
              <?php if ($r['parent_name']): ?>
                <br><small class="text-muted">Parent: <?= htmlspecialchars($r['parent_name']) ?></small>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($r['email']) ?></td>
            <td>
              <?php if ($r['child_count'] > 0): ?>
                <a href="#" class="toggle-children text-decoration-none fw-bold" data-reg="<?= $r['id'] ?>"
                   onclick="toggleChildren(<?= $r['id'] ?>); return false;">
                  <i class="ri-add-box-line me-1" id="toggle-icon-<?= $r['id'] ?>"></i>
                  <span id="child-count-<?= $r['id'] ?>"><?= (int)$r['child_count'] ?> child<?= $r['child_count'] > 1 ? 'ren' : '' ?></span>
                </a>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td style="font-size:.8rem;"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
            <td>
              <?php if ($r['child_count'] > 0): ?>
                <?php
                $childStatuses = array_unique(array_map(fn($c) => $c['status'], $children));
                if (count($childStatuses) === 1):
                  $s = $childStatuses[0];
                  $colors = ['new'=>'blue','contacted'=>'green','admitted'=>'maroon'];
                ?>
                  <span class="badge" style="background:rgba(<?= $s==='new'?'59,130,246':($s==='admitted'?'128,0,0':'84,107,65') ?>,.12);color:var(--<?= $colors[$s] ?? 'primary' ?>);">
                    <?= ucfirst($s) ?>
                  </span>
                <?php else: ?>
                  <span class="badge" style="background:rgba(128,128,128,.12);color:#666;">Mixed</span>
                <?php endif; ?>
              <?php else: ?>
                <?php $colors = ['new'=>'blue','contacted'=>'green','admitted'=>'maroon']; ?>
                <span class="badge" style="background:rgba(<?= $r['status']==='new'?'59,130,246':($r['status']==='admitted'?'128,0,0':'84,107,65') ?>,.12);color:var(--<?= $colors[$r['status']] ?? 'primary' ?>);">
                  <?= ucfirst($r['status']) ?>
                </span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($allAdmitted): ?>
                <a href="<?= APP_URL ?>/registrations/<?= $r['id'] ?>/letter" class="btn btn-sm btn-light text-primary border-0 fw-bold" style="font-size:.7rem;">
                  <i class="ri-printer-line me-1"></i>Print Letter
                </a>
              <?php else: ?>
                <button type="button" class="btn btn-sm btn-outline-primary" 
                        onclick="openStatusModal(<?= $r['id'] ?>, '<?= $r['status'] ?>', '<?= htmlspecialchars($r['full_name'], ENT_QUOTES) ?>', <?= (int)($r['completeness_score'] ?? 0) ?>)">
                  Update
                </button>
              <?php endif; ?>
            </td>
          </tr>
          <!-- Children rows (hidden by default) -->
          <?php if (!empty($children)): ?>
          <tr id="children-row-<?= $r['id'] ?>" class="children-row d-none">
            <td colspan="7" class="p-0" style="background:#f8fafc;">
              <div class="p-3">
                <table class="table table-sm table-borderless mb-0" style="font-size:.85rem;">
                  <thead>
                    <tr class="text-muted small">
                      <th>Child Name</th>
                      <th>Section</th>
                      <th>Quality</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($children as $child): ?>
                    <?php $cScore = $child['completeness_score'] ?? 0; ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($child['full_name']) ?></strong></td>
                      <td><?= htmlspecialchars($child['section'] ?? '—') ?></td>
                      <td>
                        <div class="d-flex align-items-center gap-2" style="max-width:120px;">
                          <div class="progress flex-grow-1" style="height:5px;">
                            <div class="progress-bar <?= $cScore < 50 ? 'bg-danger' : ($cScore < 80 ? 'bg-warning' : 'bg-success') ?>" 
                                 role="progressbar" style="width: <?= $cScore ?>%"></div>
                          </div>
                          <span class="small fw-bold"><?= $cScore ?>%</span>
                        </div>
                      </td>
                      <td>
                        <?php $colors = ['new'=>'blue','contacted'=>'green','admitted'=>'maroon']; ?>
                        <span class="badge" style="background:rgba(<?= $child['status']==='new'?'59,130,246':($child['status']==='admitted'?'128,0,0':'84,107,65') ?>,.12);color:var(--<?= $colors[$child['status']] ?? 'primary' ?>);font-size:.75rem;">
                          <?= ucfirst($child['status']) ?>
                        </span>
                      </td>
                      <td>
                        <?php if ($child['status'] !== 'admitted'): ?>
                          <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem;"
                                  onclick="openChildModal(<?= $r['id'] ?>, <?= $child['id'] ?>, '<?= htmlspecialchars($child['full_name'], ENT_QUOTES) ?>', '<?= $child['status'] ?>', <?= $cScore ?>)">
                            Update
                          </button>
                        <?php else: ?>
                          <span class="text-success small fw-bold"><i class="ri-checkbox-circle-line"></i> Active</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Parent Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="statusForm" method="POST">
        <?= $this->csrfField() ?>
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Update Registration: <span id="regName"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="qualityWarning" class="alert alert-warning py-2 small d-none">
            <i class="ri-error-warning-line me-1"></i> <strong>Data Quality Alert:</strong> This profile is only <span id="regScore"></span>% complete.
          </div>
          <div class="mb-3">
            <label class="form-label">Application Status</label>
            <select name="status" id="statusSelect" class="form-select" onchange="toggleAdmissionFields(this.value, 'admissionFields')">
              <option value="new">New</option>
              <option value="contacted">Contacted</option>
              <option value="admitted">Admitted (Activate All Children)</option>
            </select>
          </div>
          <div id="admissionFields" style="display:none;">
            <div class="alert alert-info py-2 small">
              <i class="ri-information-line me-1"></i> All children will be admitted with the same section and class.
            </div>
            <div class="mb-3">
              <label class="form-label">School Section</label>
              <select name="section_id" class="form-select section-select">
                <option value="">— Select Section —</option>
                <?php foreach ($sections as $sec): ?>
                  <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Assign Class</label>
              <select name="class_id" class="form-select class-select">
                <option value="">— Select Class —</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['section_name'] . ' - ' . $c['name'] . ' ' . $c['arm']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="submitBtn" class="btn-primary-custom">Update Registration</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Child Status Update Modal -->
<div class="modal fade" id="childStatusModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="childStatusForm" method="POST">
        <?= $this->csrfField() ?>
      <input type="hidden" name="status" id="childStatusValue">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Update Child: <span id="childName"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="childQualityWarning" class="alert alert-warning py-2 small d-none">
            <i class="ri-error-warning-line me-1"></i> <strong>Data Quality Alert:</strong> This child's profile is only <span id="childScore"></span>% complete.
          </div>
          <div class="mb-3">
            <label class="form-label">Child Status</label>
            <select id="childStatusSelect" class="form-select" onchange="document.getElementById('childStatusValue').value=this.value; toggleAdmissionFields(this.value, 'childAdmissionFields')">
              <option value="new">New</option>
              <option value="contacted">Contacted</option>
              <option value="admitted">Admitted (Activate Account)</option>
            </select>
          </div>
          <div id="childAdmissionFields" style="display:none;">
            <div class="alert alert-info py-2 small">
              <i class="ri-information-line me-1"></i> Admitting will activate the child's portal and assign a formal ID.
            </div>
            <div class="mb-3">
              <label class="form-label">School Section</label>
              <select name="section_id" class="form-select section-select">
                <option value="">— Select Section —</option>
                <?php foreach ($sections as $sec): ?>
                  <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Assign Class</label>
              <select name="class_id" class="form-select class-select">
                <option value="">— Select Class —</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['section_name'] . ' - ' . $c['name'] . ' ' . $c['arm']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Update Child</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Bulk Admission Modal -->
<div class="modal fade" id="bulkModal" tabindex="-1">
  <div class="modal-dialog">
    <form action="<?= APP_URL ?>/registrations/bulk-admit" method="POST">
      <input type="hidden" name="ids" id="bulkIds">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Bulk Admission Approval</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning py-2 small mb-4">
            <i class="ri-alert-line me-1"></i> You are about to admit <strong id="bulkCountDisplay"></strong> registrations.
          </div>
          <div class="mb-3">
            <label class="form-label">School Section</label>
            <select name="section_id" class="form-select" required>
              <option value="">— Select Section —</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Assign to Class</label>
            <select name="class_id" class="form-select" required>
              <option value="">— Select Class —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['section_name'] . ' - ' . $c['name'] . ' ' . $c['arm']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <p class="text-muted small">All children in selected registrations will be assigned to this class and activated.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold">Confirm Bulk Admission</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
function toggleChildren(regId) {
  const row = document.getElementById('children-row-' + regId);
  const icon = document.getElementById('toggle-icon-' + regId);
  row.classList.toggle('d-none');
  if (row.classList.contains('d-none')) {
    icon.className = 'ri-add-box-line me-1';
  } else {
    icon.className = 'ri-subtract-line me-1';
  }
}

function openStatusModal(id, currentStatus, name, score) {
  const form = document.getElementById('statusForm');
  form.action = '<?= APP_URL ?>/registrations/' + id + '/status';
  document.getElementById('regName').textContent = name;
  document.getElementById('statusSelect').value = currentStatus;

  const warning = document.getElementById('qualityWarning');
  const scoreEl = document.getElementById('regScore');
  scoreEl.textContent = score;
  if (score < 80) {
    warning.classList.remove('d-none');
  } else {
    warning.classList.add('d-none');
  }

  toggleAdmissionFields(currentStatus, 'admissionFields');
  new bootstrap.Modal(document.getElementById('statusModal')).show();
}

function openChildModal(regId, childId, name, currentStatus, score) {
  const form = document.getElementById('childStatusForm');
  form.action = '<?= APP_URL ?>/registrations/' + regId + '/child/' + childId + '/status';
  document.getElementById('childName').textContent = name;
  document.getElementById('childStatusSelect').value = currentStatus;
  document.getElementById('childStatusValue').value = currentStatus;

  const warning = document.getElementById('childQualityWarning');
  const scoreEl = document.getElementById('childScore');
  scoreEl.textContent = score;
  if (score < 80) {
    warning.classList.remove('d-none');
  } else {
    warning.classList.add('d-none');
  }

  toggleAdmissionFields(currentStatus, 'childAdmissionFields');
  new bootstrap.Modal(document.getElementById('childStatusModal')).show();
}

function toggleAdmissionFields(status, containerId) {
  const fields = document.getElementById(containerId);
  if (!fields) return;
  fields.style.display = (status === 'admitted') ? 'block' : 'none';
  const selects = fields.querySelectorAll('select');
  selects.forEach(s => s.required = (status === 'admitted'));
}

function toggleAll(master) {
  const checks = document.querySelectorAll('.reg-check');
  checks.forEach(c => c.checked = master.checked);
  updateBulkState();
}

function updateBulkState() {
  const checks = Array.from(document.querySelectorAll('.reg-check:checked'));
  const bulkDiv = document.getElementById('bulkActions');
  const countEl = document.getElementById('selectedCount');

  if (checks.length > 0) {
    bulkDiv.style.display = 'flex';
    countEl.textContent = checks.length;
  } else {
    bulkDiv.style.display = 'none';
  }
}

function openBulkModal() {
  const ids = Array.from(document.querySelectorAll('.reg-check:checked')).map(c => c.value);
  document.getElementById('bulkIds').value = ids.join(',');
  document.getElementById('bulkCountDisplay').textContent = ids.length;
  new bootstrap.Modal(document.getElementById('bulkModal')).show();
}
</script>
