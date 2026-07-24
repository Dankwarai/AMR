<?php
$placeholderHints = [
    'new_message'                   => ['sender_name', 'body_preview'],
    'application_status_contacted'  => [],
    'application_status_new'        => [],
    'new_application_admin'         => ['applicant_name', 'role_name', 'child_detail', 'score'],
    'exam_submitted_for_review'     => ['class_master_name', 'subject_name', 'class_name', 'note_suffix'],
];
?>
<div class="page-header mb-4">
    <h4 class="mb-0"><i class="ri-file-edit-line me-2 text-primary"></i>Notification Templates</h4>
    <p class="text-muted mb-0">Customize the wording of automatic notifications. Turn a template off to fall back to its built-in default.</p>
</div>

<div class="row g-4">
    <?php foreach ($templates as $t): ?>
    <?php $hints = $placeholderHints[$t['key']] ?? []; ?>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($t['label']) ?></h6>
                <span class="badge bg-<?= $t['is_active'] ? 'success' : 'secondary' ?>"><?= $t['is_active'] ? 'Active' : 'Disabled' ?></span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= APP_URL ?>/settings/notification-templates/<?= $t['id'] ?>/update">
                    <?= $this->csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Title</label>
                        <input type="text" name="title_template" class="form-control" value="<?= htmlspecialchars($t['title_template']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Body</label>
                        <textarea name="body_template" class="form-control" rows="3" required><?= htmlspecialchars($t['body_template']) ?></textarea>
                    </div>
                    <?php if (!empty($hints)): ?>
                    <p class="small text-muted mb-3">Available placeholders: <?php foreach ($hints as $h): ?><code class="me-1">{{<?= $h ?>}}</code><?php endforeach; ?></p>
                    <?php endif; ?>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_<?= $t['id'] ?>" <?= $t['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="active_<?= $t['id'] ?>">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold">Save</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
