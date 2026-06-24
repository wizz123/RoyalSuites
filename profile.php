<?php
/* ============================================================
   The Royal Suites — Admin Panel
   profile.php  ·  Any admin can view/edit their own profile
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

$admin   = current_admin();
$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        if ($full_name === '') $errors[] = 'Full name is required.';

        if (empty($errors)) {
            try {
                db()->prepare("UPDATE admins SET full_name=?, phone=? WHERE id=?")
                     ->execute([$full_name, $phone, $admin['id']]);

                // Refresh session
                $stmt = db()->prepare("SELECT * FROM admins WHERE id=?");
                $stmt->execute([$admin['id']]);
                $row = $stmt->fetch();
                $_SESSION['admin']['full_name'] = $row['full_name'];

                flash('success', 'Profile updated successfully.');
                header('Location: profile.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Could not update profile. Please try again.';
            }
        }
    }

    if ($action === 'change_password') {
        $current_pw  = $_POST['current_password'] ?? '';
        $new_pw      = $_POST['new_password'] ?? '';
        $confirm_pw  = $_POST['confirm_password'] ?? '';

        if ($current_pw === '') $errors[] = 'Enter your current password.';
        if (strlen($new_pw) < 8) $errors[] = 'New password must be at least 8 characters.';
        if ($new_pw !== $confirm_pw) $errors[] = 'New passwords do not match.';

        if (empty($errors)) {
            try {
                $stmt = db()->prepare("SELECT password_hash FROM admins WHERE id=?");
                $stmt->execute([$admin['id']]);
                $row = $stmt->fetch();

                if (!password_verify($current_pw, $row['password_hash'])) {
                    $errors[] = 'Current password is incorrect.';
                } else {
                    $hash = password_hash($new_pw, PASSWORD_BCRYPT, ['cost' => 12]);
                    db()->prepare("UPDATE admins SET password_hash=? WHERE id=?")
                         ->execute([$hash, $admin['id']]);

                    db()->prepare(
                        "INSERT INTO audit_logs (admin_id,action,ip_address) VALUES (?,?,?)"
                    )->execute([$admin['id'], 'change_password', $_SERVER['REMOTE_ADDR'] ?? '']);

                    flash('success', 'Password changed successfully.');
                    header('Location: profile.php');
                    exit;
                }
            } catch (Exception $e) {
                $errors[] = 'Could not change password. Please try again.';
            }
        }
    }
}

// Fetch fresh admin data
try {
    $stmt = db()->prepare("SELECT * FROM admins WHERE id=?");
    $stmt->execute([$admin['id']]);
    $profile = $stmt->fetch();

    $created_by_name = '—';
    if ($profile['created_by']) {
        $s = db()->prepare("SELECT full_name FROM admins WHERE id=?");
        $s->execute([$profile['created_by']]);
        $cb = $s->fetch();
        if ($cb) $created_by_name = $cb['full_name'];
    }

    // Recent activity
    $activity = db()->prepare(
        "SELECT action, target, created_at FROM audit_logs WHERE admin_id=? ORDER BY created_at DESC LIMIT 8"
    );
    $activity->execute([$admin['id']]);
    $logs = $activity->fetchAll();
} catch (Exception $e) {
    $profile = $admin;
    $logs = [];
    $created_by_name = '—';
}

$is_super = is_super_admin();
$role_label = $is_super ? 'Super Admin' : 'Staff Admin';

render_head('My Profile');
?>
<div class="admin-layout">
  <?php render_sidebar('profile'); ?>

  <div class="page-content">
    <?php render_topbar('My profile', 'Manage your account details and password'); ?>

    <main class="main-area">

      <?php if (!empty($errors)): ?>
      <div class="info-bar danger" style="margin-bottom:16px;flex-direction:column;align-items:flex-start;gap:4px;">
        <?php foreach ($errors as $e): ?>
          <div><i class="ti ti-alert-circle" aria-hidden="true"></i> <?= h($e) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="profile-grid">

        <!-- Left column: identity card -->
        <div style="display:flex;flex-direction:column;gap:16px;">

          <div class="card">
            <div style="text-align:center;padding:16px 0 20px;">
              <div class="avatar <?= avatar_class($profile['role']) ?> avatar-lg"
                   style="margin:0 auto 12px;width:64px;height:64px;font-size:20px;">
                <?= h(initials($profile['full_name'])) ?>
              </div>
              <div style="font-size:17px;font-weight:500;color:var(--text-1);">
                <?= h($profile['full_name']) ?>
              </div>
              <div style="margin-top:6px;"><?= role_pill($profile['role']) ?></div>
            </div>

            <div class="section-divider"></div>

            <div>
              <div class="profile-info-row">
                <i class="ti ti-mail" style="font-size:15px;color:var(--text-3);" aria-hidden="true"></i>
                <span class="label">Email</span>
                <span class="value"><?= h($profile['email']) ?></span>
              </div>
              <div class="profile-info-row">
                <i class="ti ti-phone" style="font-size:15px;color:var(--text-3);" aria-hidden="true"></i>
                <span class="label">Phone</span>
                <span class="value"><?= h($profile['phone'] ?: '—') ?></span>
              </div>
              <div class="profile-info-row">
                <i class="ti ti-calendar" style="font-size:15px;color:var(--text-3);" aria-hidden="true"></i>
                <span class="label">Joined</span>
                <span class="value"><?= h(date('M j, Y', strtotime($profile['created_at']))) ?></span>
              </div>
              <?php if (!$is_super): ?>
              <div class="profile-info-row">
                <i class="ti ti-user-check" style="font-size:15px;color:var(--text-3);" aria-hidden="true"></i>
                <span class="label">Added by</span>
                <span class="value"><?= h($created_by_name) ?></span>
              </div>
              <?php endif; ?>
            </div>

            <?php if (!$is_super): ?>
            <div class="section-divider"></div>
            <div style="font-size:11px;color:var(--text-3);margin-bottom:8px;font-weight:500;">Your permissions</div>
            <div style="display:flex;flex-direction:column;gap:4px;">
              <?php
              $perm_map = [
                'can_approve_bookings'     => 'Approve / reject bookings',
                'can_manage_checkins'      => 'Manage check-ins',
                'can_handle_cancellations' => 'Handle cancellations',
              ];
              foreach ($perm_map as $key => $label):
                $on = (bool)$profile[$key];
              ?>
              <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text-2);">
                <i class="ti <?= $on ? 'ti-check' : 'ti-x' ?>"
                   style="font-size:13px;color:<?= $on ? 'var(--green)' : 'var(--red)' ?>;"
                   aria-hidden="true"></i>
                <?= h($label) ?>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>

          <!-- Recent activity -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">Recent activity</div>
            </div>
            <?php if (empty($logs)): ?>
              <p style="font-size:12px;color:var(--text-3);">No activity recorded yet.</p>
            <?php else: ?>
              <?php foreach ($logs as $log): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:0.5px solid var(--border);font-size:12px;">
                <div>
                  <span style="color:var(--text-1);"><?= h(ucwords(str_replace('_',' ',$log['action']))) ?></span>
                  <?php if ($log['target']): ?>
                    <span style="color:var(--text-3);"> · <?= h($log['target']) ?></span>
                  <?php endif; ?>
                </div>
                <span style="color:var(--text-3);white-space:nowrap;margin-left:12px;">
                  <?= h(date('M j, g:i a', strtotime($log['created_at']))) ?>
                </span>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

        </div>

        <!-- Right column: edit forms -->
        <div style="display:flex;flex-direction:column;gap:16px;">

          <!-- Update profile info -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">General information</div>
            </div>

            <form method="POST" action="profile.php" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_profile">

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="full_name">Full name</label>
                  <input class="form-input" type="text" id="full_name" name="full_name"
                         value="<?= h($_POST['full_name'] ?? $profile['full_name']) ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label" for="phone">Phone number</label>
                  <input class="form-input" type="tel" id="phone" name="phone"
                         value="<?= h($_POST['phone'] ?? $profile['phone']) ?>"
                         placeholder="+63 9XX XXX XXXX">
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Email address</label>
                <input class="form-input" type="email" value="<?= h($profile['email']) ?>"
                       disabled style="opacity:0.6;cursor:not-allowed;">
                <div style="font-size:11px;color:var(--text-3);margin-top:4px;">
                  Email cannot be changed here. Contact the Super Admin.
                </div>
              </div>

              <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                <button type="submit" class="btn btn-gold">
                  <i class="ti ti-check" aria-hidden="true"></i> Save changes
                </button>
              </div>
            </form>
          </div>

          <!-- Change password -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">Change password</div>
            </div>

            <form method="POST" action="profile.php" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_password">

              <div class="form-group">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-input" type="password" id="current_password"
                       name="current_password" placeholder="Enter current password"
                       autocomplete="current-password">
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="new_password">New password</label>
                  <input class="form-input" type="password" id="new_password"
                         name="new_password" placeholder="Min. 8 characters"
                         autocomplete="new-password">
                </div>
                <div class="form-group">
                  <label class="form-label" for="confirm_password">Confirm new password</label>
                  <input class="form-input" type="password" id="confirm_password"
                         name="confirm_password" placeholder="Repeat new password"
                         autocomplete="new-password">
                </div>
              </div>

              <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                <button type="submit" class="btn btn-gold">
                  <i class="ti ti-lock" aria-hidden="true"></i> Update password
                </button>
              </div>
            </form>
          </div>

        </div>
      </div>

    </main>
  </div>
</div>

<?php render_footer(); ?>
