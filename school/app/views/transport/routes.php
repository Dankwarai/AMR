<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-map-pin-line me-2" style="color:var(--primary)"></i><?= htmlspecialchars($bus['plate_no']) ?> — Routes</h4></div>
  <div class="d-flex gap-2">
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addRouteModal"><i class="ri-add-line me-1"></i>Add Route</button>
    <a href="<?= APP_URL ?>/transport" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Route</th><th>Stops</th><th>Students</th><th>Allocated Students</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($routes)): ?>
        <tr><td colspan="5" class="text-center py-4 text-muted">No routes yet.</td></tr>
        <?php else: ?>
        <?php foreach ($routes as $r): ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['route_name']) ?></strong></td>
          <td style="font-size:.82rem;"><?= htmlspecialchars($r['stops'] ?? '—') ?></td>
          <td><span class="badge" style="background:var(--primary);"><?= $r['students'] ?></span></td>
          <td style="font-size:.82rem;">
            <?php if (!empty($allocMap[$r['id']])): ?>
              <?php foreach ($allocMap[$r['id']] as $a): ?>
                <span class="d-inline-flex align-items-center gap-1 me-2 mb-1" style="background:#f5f5f5;border-radius:20px;padding:2px 8px;">
                  <?= htmlspecialchars($a['first_name'].' '.$a['last_name'].' ('.$a['admission_no'].')') ?>
                  <form method="POST" action="<?= APP_URL ?>/transport/route/<?= $r['id'] ?>/deallocate" onsubmit="return confirm('Deallocate this student?')" class="d-inline">
                    <?= $this->csrfField() ?>
                    <input type="hidden" name="student_id" value="<?= $a['student_id'] ?>">
                    <button type="submit" class="btn btn-sm p-0" style="color:#999;border:none;background:none;"><i class="ri-close-line"></i></button>
                  </form>
                </span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="text-muted">None</span>
            <?php endif; ?>
          </td>
          <td>
            <button class="btn btn-sm btn-outline-primary" onclick="allocateRoute(<?= $r['id'] ?>)">
              <i class="ri-user-add-line"></i>
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="editRoute(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($r['route_name'])) ?>', '<?= htmlspecialchars(addslashes($r['stops'] ?? '')) ?>')">
              <i class="ri-pencil-line"></i>
            </button>
            <form method="POST" action="<?= APP_URL ?>/transport/route/<?= $r['id'] ?>/delete" onsubmit="return confirm('Delete this route?')" class="d-inline">
              <?= $this->csrfField() ?>
              <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Route Modal -->
<div class="modal fade" id="addRouteModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header" style="border-bottom:1px solid #f0f0f0;"><h5 class="modal-title">Add Route</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST" action="<?= APP_URL ?>/transport/<?= $bus['id'] ?>/route/store">
        <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Route Name *</label><input type="text" name="route_name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Stops (comma separated)</label><textarea name="stops" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Add Route</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Edit Route Modal -->
<div class="modal fade" id="editRouteModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header" style="border-bottom:1px solid #f0f0f0;"><h5 class="modal-title">Edit Route</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form id="editRouteForm" method="POST">
        <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Route Name *</label><input type="text" name="route_name" id="edit-route_name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Stops (comma separated)</label><textarea name="stops" id="edit-stops" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Update Route</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Allocate Modal -->
<div class="modal fade" id="allocateModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header" style="border-bottom:1px solid #f0f0f0;"><h5 class="modal-title">Allocate Student</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form id="allocateForm" method="POST">
        <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Student</label>
          <select name="student_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['first_name'].' '.$s['last_name'].' ('.$s['student_id'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Term</label>
          <select name="term_id" class="form-select" required>
            <?php foreach ($terms as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Allocate</button>
      </div>
    </form>
  </div></div>
</div>

<script>
function allocateRoute(routeId) {
  document.getElementById('allocateForm').action = '<?= APP_URL ?>/transport/route/' + routeId + '/allocate';
  new bootstrap.Modal(document.getElementById('allocateModal')).show();
}

function editRoute(routeId, routeName, stops) {
  document.getElementById('edit-route_name').value = routeName;
  document.getElementById('edit-stops').value = stops;
  document.getElementById('editRouteForm').action = '<?= APP_URL ?>/transport/route/' + routeId + '/update';
  new bootstrap.Modal(document.getElementById('editRouteModal')).show();
}
</script>
