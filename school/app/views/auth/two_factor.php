<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Two-Factor Verification — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
  :root { --primary: <?= $settings['color_primary'] ?? '#546B41' ?>; --primary-dark: var(--primary-dark); --font-main: 'Plus Jakarta Sans', sans-serif; }
  body { min-height:100vh; background-color:#f8fafc; display:flex; align-items:center; justify-content:center; font-family:var(--font-main); padding:20px; }
  .login-card { background:#fff; border-radius:24px; padding:48px; width:100%; max-width:440px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.1); }
  .school-logo { width:64px; height:64px; background:var(--primary); border-radius:16px; display:flex; align-items:center; justify-content:center; margin:0 auto 24px; }
  .school-logo i { font-size:1.75rem; color:#fff; }
  .login-title { text-align:center; margin-bottom:28px; }
  .login-title h4 { font-weight:800; color:#0f172a; margin:0; }
  .login-title p { color:#64748b; font-size:.9rem; margin-top:8px; }
  .form-label { font-size:.85rem; font-weight:700; color:#475569; margin-bottom:8px; }
  .form-control { background:#f8fafc; border:1px solid #e2e8f0; padding:12px 16px; border-radius:12px; font-size:1.3rem; letter-spacing:.3em; text-align:center; font-weight:700; }
  .form-control:focus { background:#fff; border-color:var(--primary); box-shadow:0 0 0 4px color-mix(in srgb, var(--primary) 10%, transparent); }
  .btn-login { width:100%; background:var(--primary); color:#fff; border:none; padding:14px; border-radius:12px; font-weight:700; margin-top:8px; }
  .btn-login:hover { background:var(--primary-dark); color:#fff; }
  .alert-error { background:#fef2f2; border:1px solid #fee2e2; color:#991b1b; border-radius:12px; padding:12px 16px; font-size:.85rem; font-weight:600; margin-bottom:20px; }
  .toggle-link { text-align:center; margin-top:20px; font-size:.85rem; }
  .toggle-link a { color:var(--primary); font-weight:700; text-decoration:none; cursor:pointer; }
</style>
</head>
<body>
<div class="login-card">
  <div class="school-logo"><i class="ri-shield-keyhole-line"></i></div>
  <div class="login-title">
    <h4>Two-Factor Verification</h4>
    <p>Enter the 6-digit code from your authenticator app</p>
  </div>

  <?php if (!empty($_SESSION['error'])): ?>
  <div class="alert-error"><i class="ri-error-warning-line"></i> <?= htmlspecialchars($_SESSION['error']) ?></div>
  <?php unset($_SESSION['error']); endif; ?>

  <form method="POST" action="<?= APP_URL ?>/login/2fa/verify" id="codeForm">
    <?= $this->csrfField() ?>
    <div class="mb-3">
      <label class="form-label">Authentication Code</label>
      <input type="text" name="code" class="form-control" maxlength="6" inputmode="numeric" pattern="[0-9]*" placeholder="000000" required autofocus>
    </div>
    <button type="submit" class="btn-login">Verify</button>
  </form>

  <form method="POST" action="<?= APP_URL ?>/login/2fa/recovery" id="recoveryForm" style="display:none;">
    <?= $this->csrfField() ?>
    <div class="mb-3">
      <label class="form-label">Recovery Code</label>
      <input type="text" name="recovery_code" class="form-control" style="letter-spacing:.1em;font-size:1.1rem;" placeholder="XXXX-XXXX" required>
    </div>
    <button type="submit" class="btn-login">Use Recovery Code</button>
  </form>

  <div class="toggle-link">
    <a id="toggleLink" onclick="toggleForm()">Lost your device? Use a recovery code</a>
  </div>
</div>
<script>
function toggleForm() {
  const codeForm = document.getElementById('codeForm');
  const recoveryForm = document.getElementById('recoveryForm');
  const link = document.getElementById('toggleLink');
  const usingRecovery = recoveryForm.style.display !== 'none';
  codeForm.style.display = usingRecovery ? 'block' : 'none';
  recoveryForm.style.display = usingRecovery ? 'none' : 'block';
  link.textContent = usingRecovery ? 'Lost your device? Use a recovery code' : 'Have your device back? Enter a code instead';
}
</script>
</body>
</html>
