<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">Recurring Activities</h4>
            <p class="text-muted mb-0">Manage recurring section activities (e.g. Sport Day, Assembly). Shown on the timetable and dashboard.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newActivityModal">
            <i class="ri-add-line me-2"></i>Add Activity
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Activity</th>
                        <th>Section</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Recurring</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activities)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No activities yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($activities as $a): ?>
                    <tr>
                        <td class="ps-4"><span class="fw-bold"><?= htmlspecialchars($a['name']) ?></span></td>
                        <td><?= htmlspecialchars($a['section_name'] ?? 'School-wide') ?></td>
                        <td><?= htmlspecialchars($a['day'] ?? '—') ?></td>
                        <td>
                            <?php if ($a['start_time']): ?>
                                <?= date('g:ia', strtotime($a['start_time'])) ?><?= $a['end_time'] ? ' – ' . date('g:ia', strtotime($a['end_time'])) : '' ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= $a['is_recurring'] ? 'success' : 'secondary' ?>">
                                <?= $a['is_recurring'] ? 'Yes' : 'No' ?>
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-outline-primary" onclick="editActivity(<?= htmlspecialchars(json_encode($a)) ?>)">
                                <i class="ri-edit-line"></i>
                            </button>
                            <form id="del-activity-<?= $a['id'] ?>" method="POST" action="<?= APP_URL ?>/settings/activities/<?= $a['id'] ?>/delete" style="display:none;">
                                <?= $this->csrfField() ?>
                            </form>
                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-activity-<?= $a['id'] ?>'), <?= htmlspecialchars(json_encode($a['name']), ENT_QUOTES) ?>)">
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

<!-- New Activity Modal -->
<div class="modal fade" id="newActivityModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/activities/store" method="POST" class="modal-content">
        <?= $this->csrfField() ?>
            <div class="modal-header">
                <h5 class="modal-title">Add Activity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Activity Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Sport Day" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Section</label>
                    <select name="section_id" class="form-select">
                        <option value="">School-wide (all sections)</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Day</label>
                    <select name="day" class="form-select" required>
                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                            <option value="<?= $d ?>"<?= $d === 'Wednesday' ? ' selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_recurring" value="1" id="new_is_recurring" checked>
                    <label class="form-check-label" for="new_is_recurring">Recurring weekly</label>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Add Activity</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Activity Modal -->
<div class="modal fade" id="editActivityModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= APP_URL ?>/settings/activities/0/update" method="POST" class="modal-content" id="editActivityForm">
        <?= $this->csrfField() ?>
            <div class="modal-header">
                <h5 class="modal-title">Edit Activity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Activity Name</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Section</label>
                    <select name="section_id" id="edit_section_id" class="form-select">
                        <option value="">School-wide (all sections)</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Day</label>
                    <select name="day" id="edit_day" class="form-select" required>
                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                            <option value="<?= $d ?>"><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" id="edit_start_time" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" id="edit_end_time" class="form-control">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_recurring" value="1" id="edit_is_recurring">
                    <label class="form-check-label" for="edit_is_recurring">Recurring weekly</label>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function editActivity(activity) {
    document.getElementById('editActivityForm').action = '<?= APP_URL ?>/settings/activities/' + activity.id + '/update';
    document.getElementById('edit_name').value = activity.name;
    document.getElementById('edit_section_id').value = activity.section_id || '';
    document.getElementById('edit_day').value = activity.day;
    document.getElementById('edit_start_time').value = activity.start_time ? activity.start_time.slice(0,5) : '';
    document.getElementById('edit_end_time').value = activity.end_time ? activity.end_time.slice(0,5) : '';
    document.getElementById('edit_is_recurring').checked = parseInt(activity.is_recurring);
    new bootstrap.Modal(document.getElementById('editActivityModal')).show();
}
</script>
