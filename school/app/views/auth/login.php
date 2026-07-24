<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<!-- Google Fonts: Plus Jakarta Sans -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
  :root {
    --primary: <?= $settings['color_primary'] ?? '#546B41' ?>;
    --primary-dark: var(--primary-dark);
    --font-main: 'Plus Jakarta Sans', sans-serif;
  }
  body {
    min-height: 100vh;
    background-color: #f8fafc;
    background-image: 
      radial-gradient(at 0% 0%, color-mix(in srgb, var(--primary) 15%, transparent) 0px, transparent 50%),
      radial-gradient(at 100% 0%, color-mix(in srgb, var(--maroon) 10%, transparent) 0px, transparent 50%),
      radial-gradient(at 100% 100%, color-mix(in srgb, var(--primary) 10%, transparent) 0px, transparent 50%),
      radial-gradient(at 0% 100%, color-mix(in srgb, var(--maroon) 5%, transparent) 0px, transparent 50%);
    display: flex; align-items: center; justify-content: center;
    font-family: var(--font-main);
    padding: 20px;
  }
  .login-card {
    background: #ffffff;
    border-radius: 24px;
    padding: 48px;
    width: 100%; max-width: 440px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255,255,255,0.8);
    animation: fadeInScale 0.6s cubic-bezier(0.16, 1, 0.3, 1);
  }
  @keyframes fadeInScale { 
    from { transform: scale(0.95); opacity: 0; } 
    to { transform: scale(1); opacity: 1; } 
  }

  .school-logo {
    width: 64px; height: 64px;
    background: var(--primary);
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 10px 20px -5px color-mix(in srgb, var(--primary) 40%, transparent);
  }
  .school-logo i { font-size: 1.75rem; color: #fff; }
  .school-logo img { width: 40px; height: 40px; object-fit: contain; }

  .login-title { text-align: center; margin-bottom: 32px; }
  .login-title h4 { font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
  .login-title p  { color: #64748b; font-size: .9rem; margin-top: 8px; font-weight: 500; }

  .form-label { font-size: .85rem; font-weight: 700; color: #475569; margin-bottom: 8px; }
  .input-group-text { background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8; border-radius: 12px 0 0 12px; }
  .form-control { 
    background: #f8fafc; border: 1px solid #e2e8f0; 
    padding: 12px 16px; border-radius: 12px;
    font-size: .95rem; font-weight: 500;
  }
  .form-control:focus { 
    background: #fff; border-color: var(--primary); 
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary) 10%, transparent); 
  }

  .btn-login {
    width: 100%;
    background: var(--primary);
    color: #fff; border: none;
    padding: 14px; border-radius: 12px;
    font-weight: 700; font-size: 1rem;
    transition: all .2s;
    margin-top: 12px;
    box-shadow: 0 4px 6px -1px color-mix(in srgb, var(--primary) 20%, transparent);
  }
  .btn-login:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 10px 15px -3px color-mix(in srgb, var(--primary) 30%, transparent); }
  .btn-login:active { transform: scale(.98); }

  .alert-error {
    background: #fef2f2; border: 1px solid #fee2e2;
    color: #991b1b; border-radius: 12px; padding: 12px 16px;
    font-size: .85rem; font-weight: 600; margin-bottom: 24px;
    display: flex; align-items: center; gap: 8px;
    animation: shake .5s ease;
  }
  .alert-success {
    background: #f0fdf4; border: 1px solid #dcfce7;
    color: #166534; border-radius: 12px; padding: 12px 16px;
    font-size: .85rem; font-weight: 600; margin-bottom: 24px;
    display: flex; align-items: center; gap: 8px;
  }
  @keyframes shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-5px)} 40%{transform:translateX(5px)} 60%{transform:translateX(-5px)} 80%{transform:translateX(5px)} }

  .toggle-eye { cursor: pointer; color: #94a3b8; transition: color .2s; }
  .toggle-eye:hover { color: #64748b; }

  @media (max-width: 575px) {
    .login-card { padding: 28px 20px; }
    body { padding: 12px; }
  }
</style>
</head>
<body>
<div class="login-card">
  <div class="school-logo">
    <?php if (!empty($settings['school_logo'])): ?>
      <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="Logo">
    <?php else: ?>
      <i class="ri-school-line"></i>
    <?php endif; ?>
  </div>

  <div class="login-title">
    <h4><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h4>
    <p>Sign in to your dashboard</p>
    <div style="font-size:.8rem;color:#888;margin-top:-4px;line-height:1.4;">
      <?= htmlspecialchars($settings['school_address'] ?? '') ?>
      <?php if (!empty($settings['school_phone'])): ?><br><?= htmlspecialchars($settings['school_phone']) ?><?php endif; ?>
    </div>
  </div>

  <?php if (!empty($_SESSION['error'])): ?>
  <div class="alert-error"><i class="ri-error-warning-line"></i><?= htmlspecialchars($_SESSION['error']) ?></div>
  <?php unset($_SESSION['error']); endif; ?>

  <?php if (!empty($_SESSION['success'])): ?>
  <div class="alert-success"><i class="ri-checkbox-circle-line"></i><?= htmlspecialchars($_SESSION['success']) ?></div>
  <?php unset($_SESSION['success']); endif; ?>

  <form method="POST" action="<?= APP_URL ?>/login">
    <?= $this->csrfField() ?>
    <div class="mb-4">
      <label class="form-label" for="email">Gmail or Student ID</label>
      <div class="input-group">
        <span class="input-group-text"><i class="ri-user-line"></i></span>
        <input type="text" name="email" id="email" class="form-control" placeholder="Gmail or Student ID" required autofocus autocomplete="username"
               oninvalid="this.setCustomValidity('Enter your email or student ID')" oninput="this.setCustomValidity('')">
      </div>
    </div>

    <div class="mb-4">
      <div class="d-flex justify-content-between">
        <label class="form-label" for="password">Password</label>
        <a href="<?= APP_URL ?>/forgot-password" class="small fw-bold text-decoration-none" style="color:var(--primary);">Forgot your password?</a>
      </div>
      <div class="input-group">
        <span class="input-group-text"><i class="ri-lock-line"></i></span>
        <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required autocomplete="current-password"
               oninvalid="this.setCustomValidity('Enter your password')" oninput="this.setCustomValidity('')">
        <span class="input-group-text bg-light"><i class="ri-eye-off-line toggle-eye" id="togglePwd" role="button" tabindex="0" aria-label="Toggle password visibility"></i></span>
      </div>
    </div>

    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="remember" name="remember">
      <label class="form-check-label small fw-semibold text-muted" for="remember">Keep me signed in</label>
    </div>

    <button type="submit" class="btn-login" id="loginBtn">Sign In</button>
  </form>
</div>

<script>
const togglePwd = document.getElementById('togglePwd');
const pwdInput = document.getElementById('password');
const loginBtn = document.getElementById('loginBtn');

function togglePassword() {
  const isText = pwdInput.type === 'text';
  pwdInput.type = isText ? 'password' : 'text';
  togglePwd.className = isText ? 'ri-eye-off-line toggle-eye' : 'ri-eye-line toggle-eye';
  togglePwd.setAttribute('aria-label', isText ? 'Show password' : 'Hide password');
}

togglePwd.addEventListener('click', togglePassword);
togglePwd.addEventListener('keydown', function(e) {
  if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); togglePassword(); }
});

loginBtn.addEventListener('click', function() {
  this.disabled = true;
  this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing in…';
  this.form.submit();
});
</script>
</body>
</html>