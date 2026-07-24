<div class="page-header mb-4">
    <h4 class="mb-0"><i class="ri-key-2-line me-2 text-primary"></i>Your Recovery Codes</h4>
    <p class="text-muted mb-0">Save these somewhere safe. Each code can be used once to sign in if you lose access to your authenticator app. They will not be shown again.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="row g-2 font-monospace" style="font-size:1.05rem;">
                    <?php foreach ($codes as $c): ?>
                    <div class="col-6"><span class="badge bg-light text-dark px-3 py-2 w-100"><?= htmlspecialchars($c) ?></span></div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-outline-secondary fw-bold" onclick="copyCodes()"><i class="ri-file-copy-line me-1"></i>Copy All</button>
                    <a href="<?= APP_URL ?>/profile" class="btn btn-primary fw-bold">Done</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyCodes() {
    const codes = <?= json_encode($codes) ?>;
    navigator.clipboard.writeText(codes.join('\n'));
}
</script>
