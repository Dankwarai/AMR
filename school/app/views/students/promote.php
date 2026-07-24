<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4><i class="ri-arrow-up-circle-line me-2" style="color:var(--primary)"></i>Promote Students</h4>
    <p>Promote, repeat, demote, or transfer students by class</p>
  </div>
  <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary btn-sm">← Back</a>
</div>

<!-- Promotion Chain Configuration -->
<div class="card mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <span><i class="ri-link me-1"></i> Promotion Chain</span>
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#chainConfig">Configure</button>
  </div>
  <div id="chainConfig" class="collapse">
    <div class="card-body">
      <p class="small text-muted">Define the class progression order per section. JSS1 → JSS2 → JSS3, etc.</p>
      <form method="POST" action="<?= APP_URL ?>/students/promote-chain">
        <?= $this->csrfField() ?>
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Section</label>
            <select name="section_id" class="form-select" id="chainSection" required onchange="autoDetectChain(this.value)">
              <option value="">— Select Section —</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Class Order <small class="text-muted">(drag to reorder — first = lowest stage)</small></label>
            <div id="chainClasses" class="border rounded p-2 bg-light" style="min-height:42px;">
              <span class="text-muted small">Select a section first</span>
            </div>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Save Chain</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <!-- Show current chains -->
  <?php if (!empty($chain)): ?>
  <div class="card-body border-top">
    <div class="row g-2">
      <?php foreach ($chain as $secId => $classes): ?>
      <div class="col-md-4">
        <div class="p-2 bg-light rounded">
          <strong class="small"><?= htmlspecialchars($classes[0]['section_name']) ?></strong>
          <ol class="mb-0 small ps-3 mt-1">
            <?php foreach ($classes as $c): ?>
            <li><?= htmlspecialchars($c['class_name'] . ' ' . $c['arm']) ?></li>
            <?php endforeach; ?>
          </ol>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Promotion Form -->
<div class="card">
  <div class="card-header bg-white">
    <i class="ri-group-line me-1"></i> Process Students
  </div>
  <div class="card-body">
    <form method="GET" action="<?= APP_URL ?>/students/promote" class="row g-3 align-items-end mb-3">
      <div class="col-md-4">
        <label class="form-label fw-bold">From Class</label>
        <select name="from_class_id" class="form-select" onchange="this.form.submit()" required>
          <option value="">— Select source class —</option>
          <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $fromClassId == $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name'] . ' ' . $c['arm'] . ' (' . $c['section_name'] . ')') ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <?php if (!empty($students)): ?>
    <form method="POST" action="<?= APP_URL ?>/students/promote">
      <?= $this->csrfField() ?>
      <input type="hidden" name="from_class_id" value="<?= $fromClassId ?>">
      <div class="table-responsive">
        <table class="table table-custom mb-0">
          <thead>
            <tr>
              <th>Student</th>
              <th>Action</th>
              <th>Target Class</th>
              <th>Target Section (for transfer)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $s): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                <div class="small text-muted"><?= htmlspecialchars($s['student_id']) ?></div>
              </td>
              <td>
                <select name="action[<?= $s['id'] ?>][action]" class="form-select form-select-sm action-select" style="min-width:120px" onchange="toggleTarget(this, <?= $s['id'] ?>)">
                  <option value="promote">Promote</option>
                  <option value="repeat">Repeat</option>
                  <option value="demote">Demote</option>
                  <option value="transfer">Transfer</option>
                </select>
              </td>
              <td>
                <select name="action[<?= $s['id'] ?>][target_class_id]" class="form-select form-select-sm target-class-<?= $s['id'] ?>">
                  <option value="">— Select —</option>
                  <?php foreach ($classes as $c): ?>
                    <?php if ($c['id'] != $fromClassId || $c['section_id'] !== $s['section_id']): ?>
                    <option value="<?= $c['id'] ?>" data-section="<?= $c['section_id'] ?>"
                      <?= $suggestedToId == $c['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($c['name'] . ' ' . $c['arm']) ?>
                    </option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </select>
              </td>
              <td>
                <select name="action[<?= $s['id'] ?>][target_section_id]" class="form-select form-select-sm target-section-<?= $s['id'] ?>" disabled>
                  <option value="">— Select —</option>
                  <?php foreach ($sections as $sec): ?>
                  <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-outline-primary" onclick="selectAllActions('promote')"><i class="ri-check-double-line me-1"></i> All Promote</button>
        <button type="submit" class="btn" style="background:var(--primary);color:#fff;"><i class="ri-arrow-up-circle-line me-1"></i> Process Selected Actions</button>
      </div>
    </form>
    <?php elseif ($fromClassId): ?>
      <p class="text-muted text-center py-4">No active students in this class.</p>
    <?php else: ?>
      <p class="text-muted text-center py-4">Select a class above to view students.</p>
    <?php endif; ?>
  </div>
</div>

<script>
function toggleTarget(sel, sid) {
  const val = sel.value;
  document.querySelector('.target-class-' + sid).disabled = (val === 'repeat');
  document.querySelector('.target-section-' + sid).disabled = (val !== 'transfer');
  if (val === 'repeat') {
    document.querySelector('.target-class-' + sid).value = '';
    document.querySelector('.target-section-' + sid).value = '';
  }
  if (val === 'transfer') {
    document.querySelector('.target-class-' + sid).disabled = false;
    document.querySelector('.target-section-' + sid).disabled = false;
  }
}

function selectAllActions(action) {
  document.querySelectorAll('.action-select').forEach(sel => {
    sel.value = action;
    sel.dispatchEvent(new Event('change'));
  });
}

const allClasses = <?= json_encode($classes) ?>;
const allSections = <?= json_encode($sections) ?>;

function autoDetectChain(sectionId) {
  const container = document.getElementById('chainClasses');
  if (!sectionId) {
    container.innerHTML = '<span class="text-muted small">Select a section first</span>';
    return;
  }
  const filtered = allClasses.filter(c => (c.section_id || c.section_id) == sectionId);
  if (!filtered.length) {
    container.innerHTML = '<span class="text-muted small">No classes in this section</span>';
    return;
  }
  container.innerHTML = filtered.map((c, i) =>
    `<div class="d-flex align-items-center gap-2 mb-1 p-1 bg-white rounded border" style="cursor:grab;">
      <i class="ri-draggable text-muted"></i>
      <input type="hidden" name="class_ids[]" value="${c.id}">
      <span>${i + 1}. ${c.name} ${c.arm || ''}</span>
    </div>`
  ).join('');
}
</script>
