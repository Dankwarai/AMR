<?php
try {
    $db = \models\Database::getInstance();
    $stmt = $db->query("SELECT `key`, `value` FROM system_settings WHERE `key` IN ('color_primary','color_maroon')");
    $s = []; while ($row = $stmt->fetch()) $s[$row['key']] = $row['value'];
    $primary = $s['color_primary'] ?? '#546B41';
    $maroon  = $s['color_maroon']  ?? '#800000';
} catch (\Throwable) {
    $primary = '#546B41';
    $maroon  = '#800000';
}
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>403 Forbidden</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head><body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f4f6f9;">
<div class="text-center">
  <h1 style="font-size:6rem;font-weight:800;color:<?= $maroon ?>;">403</h1>
  <p class="text-muted">You don't have permission to access this page.</p>
  <a href="<?= APP_URL ?>/dashboard" class="btn btn-sm" style="background:<?= $primary ?>;color:#fff;">Go Home</a>
</div></body></html>
