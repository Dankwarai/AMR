<div class="page-header mb-4">
    <h4 class="mb-0"><i class="ri-history-line me-2 text-primary"></i>Login Activity</h4>
    <p class="text-muted mb-0">Audit trail of successful sign-ins/sign-outs, plus recent failed login attempts.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">Login &amp; Logout History</h6>
    </div>
    <div class="card-body p-4">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search name, email, or IP…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-primary-custom w-100">Search</button>
            </div>
            <?php if ($search !== ''): ?>
            <div class="col-md-2"><a href="<?= APP_URL ?>/settings/login-activity" class="btn btn-outline-secondary w-100">Reset</a></div>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead><tr><th>User</th><th>Email</th><th>Action</th><th>IP Address</th><th>Time</th></tr></thead>
                <tbody>
                    <?php if (empty($logins)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No login activity recorded.</td></tr>
                    <?php else: ?>
                    <?php foreach ($logins as $l): ?>
                    <tr>
                        <td><?= $l['user_id'] ? htmlspecialchars($l['first_name'].' '.$l['last_name']) : '<span class="text-muted">Deleted user</span>' ?></td>
                        <td><?= htmlspecialchars($l['email'] ?? '—') ?></td>
                        <td>
                            <span class="badge <?= $l['action'] === 'login' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= ucfirst($l['action']) ?>
                            </span>
                        </td>
                        <td><code><?= htmlspecialchars($l['ip_address'] ?? '—') ?></code></td>
                        <td><?= date('d M Y, g:ia', strtotime($l['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $totalPages = (int)ceil($total / $perPage); if ($totalPages > 1): ?>
        <div class="d-flex justify-content-between align-items-center mt-3">
            <span class="text-muted small"><?= $total ?> record<?= $total === 1 ? '' : 's' ?> — page <?= $page ?> of <?= $totalPages ?></span>
            <div class="d-flex gap-2">
                <?php if ($page > 1): ?>
                <a class="btn btn-sm btn-outline-secondary" href="?page=<?= $page - 1 ?><?= $search !== '' ? '&search='.urlencode($search) : '' ?>">Previous</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                <a class="btn btn-sm btn-outline-secondary" href="?page=<?= $page + 1 ?><?= $search !== '' ? '&search='.urlencode($search) : '' ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-danger"><i class="ri-error-warning-line me-1"></i>Recent Failed Login Attempts</h6>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead><tr><th>Identifier Attempted</th><th>IP Address</th><th>Time</th></tr></thead>
                <tbody>
                    <?php if (empty($failed)): ?>
                    <tr><td colspan="3" class="text-center py-4 text-muted">No failed attempts recorded.</td></tr>
                    <?php else: ?>
                    <?php foreach ($failed as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['identifier']) ?></td>
                        <td><code><?= htmlspecialchars($f['ip_address']) ?></code></td>
                        <td><?= date('d M Y, g:ia', strtotime($f['attempted_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
