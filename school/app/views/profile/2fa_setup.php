<div class="page-header mb-4">
    <h4 class="mb-0"><i class="ri-shield-keyhole-line me-2 text-primary"></i>Set Up Two-Factor Authentication</h4>
    <p class="text-muted mb-0">Add an authenticator app (Google Authenticator, Authy, 1Password, etc.) as a second login step.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">1. Add this account to your authenticator app</h6></div>
            <div class="card-body p-4">
                <p class="text-muted small">Your app doesn't need to scan a QR code — just choose <strong>"Enter a setup key"</strong> (or similar) and type in the key below.</p>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Account</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($settings['school_name'] ?? 'School') ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Setup Key</label>
                    <div class="input-group">
                        <input type="text" id="secretField" class="form-control font-monospace" value="<?= htmlspecialchars(chunk_split($secret, 4, ' ')) ?>" readonly style="letter-spacing:.05em;">
                        <button type="button" class="btn btn-outline-secondary" onclick="copySecret()"><i class="ri-file-copy-line"></i></button>
                    </div>
                    <small class="text-muted">Time-based, 6 digits, 30-second refresh.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">2. Confirm the code</h6></div>
            <div class="card-body p-4">
                <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger small"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); endif; ?>
                <form method="POST" action="<?= APP_URL ?>/profile/2fa/enable">
                    <?= $this->csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">6-Digit Code</label>
                        <input type="text" name="code" class="form-control text-center" style="font-size:1.4rem;letter-spacing:.3em;" maxlength="6" inputmode="numeric" pattern="[0-9]*" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Enable Two-Factor Authentication</button>
                    <a href="<?= APP_URL ?>/profile" class="btn btn-outline-secondary w-100 fw-bold mt-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function copySecret() {
    const field = document.getElementById('secretField');
    navigator.clipboard.writeText(field.value.replace(/\s+/g, ''));
    field.classList.add('border-success');
    setTimeout(() => field.classList.remove('border-success'), 1000);
}
</script>
