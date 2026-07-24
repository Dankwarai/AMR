<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-bus-line me-2" style="color:var(--primary)"></i>Transport Management</h4></div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addBusModal">
    <i class="ri-add-line me-1"></i> Add Bus
  </button>
</div>

<div class="row g-3">
  <?php if (empty($buses)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-4">No buses yet.</div></div></div>
  <?php else: ?>
  <?php foreach ($buses as $b): ?>
  <div class="col-md-4">
    <div class="card p-4 animate__animated animate__fadeIn">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <h5 class="mb-1"><?= htmlspecialchars($b['plate_no']) ?></h5>
          <div style="font-size:.82rem;color:#888;"><?= htmlspecialchars($b['driver_name'] ?? '—') ?></div>
        </div>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-secondary" onclick="editBus(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['plate_no'])) ?>', <?= $b['capacity'] ?>, '<?= htmlspecialchars(addslashes($b['driver_name'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($b['driver_phone'] ?? '')) ?>')" title="Edit">
            <i class="ri-pencil-line"></i>
          </button>
          <form method="POST" action="<?= APP_URL ?>/transport/<?= $b['id'] ?>/delete" onsubmit="return confirm('Delete this bus and all its routes?')">
            <?= $this->csrfField() ?>
            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="ri-delete-bin-line"></i></button>
          </form>
        </div>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-4 text-center">
          <div style="font-size:1.3rem;font-weight:700;"><?= $b['capacity'] ?></div>
          <div style="font-size:.72rem;color:#888;">Capacity</div>
        </div>
        <div class="col-4 text-center">
          <div style="font-size:1.3rem;font-weight:700;"><?= $b['routes'] ?></div>
          <div style="font-size:.72rem;color:#888;">Routes</div>
        </div>
        <div class="col-4 text-center">
          <div style="font-size:1.3rem;font-weight:700;"><?= $b['students'] ?></div>
          <div style="font-size:.72rem;color:#888;">Students</div>
        </div>
      </div>
      <a href="<?= APP_URL ?>/transport/<?= $b['id'] ?>/routes" class="btn-primary-custom text-center d-block">
        Manage Routes
      </a>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Add Bus Modal -->
<div class="modal fade" id="addBusModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header" style="border-bottom:1px solid #f0f0f0;"><h5 class="modal-title">Add Bus</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST" action="<?= APP_URL ?>/transport/store">
        <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Plate Number *</label><input type="text" name="plate_no" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Capacity</label><input type="number" name="capacity" class="form-control" value="30"></div>
          <div class="col-md-6"><label class="form-label">Driver Name</label><input type="text" name="driver_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Driver Phone</label><input type="text" name="driver_phone" class="form-control"></div>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Add Bus</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Edit Bus Modal -->
<div class="modal fade" id="editBusModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header" style="border-bottom:1px solid #f0f0f0;"><h5 class="modal-title">Edit Bus</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form id="editBusForm" method="POST">
        <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Plate Number *</label><input type="text" name="plate_no" id="edit-plate_no" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Capacity</label><input type="number" name="capacity" id="edit-capacity" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Driver Name</label><input type="text" name="driver_name" id="edit-driver_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Driver Phone</label><input type="text" name="driver_phone" id="edit-driver_phone" class="form-control"></div>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Update Bus</button>
      </div>
    </form>
  </div></div>
</div>

<script>
function editBus(id, plateNo, capacity, driverName, driverPhone) {
  document.getElementById('edit-plate_no').value = plateNo;
  document.getElementById('edit-capacity').value = capacity;
  document.getElementById('edit-driver_name').value = driverName;
  document.getElementById('edit-driver_phone').value = driverPhone;
  document.getElementById('editBusForm').action = '<?= APP_URL ?>/transport/' + id + '/update';
  new bootstrap.Modal(document.getElementById('editBusModal')).show();
}
</script>
