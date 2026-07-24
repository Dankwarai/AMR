<?= $this->breadcrumbs(['Home' => '/dashboard', 'Parents' => '/parents', 'Register Parent' => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-parent-line me-2" style="color:var(--primary)"></i>Register Parent</h4>
    <p>Create a parent account and link it to one or more existing children</p>
  </div>
  <a href="<?= APP_URL ?>/parents" class="btn btn-outline-secondary">
    <i class="ri-arrow-left-line me-1"></i> Back
  </a>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/parents/store" id="registerParentForm">
      <?= $this->csrfField() ?>
      <input type="hidden" name="student_ids" id="studentIds" value="">

      <h6 class="mb-3"><i class="ri-user-line me-2" style="color:var(--maroon)"></i>Parent Details</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">First Name <span class="text-danger">*</span></label>
          <input type="text" name="first_name" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Email <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Relation to child(ren)</label>
          <select name="relation" class="form-select">
            <option value="Parent">Parent</option>
            <option value="Mother">Mother</option>
            <option value="Father">Father</option>
            <option value="Guardian">Guardian</option>
            <option value="Other">Other</option>
          </select>
        </div>
      </div>

      <hr>

      <h6 class="mb-1"><i class="ri-user-add-line me-2" style="color:var(--maroon)"></i>Children</h6>
      <p class="text-muted small mb-3">Search for existing students and add each one below. At least one is required.</p>

      <div class="mb-3" style="position:relative;max-width:480px;">
        <input type="text" id="childSearch" class="form-control" placeholder="Search by name or student ID…" autocomplete="off">
        <div id="childDropdown" class="list-group mt-1" style="display:none;position:absolute;z-index:9999;width:100%;"></div>
      </div>

      <div id="childList" class="d-flex flex-wrap gap-2 mb-4"></div>
      <p class="text-muted small mb-4" id="childEmptyState">No children added yet.</p>

      <div class="d-flex gap-2">
        <button type="submit" class="btn-primary-custom">
          <i class="ri-save-line me-1"></i>Register Parent
        </button>
        <a href="<?= APP_URL ?>/parents" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
const selectedChildren = new Map(); // id -> name

function renderChildList() {
  const list  = document.getElementById('childList');
  const empty = document.getElementById('childEmptyState');
  document.getElementById('studentIds').value = Array.from(selectedChildren.keys()).join(',');

  if (selectedChildren.size === 0) {
    list.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  list.innerHTML = Array.from(selectedChildren.entries()).map(([id, name]) => `
    <span class="badge d-inline-flex align-items-center gap-2" style="background:var(--primary-light);color:var(--primary);font-weight:600;padding:8px 12px;border-radius:999px;font-size:.85rem;">
      ${name}
      <i class="ri-close-line" style="cursor:pointer;" onclick="removeChild(${id})"></i>
    </span>
  `).join('');
}

function removeChild(id) {
  selectedChildren.delete(id);
  renderChildList();
}

let childSearchTimer;
document.getElementById('childSearch').addEventListener('input', function() {
  clearTimeout(childSearchTimer);
  const q = this.value.trim();
  if (q.length < 2) { document.getElementById('childDropdown').style.display = 'none'; return; }
  childSearchTimer = setTimeout(() => {
    fetch(`<?= APP_URL ?>/api/search-students?q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => {
        const dd = document.getElementById('childDropdown');
        const available = data.filter(s => !selectedChildren.has(s.id));
        if (!available.length) { dd.style.display = 'none'; return; }
        dd.innerHTML = available.map(s =>
          `<button type="button" class="list-group-item list-group-item-action" onclick="addChild(${s.id},'${s.name.replace(/'/g,"\\'")} (${s.student_id})')">
            ${s.name} <small class="text-muted">${s.student_id}</small>
          </button>`
        ).join('');
        dd.style.display = 'block';
      });
  }, 300);
});

function addChild(id, label) {
  selectedChildren.set(id, label);
  renderChildList();
  document.getElementById('childSearch').value = '';
  document.getElementById('childDropdown').style.display = 'none';
}

document.getElementById('registerParentForm').addEventListener('submit', function(e) {
  if (selectedChildren.size === 0) {
    e.preventDefault();
    Swal.fire({
      icon: 'warning',
      title: 'No Children Selected',
      text: 'Search for and add at least one child before registering this parent.',
    });
  }
});
</script>
