<div class="page-header mb-4">
    <div class="d-flex align-items-center gap-3">
        <div style="width:60px; height:60px; background:var(--primary); color:#fff; border-radius:15px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; font-weight:800; box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent);">
            <?php if (!empty($profileUser['avatar'])): ?>
                <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($profileUser['avatar']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:15px;" alt="Avatar">
            <?php else: ?>
                <?= strtoupper(substr($profileUser['first_name'], 0, 1)) ?>
            <?php endif; ?>
        </div>
        <div>
            <h4 class="mb-0"><?= htmlspecialchars(($profileUser['first_name'] ?? '') . ' ' . ($profileUser['last_name'] ?? '')) ?></h4>
            <p class="text-muted mb-0"><?= ucfirst(str_replace('_', ' ', $profileUser['role'] ?? 'User')) ?> Profile</p>
        </div>
    </div>
</div>

<?php if (empty($profileUser['email_verified_at'])): ?>
<div class="alert alert-warning d-flex align-items-center justify-content-between mb-4">
    <div><i class="ri-mail-unread-line me-2"></i>Your email address is not verified yet.</div>
    <form method="POST" action="<?= APP_URL ?>/verify-email/resend" class="m-0">
        <?= $this->csrfField() ?>
        <button type="submit" class="btn btn-sm btn-warning fw-bold">Resend Verification Email</button>
    </form>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Editable Profile for All Users -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="ri-user-settings-line me-2 text-primary"></i>Basic Information</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= APP_URL ?>/save-profile" enctype="multipart/form-data">
                    <?= $this->csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($profileUser['username'] ?? '') ?>" placeholder="Display name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Gmail Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($profileUser['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($profileUser['first_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($profileUser['last_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($profileUser['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Avatar</label>
                            <input type="file" name="avatar" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Bio / About Section</label>
                            <textarea name="bio" class="form-control" rows="3" placeholder="Tell us something about yourself..."><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($profileUser['date_of_birth'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select Gender</option>
                                <option value="male" <?= ($profileUser['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= ($profileUser['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= ($profileUser['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Country</label>
                            <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($profileUser['country'] ?? '') ?>" placeholder="e.g. Nigeria">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">City</label>
                            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($profileUser['city'] ?? '') ?>" placeholder="e.g. Lagos">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Security Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="ri-lock-2-line me-2 text-primary"></i>Security</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= APP_URL ?>/update-password">
                    <?= $this->csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <hr class="my-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-outline-primary w-100 fw-bold">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Two-Factor Authentication -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="ri-shield-keyhole-line me-2 text-primary"></i>Two-Factor Authentication</h6>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($profileUser['totp_enabled'])): ?>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-success">Enabled</span>
                        <span class="text-muted small">Your account is protected with an authenticator app.</span>
                    </div>
                    <button class="btn btn-outline-secondary w-100 fw-bold mb-2" data-bs-toggle="modal" data-bs-target="#regenCodesModal">
                        <i class="ri-refresh-line me-1"></i>Regenerate Recovery Codes
                    </button>
                    <button class="btn btn-outline-danger w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#disable2faModal">
                        <i class="ri-shield-cross-line me-1"></i>Disable
                    </button>
                <?php else: ?>
                    <p class="text-muted small mb-3">Add an extra layer of security to your account using an authenticator app.</p>
                    <a href="<?= APP_URL ?>/profile/2fa/setup" class="btn btn-primary w-100 fw-bold">
                        <i class="ri-add-line me-1"></i>Enable Two-Factor Authentication
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Activity Summary (Optional) -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="mb-3 fw-bold">Last Activity</h6>
                <div class="d-flex align-items-center gap-3">
                    <div style="padding: 10px; background: #f0fdf4; color: #166534; border-radius: 8px;">
                        <i class="ri-login-circle-line"></i>
                    </div>
                    <div>
                        <p class="small text-muted mb-0">Last Login</p>
                        <p class="fw-bold mb-0"><?= !empty($profileUser['last_login']) ? date('d M, H:i', strtotime($profileUser['last_login'])) : 'Never' ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($profileUser['totp_enabled'])): ?>
<!-- Disable 2FA Modal -->
<div class="modal fade" id="disable2faModal" tabindex="-1">
  <div class="modal-dialog">
    <form action="<?= APP_URL ?>/profile/2fa/disable" method="POST" class="modal-content">
    <?= $this->csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title">Disable Two-Factor Authentication</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small">This will remove the extra login step. Confirm your password to continue.</p>
        <label class="form-label small fw-bold">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <div class="modal-footer border-0">
        <button type="submit" class="btn btn-danger w-100 py-2 fw-bold">Disable</button>
      </div>
    </form>
  </div>
</div>

<!-- Regenerate Recovery Codes Modal -->
<div class="modal fade" id="regenCodesModal" tabindex="-1">
  <div class="modal-dialog">
    <form action="<?= APP_URL ?>/profile/2fa/recovery-codes/regenerate" method="POST" class="modal-content">
    <?= $this->csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title">Regenerate Recovery Codes</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small">Your old recovery codes will stop working. Confirm your password to continue.</p>
        <label class="form-label small fw-bold">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <div class="modal-footer border-0">
        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Regenerate</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
