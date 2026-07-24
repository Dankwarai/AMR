<?php
$status = $_GET['status'] ?? '';
$type   = $_GET['type']   ?? '';
$q      = $_GET['q']      ?? '';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-bold"><i class="ri-mail-line me-2" style="color:var(--primary)"></i>Email Center</h4>
        <p class="text-muted mb-0 small">Manage all outgoing communications</p>
    </div>
    <a href="<?= APP_URL ?>/emails/compose" class="btn-primary-custom">
        <i class="ri-edit-box-line me-2"></i>Compose
    </a>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['label'=>'Total Sent',       'value'=>$stats['sent']??0,              'icon'=>'ri-send-plane-fill',    'color'=>$settings['color_primary'] ?? '#546B41'],
        ['label'=>'Failed',           'value'=>$stats['failed']??0,            'icon'=>'ri-error-warning-fill', 'color'=>$settings['color_red'] ?? '#DC2626'],
        ['label'=>'Drafts',           'value'=>$stats['drafts']??0,            'icon'=>'ri-draft-line',         'color'=>'#6366f1'],
        ['label'=>'Total Recipients', 'value'=>$stats['total_recipients']??0,  'icon'=>'ri-group-fill',         'color'=>'#0ea5e9'],
    ];
    foreach ($cards as $c):
    ?>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:44px;height:44px;background:<?= $c['color'] ?>22">
                    <i class="<?= $c['icon'] ?> fs-5" style="color:<?= $c['color'] ?>"></i>
                </div>
                <div>
                    <div class="fw-bold fs-5 lh-1"><?= number_format($c['value']) ?></div>
                    <div class="text-muted small"><?= $c['label'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filters & Search -->
<div class="card border-0 shadow-sm mb-0">
    <div class="card-header bg-white py-3 border-bottom">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <form method="GET" action="" class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="ri-search-line text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 bg-light" placeholder="Search subject or recipient…" value="<?= htmlspecialchars($q) ?>">
                    <?php if ($status): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                    <?php if ($type):   ?><input type="hidden" name="type"   value="<?= htmlspecialchars($type) ?>"><?php endif; ?>
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                </form>
            </div>
            <div class="col-md-7 d-flex gap-2 justify-content-md-end flex-wrap">
                <?php
                $filters = [
                    ''       => 'All',
                    'sent'   => 'Sent',
                    'failed' => 'Failed',
                ];
                foreach ($filters as $val => $label):
                    $active = $status === $val;
                ?>
                <a href="?status=<?= $val ?><?= $q ? '&q='.urlencode($q) : '' ?>"
                   class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-outline-secondary' ?>"
                   style="<?= $active ? 'background:var(--primary);border-color:var(--primary)' : '' ?>">
                    <?= $label ?>
                </a>
                <?php endforeach; ?>
                <a href="?type=draft<?= $q ? '&q='.urlencode($q) : '' ?>"
                   class="btn btn-sm <?= $type==='draft' ? 'btn-primary' : 'btn-outline-secondary' ?>"
                   style="<?= $type==='draft' ? 'background:var(--primary);border-color:var(--primary)' : '' ?>">
                    <i class="ri-draft-line me-1"></i>Drafts
                </a>
                <?php if ($status || $type || $q): ?>
                <a href="?" class="btn btn-sm btn-outline-danger"><i class="ri-close-line"></i> Clear</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4" style="width:30px">
                            <input type="checkbox" class="form-check-input" id="checkAll">
                        </th>
                        <th>Recipient</th>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Sent By</th>
                        <th>Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emails as $e): ?>
                    <tr>
                        <td class="ps-4">
                            <input type="checkbox" class="form-check-input row-check" value="<?= $e['id'] ?>">
                        </td>
                        <td>
                            <div class="fw-semibold small"><?= htmlspecialchars($e['recipient_email']) ?></div>
                            <?php if (($e['recipient_count'] ?? 1) > 1): ?>
                            <span class="badge bg-light text-muted border small"><?= $e['recipient_count'] ?> recipients</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="text-truncate d-inline-block" style="max-width:220px" title="<?= htmlspecialchars($e['subject']) ?>">
                                <?= htmlspecialchars($e['subject']) ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $typeLabels = ['individual'=>'Individual','role'=>'Role Broadcast','class'=>'Class Broadcast','all'=>'All Users'];
                            $typeColors = ['individual'=>'secondary','role'=>'info','class'=>'warning','all'=>'dark'];
                            $rt = $e['recipient_type'] ?? 'individual';
                            ?>
                            <span class="badge bg-<?= $typeColors[$rt] ?? 'secondary' ?> bg-opacity-10 text-<?= $typeColors[$rt] ?? 'secondary' ?> border border-<?= $typeColors[$rt] ?? 'secondary' ?> border-opacity-25 small">
                                <?= $typeLabels[$rt] ?? ucfirst($rt) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (($e['type'] ?? 'sent') === 'draft'): ?>
                                <span class="badge bg-purple text-white" style="background:#6366f1">Draft</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-<?= $e['status']==='sent' ? 'success' : 'danger' ?>">
                                    <i class="ri-<?= $e['status']==='sent' ? 'check' : 'close' ?>-line me-1"></i><?= ucfirst($e['status']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small class="text-muted"><?= htmlspecialchars(trim(($e['first_name']??'') . ' ' . ($e['last_name']??''))) ?: '—' ?></small>
                        </td>
                        <td>
                            <small class="text-muted"><?= date('d M Y, H:i', strtotime($e['sent_at'])) ?></small>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-flex gap-1 justify-content-end">
                                <button class="btn btn-sm btn-outline-secondary" title="View"
                                        onclick="viewEmail(<?= htmlspecialchars(json_encode($e)) ?>)">
                                    <i class="ri-eye-line"></i>
                                </button>
                                <?php if (($e['type']??'sent') === 'draft'): ?>
                                <a href="<?= APP_URL ?>/emails/compose?draft=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Draft">
                                    <i class="ri-edit-line"></i>
                                </a>
                                <?php else: ?>
                                <a href="#" class="btn btn-sm btn-outline-success" title="Resend"
                                   onclick="confirmWarnHref('<?= APP_URL ?>/emails/resend/<?= $e['id'] ?>', 'Resend Email?', 'This email will be resent to the recipient.', 'Yes, resend'); return false;">
                                    <i class="ri-repeat-line"></i>
                                </a>
                                <?php endif; ?>
                                <a href="#" class="btn btn-sm btn-outline-danger" title="Delete"
                                   onclick="confirmDeleteHref('<?= APP_URL ?>/emails/delete/<?= $e['id'] ?>', 'Email Log #<?= $e['id'] ?>'); return false;">
                                    <i class="ri-delete-bin-line"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($emails)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="ri-mail-open-line fs-1 d-block mb-2 opacity-25"></i>
                            No emails found<?= ($status||$type||$q) ? ' matching your filters' : '' ?>.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($emails)): ?>
    <div class="card-footer bg-white py-2 px-4 d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= count($emails) ?> record(s)</small>
        <button class="btn btn-sm btn-outline-danger" id="bulkDeleteBtn" style="display:none" onclick="bulkDelete()">
            <i class="ri-delete-bin-line me-1"></i>Delete Selected
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- View Email Modal -->
<div class="modal fade" id="emailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="view_subject"></h5>
                    <small class="text-muted" id="view_meta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="view_frame" style="width:100%;height:480px;border:none;"></iframe>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <a id="view_resend_btn" href="#" class="btn btn-sm btn-outline-success">
                    <i class="ri-repeat-line me-1"></i>Resend
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Select all
document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked);
    toggleBulkBtn();
});
document.querySelectorAll('.row-check').forEach(c => c.addEventListener('change', toggleBulkBtn));
function toggleBulkBtn() {
    const any = [...document.querySelectorAll('.row-check')].some(c => c.checked);
    document.getElementById('bulkDeleteBtn').style.display = any ? '' : 'none';
}
function bulkDelete() {
    const ids = [...document.querySelectorAll('.row-check:checked')].map(c => c.value);
    if (!ids.length || !confirm(`Delete ${ids.length} selected log(s)?`)) return;
    ids.forEach(id => {
        const f = document.createElement('form');
        f.method = 'GET'; f.action = '<?= APP_URL ?>/emails/delete/' + id;
        document.body.appendChild(f); f.submit();
    });
}

function viewEmail(e) {
    document.getElementById('view_subject').textContent = e.subject;
    document.getElementById('view_meta').textContent =
        'To: ' + e.recipient_email + '  ·  ' + (e.sent_at ? new Date(e.sent_at).toLocaleString() : '');
    const frame = document.getElementById('view_frame');
    frame.srcdoc = e.body || '<p style="padding:20px;color:#888">No content.</p>';
    document.getElementById('view_resend_btn').href = '<?= APP_URL ?>/emails/resend/' + e.id;
    if ((e.type || 'sent') === 'draft') document.getElementById('view_resend_btn').style.display = 'none';
    else document.getElementById('view_resend_btn').style.display = '';
    new bootstrap.Modal(document.getElementById('emailModal')).show();
}
</script>
