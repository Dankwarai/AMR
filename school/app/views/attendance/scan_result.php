<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card text-center">
      <div class="card-body p-5">
        <div style="width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;
                    background:<?= $ok ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' ?>;">
          <i class="<?= $ok ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' ?>" style="font-size:2.2rem;color:<?= $ok ? '#10b981' : '#ef4444' ?>;"></i>
        </div>
        <h5 class="fw-bold mb-2"><?= $ok ? "You're checked in!" : 'Check-in failed' ?></h5>
        <p class="text-muted"><?= $message ?></p>
        <a href="<?= APP_URL ?>/dashboard" class="btn btn-primary-custom mt-2">Go to Dashboard</a>
      </div>
    </div>
  </div>
</div>
