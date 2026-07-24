<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">Sections</h4>
            <p class="text-muted mb-0">Manage school sections (e.g. Primary, Secondary) and assign section heads.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newSectionModal">
            <i class="ri-add-line me-2"></i>Add Section
        </button>
    </div>
</div>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
<?php unset($_SESSION['error']); endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Section</th>
                        <th>Head</th>
                        <th>Users</th>
                        <th>Classes</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sections)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No sections yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($sections as $s): ?>
                    <tr>
                        <td class="ps-4"><span class="fw-bold"><?= htmlspecialchars($s['name']) ?></span></td>
                        <td>
                            <?php if ($s['head_first_name']): ?>
                                <?= htmlspecialchars($s['head_first_name'] . ' ' . $s['head_last_name']) ?>
                            <?php else: ?>
                                <span class="text-muted">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark"><?= $s['user_count'] ?></span></td>
                        <td><span class="badge bg-light text-dark"><?= $s['class_count'] ?></span></td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-outline-primary" onclick="editSection(<?= htmlspecialchars(json_encode($s)) ?>)">
                                <i class="ri-edit-line"></i>
                            </button>
                            <form id="del-section-<?= $s['id'] ?>" method="POST" action="<?= APP_URL ?>/settings/sections/<?= $s['id'] ?>/delete" style="display:none;">
                                <?= $this->csrfField() ?>
                            </form>
                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-section-<?= $s['id'] ?>'), <?= htmlspecialchars(json_encode($s['name']), ENT_QUOTES) ?>)">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Section Modal -->
<div class="modal fade" id="newSectionModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/sections/store" method="POST" class="modal-content">
        <?= $this->csrfField() ?>
            <div class="modal-header">
                <h5 class="modal-title">Add Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Section Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Primary" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Section Head</label>
                    <select name="head_id" class="form-select">
                        <option value="">Unassigned</option>
                        <?php foreach ($staff as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Add Section</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Section Modal -->
<div class="modal fade" id="editSectionModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/sections/0/update" method="POST" class="modal-content" id="editSectionForm">
        <?= $this->csrfField() ?>
            <div class="modal-header">
                <h5 class="modal-title">Edit Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Section Name</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Section Head</label>
                    <select name="head_id" id="edit_head_id" class="form-select">
                        <option value="">Unassigned</option>
                        <?php foreach ($staff as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function editSection(section) {
    document.getElementById('editSectionForm').action = '<?= APP_URL ?>/settings/sections/' + section.id + '/update';
    document.getElementById('edit_name').value = section.name;
    document.getElementById('edit_head_id').value = section.head_id || '';
    new bootstrap.Modal(document.getElementById('editSectionModal')).show();
}
</script>
