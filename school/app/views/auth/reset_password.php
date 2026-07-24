<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Set New Password — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
  :root { --primary: <?= $settings['color_primary'] ?? '#546B41' ?>; }
  body { min-height:100vh; background:#f8fafc; display:flex; align-items:center; justify-content:center; font-family:'Plus Jakarta Sans',sans-serif; padding:20px; }
  .card { border-radius:24px; padding:48px; max-width:440px; width:100%; box-shadow:0 25px 50px -12px rgba(0,0,0,.1); border:none; }
  .logo { width:64px;height:64px;background:var(--primary);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 24px; }
  .logo i { font-size:1.75rem;color:#fff; }
  .btn-primary-custom { background:var(--primary);color:#fff;border:none;padding:12px;border-radius:12px;font-weight:700;width:100%; }
  .btn-primary-custom:hover { filter:brightness(.9); }
  .form-control { border-radius:12px;padding:12px 16px;border:1px solid #e2e8f0; }
  .form-control:focus { border-color:var(--primary);box-shadow:0 0 0 4px color-mix(in srgb, var(--primary) 10%, transparent); }
</style>
</head>
<body>
<div class="card">
  <div class="logo"><i class="ri-shield-keyhole-line"></i></div>
  <h4 class="text-center fw-800 mb-1">Set New Password</h4>
  <p class="text-center text-muted small mb-4">Choose a strong password for your account.</p>

  <?php if (!empty($_SESSION['error'])): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($_SESSION['error']) ?></div>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>

  <form method="POST" action="<?= APP_URL ?>/reset-password">
    <?= $this->csrfField() ?>
    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
    <div class="mb-3">
      <label class="form-label fw-bold small">New Password</label>
      <input type="password" name="password" class="form-control" placeholder="Min 8 characters" minlength="8" required autofocus>
    </div>
    <div class="mb-3">
      <label class="form-label fw-bold small">Confirm Password</label>
      <input type="password" name="password_confirm" class="form-control" placeholder="Repeat password" required>
    </div>
    <button type="submit" class="btn-primary-custom btn mt-2">Update Password</button>
  </form>
  <div class="text-center mt-3">
    <a href="<?= APP_URL ?>/login" class="small text-decoration-none" style="color:var(--primary)">← Back to Login</a>
  </div>
</div>
</body>
</html>
