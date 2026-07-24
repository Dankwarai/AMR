<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 Page Not Found — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
  :root {
    --primary: <?= $settings['color_primary'] ?? '#546B41' ?>;
    --font-main: 'Plus Jakarta Sans', sans-serif;
  }
  body {
    min-height: 100vh;
    background-color: #f8fafc;
    display: flex; align-items: center; justify-content: center;
    font-family: var(--font-main);
    padding: 20px;
    text-align: center;
  }
  .error-container {
    max-width: 500px;
    padding: 40px;
    background: #fff;
    border-radius: 32px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05);
  }
  .error-code {
    font-size: 8rem;
    font-weight: 800;
    line-height: 1;
    color: var(--primary);
    margin-bottom: 1rem;
    letter-spacing: -0.05em;
  }
  .error-title {
    font-weight: 700;
    font-size: 1.5rem;
    color: #0f172a;
    margin-bottom: 1rem;
  }
  .error-desc {
    color: #64748b;
    margin-bottom: 2rem;
    font-weight: 500;
  }
  .btn-home {
    background: var(--primary);
    color: #fff;
    padding: 12px 32px;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s;
  }
  .btn-home:hover {
    color: #fff;
    filter: brightness(0.9);
    transform: translateY(-2px);
  }
</style>
</head>
<body>
<div class="error-container">
  <div class="error-code">404</div>
  <h1 class="error-title">Oops! Page Missing</h1>
  <p class="error-desc">The page you're looking for doesn't exist or has been moved. Let's get you back on track.</p>
  <a href="<?= APP_URL ?>/dashboard" class="btn-home">
    <i class="ri-home-4-line"></i>
    Back to Dashboard
  </a>
</div>
</body>
</html>
