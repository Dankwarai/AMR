<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">Role & Vacancy Management</h4>
            <p class="text-muted mb-0">Control which roles appear on the registration page and manage vacancies.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRoleModal">
            <i class="ri-add-line me-2"></i>Create New Role
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Role Display Name</th>
                        <th>Internal Key</th>
                        <th>Active</th>
                        <th>Public Form</th>
                        <th>Vacancy</th>
                        <th>Required Fields</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $r): ?>
                    <tr>
                        <td class="ps-4">
                            <span class="fw-bold"><?= htmlspecialchars($r['display_name']) ?></span>
                        </td>
                        <td><code><?= htmlspecialchars($r['name']) ?></code></td>
                        <td>
                            <span class="badge rounded-pill bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                                <?= $r['is_active'] ? 'Yes' : 'No' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= $r['is_public'] ? 'info' : 'light text-muted' ?>">
                                <?= $r['is_public'] ? 'Visible' : 'Hidden' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= $r['vacancy_open'] ? 'success' : 'danger' ?>">
                                <?= $r['vacancy_open'] ? 'Open' : 'Closed' ?>
                            </span>
                        </td>
                        <td>
                            <small class="text-muted">
                                <?php 
                                    $fields = json_decode($r['required_fields'] ?: '[]', true);
                                    echo $fields ? implode(', ', $fields) : '—';
                                ?>
                            </small>
                        </td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-outline-primary" 
                                    onclick="editRole(<?= htmlspecialchars(json_encode($r)) ?>)">
                                <i class="ri-edit-line"></i> Configure
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Role Modal -->
<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/roles/update" method="POST" class="modal-content">
        <?= $this->csrfField() ?>
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h5 class="modal-title">Configure Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Display Name</label>
                    <input type="text" name="display_name" id="edit_display_name" class="form-control" required>
                </div>
                
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                            <label class="form-check-label">System Active</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_public" id="edit_is_public" value="1">
                            <label class="form-check-label">Show on Public Form</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="vacancy_open" id="edit_vacancy_open" value="1">
                            <label class="form-check-label text-success fw-bold">Vacancy Open</label>
                        </div>
                    </div>
                </div>

                <label class="form-label">Required Dynamic Fields</label>
                <div class="card bg-light border-0 p-3">
                    <div class="row g-2" id="fieldsList">
                        <?php 
                        $availableFields = [
                            'section_id' => 'Academic Section',
                            'parent_name' => 'Parent Name',
                            'parent_phone' => 'Parent Phone',
                            'qualification' => 'Qualification',
                            'department' => 'Department',
                            'gender' => 'Gender',
                            'dob' => 'Date of Birth'
                        ];
                        foreach ($availableFields as $key => $label): ?>
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="required_fields[]" value="<?= $key ?>" id="f_<?= $key ?>">
                                <label class="form-check-label small" for="f_<?= $key ?>"><?= $label ?></label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Save Configuration</button>
            </div>
        </form>
    </div>
</div>

<!-- New Role Modal -->
<div class="modal fade" id="newRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/roles/store" method="POST" class="modal-content">
        <?= $this->csrfField() ?>
            <div class="modal-header">
                <h5 class="modal-title">Create New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Role Name (Display)</label>
                    <input type="text" name="display_name" class="form-control" placeholder="e.g. Librarian" required>
                </div>
                <p class="small text-muted">New roles are created as inactive by default. Use the configure button to activate them.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Create Role</button>
            </div>
        </form>
    </div>
</div>

<script>
function editRole(role) {
    document.getElementById('edit_id').value = role.id;
    document.getElementById('edit_display_name').value = role.display_name;
    document.getElementById('edit_is_active').checked = parseInt(role.is_active);
    document.getElementById('edit_is_public').checked = parseInt(role.is_public);
    document.getElementById('edit_vacancy_open').checked = parseInt(role.vacancy_open);

    const fields = JSON.parse(role.required_fields || '[]');
    document.querySelectorAll('#fieldsList input').forEach(input => {
        input.checked = fields.includes(input.value);
    });

    new bootstrap.Modal(document.getElementById('editRoleModal')).show();
}
</script>
