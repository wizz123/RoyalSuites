<?php
/* ============================================================
   The Royal Suites — Admin Panel
   admins.php  ·  Super Admin: manage staff admin accounts
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_super_admin();

$current = current_admin();
$errors  = [];
$mode    = $_GET['mode'] ?? 'list';   // list | add | edit
$edit_id = (int)($_GET['id'] ?? 0);
$edit_admin = null;

/* ── POST: Create ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    /* Add new staff admin */
    if ($action === 'add') {
        $full_name  = trim($_POST['full_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $password   = $_POST['password'] ?? '';
        $p_bookings = isset($_POST['can_approve_bookings'])      ? 1 : 0;
        $p_checkins = isset($_POST['can_manage_checkins'])       ? 1 : 0;
        $p_cancel   = isset($_POST['can_handle_cancellations'])  ? 1 : 0;

        if ($full_name === '') $errors[] = 'Full name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';

        if (empty($errors)) {
            try {
                $stmt = db()->prepare("SELECT id FROM admins WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'An account with this email already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    db()->prepare(
                        "INSERT INTO admins
                         (full_name, email, phone, password_hash, role, status,
                          can_approve_bookings, can_manage_checkins, can_handle_cancellations, created_by)
                         VALUES (?,?,?,?,'staff_admin','active',?,?,?,?)"
                    )->execute([
                        $full_name, $email, $phone, $hash,
                        $p_bookings, $p_checkins, $p_cancel,
                        $current['id']
                    ]);

                    db()->prepare(
                        "INSERT INTO audit_logs (admin_id,action,target,ip_address)
                         VALUES (?,?,?,?)"
                    )->execute([
                        $current['id'], 'create_admin',
                        "staff admin: {$email}",
                        $_SERVER['REMOTE_ADDR'] ?? ''
                    ]);

                    flash('success', 'Staff admin "' . $full_name . '" created successfully.');
                    header('Location: admins.php');
                    exit;
                }
            } catch (Exception $e) {
                $errors[] = 'A system error occurred. Please try again.';
            }
        }
        $mode = 'add';

    /* Update staff admin */
    } elseif ($action === 'edit') {
        $uid        = (int)$_POST['admin_id'];
        $full_name  = trim($_POST['full_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $password   = $_POST['password'] ?? '';
        $p_bookings = isset($_POST['can_approve_bookings'])     ? 1 : 0;
        $p_checkins = isset($_POST['can_manage_checkins'])      ? 1 : 0;
        $p_cancel   = isset($_POST['can_handle_cancellations']) ? 1 : 0;

        if ($full_name === '') $errors[] = 'Full name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($password !== '' && strlen($password) < 8) $errors[] = 'New password must be at least 8 characters.';

        if (empty($errors)) {
            try {
                $stmt = db()->prepare("SELECT id FROM admins WHERE email=? AND id != ?");
                $stmt->execute([$email, $uid]);
                if ($stmt->fetch()) {
                    $errors[] = 'Another account uses this email.';
                } else {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                        db()->prepare(
                            "UPDATE admins SET full_name=?,email=?,phone=?,password_hash=?,
                             can_approve_bookings=?,can_manage_checkins=?,can_handle_cancellations=?
                             WHERE id=? AND role='staff_admin'"
                        )->execute([$full_name,$email,$phone,$hash,$p_bookings,$p_checkins,$p_cancel,$uid]);
                    } else {
                        db()->prepare(
                            "UPDATE admins SET full_name=?,email=?,phone=?,
                             can_approve_bookings=?,can_manage_checkins=?,can_handle_cancellations=?
                             WHERE id=? AND role='staff_admin'"
                        )->execute([$full_name,$email,$phone,$p_bookings,$p_checkins,$p_cancel,$uid]);
                    }

                    db()->prepare(
                        "INSERT INTO audit_logs (admin_id,action,target,ip_address) VALUES (?,?,?,?)"
                    )->execute([
                        $current['id'], 'edit_admin',
                        "admin id:{$uid}",
                        $_SERVER['REMOTE_ADDR'] ?? ''
                    ]);

                    flash('success', "Account updated successfully.");
                    header('Location: admins.php');
                    exit;
                }
            } catch (Exception $e) {
                $errors[] = 'A system error occurred. Please try again.';
            }
        }
        $mode    = 'edit';
        $edit_id = $uid;

    /* Suspend / unsuspend */
    } elseif ($action === 'suspend') {
        $uid        = (int)$_POST['admin_id'];
        $new_status = $_POST['new_status'] ?? 'suspended';
        db()->prepare("UPDATE admins SET status=? WHERE id=? AND role='staff_admin'")->execute([$new_status, $uid]);
        $label = $new_status === 'active' ? 'reactivated' : 'suspended';
        flash('success', "Account {$label}.");
        header('Location: admins.php');
        exit;

    /* Delete */
    } elseif ($action === 'delete') {
        $uid = (int)$_POST['admin_id'];
        db()->prepare("DELETE FROM admins WHERE id=? AND role='staff_admin'")->execute([$uid]);
        db()->prepare(
            "INSERT INTO audit_logs (admin_id,action,target,ip_address) VALUES (?,?,?,?)"
        )->execute([
            $current['id'], 'delete_admin',
            "admin id:{$uid}",
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
        flash('success', 'Admin account removed.');
        header('Location: admins.php');
        exit;
    }
}

/* ── Fetch staff list ─────────────────────────────────────── */
try {
    $staff_list = db()->query(
        "SELECT * FROM admins WHERE role='staff_admin' ORDER BY created_at ASC"
    )->fetchAll();
} catch (Exception $e) {
    $staff_list = [];
}

/* ── Fetch admin to edit ──────────────────────────────────── */
if ($mode === 'edit' && $edit_id > 0) {
    try {
        $stmt = db()->prepare("SELECT * FROM admins WHERE id=? AND role='staff_admin'");
        $stmt->execute([$edit_id]);
        $edit_admin = $stmt->fetch();
    } catch (Exception $e) {}
    if (!$edit_admin) { $mode = 'list'; }
}

render_head('Admin Accounts');
?>
<div class="admin-layout">
  <?php render_sidebar('admins'); ?>

  <div class="page-content">
    <?php render_topbar('Admin accounts', 'Manage staff admin accounts and permissions'); ?>

    <main class="main-area">

      <!-- Tab nav -->
      <div style="display:flex;gap:6px;margin-bottom:20px;">
        <a href="admins.php" class="btn <?= $mode==='list' ? 'btn-gold' : '' ?>">
          <i class="ti ti-users" aria-hidden="true"></i> Staff list
        </a>
        <a href="admins.php?mode=add" class="btn <?= $mode==='add' ? 'btn-gold' : '' ?>">
          <i class="ti ti-user-plus" aria-hidden="true"></i> Add staff admin
        </a>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="info-bar danger" style="margin-bottom:16px;flex-direction:column;align-items:flex-start;gap:4px;">
        <?php foreach ($errors as $e): ?>
          <div><i class="ti ti-alert-circle" aria-hidden="true"></i> <?= h($e) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- ════ LIST ════ -->
      <?php if ($mode === 'list'): ?>

      <div class="card" style="padding:0;">
        <div class="card-header" style="padding:18px 24px 0;">
          <div>
            <div class="card-title">All admin accounts</div>
            <div class="card-subtitle"><?= count($staff_list) + 1 ?> total · 1 super admin · <?= count($staff_list) ?> staff</div>
          </div>
          <a href="admins.php?mode=add" class="btn btn-gold btn-sm">
            <i class="ti ti-user-plus" aria-hidden="true"></i> Add staff admin
          </a>
        </div>

        <table class="data-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th style="padding-left:24px;">Admin</th>
              <th>Role</th>
              <th>Phone</th>
              <th>Permissions</th>
              <th>Status</th>
              <th>Added</th>
              <th style="padding-right:24px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <!-- Super admin row (current user, non-editable) -->
            <tr>
              <td style="padding-left:24px;">
                <div class="guest-cell">
                  <div class="avatar avatar-gold" style="width:34px;height:34px;font-size:12px;">
                    <?= h(initials($current['full_name'])) ?>
                  </div>
                  <div>
                    <div class="guest-name"><?= h($current['full_name']) ?></div>
                    <div class="guest-email"><?= h($current['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= role_pill('super_admin') ?></td>
              <td style="font-size:12px;color:var(--text-3);">—</td>
              <td><span style="font-size:11px;color:var(--text-3);">Full access</span></td>
              <td><div style="display:flex;align-items:center;gap:6px;"><div class="status-dot dot-active"></div><span style="font-size:12px;">Active</span></div></td>
              <td style="font-size:12px;color:var(--text-3);">Owner</td>
              <td style="padding-right:24px;">
                <a href="profile.php" class="btn btn-sm">
                  <i class="ti ti-edit" aria-hidden="true"></i> Edit profile
                </a>
              </td>
            </tr>

            <?php foreach ($staff_list as $s): ?>
            <tr>
              <td style="padding-left:24px;">
                <div class="guest-cell">
                  <div class="avatar avatar-blue" style="width:34px;height:34px;font-size:12px;">
                    <?= h(initials($s['full_name'])) ?>
                  </div>
                  <div>
                    <div class="guest-name"><?= h($s['full_name']) ?></div>
                    <div class="guest-email"><?= h($s['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= role_pill('staff_admin') ?></td>
              <td style="font-size:12px;color:var(--text-2);"><?= h($s['phone'] ?: '—') ?></td>
              <td>
                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                  <?php if ($s['can_approve_bookings']): ?><span class="pill pill-approved" style="font-size:9px;">Bookings</span><?php endif; ?>
                  <?php if ($s['can_manage_checkins']): ?><span class="pill pill-approved" style="font-size:9px;">Check-ins</span><?php endif; ?>
                  <?php if ($s['can_handle_cancellations']): ?><span class="pill pill-approved" style="font-size:9px;">Cancellations</span><?php endif; ?>
                  <?php if (!$s['can_approve_bookings'] && !$s['can_manage_checkins'] && !$s['can_handle_cancellations']): ?>
                    <span style="font-size:11px;color:var(--text-3);">None</span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:6px;">
                  <div class="status-dot <?= $s['status']==='active' ? 'dot-active' : 'dot-inactive' ?>"></div>
                  <span class="pill <?= $s['status']==='active' ? 'pill-active' : 'pill-suspended' ?>">
                    <?= h(ucfirst($s['status'])) ?>
                  </span>
                </div>
              </td>
              <td style="font-size:12px;color:var(--text-3);">
                <?= h(date('M j, Y', strtotime($s['created_at']))) ?>
              </td>
              <td style="padding-right:24px;">
                <div style="display:flex;gap:4px;">
                  <a href="admins.php?mode=edit&id=<?= (int)$s['id'] ?>" class="icon-btn" title="Edit">
                    <i class="ti ti-edit" style="font-size:14px;" aria-hidden="true"></i>
                  </a>

                  <form method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action"    value="suspend">
                    <input type="hidden" name="admin_id"  value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= $s['status']==='active' ? 'suspended' : 'active' ?>">
                    <button type="submit" class="icon-btn"
                            title="<?= $s['status']==='active' ? 'Suspend' : 'Reactivate' ?>"
                            onclick="return confirm('<?= $s['status']==='active' ? 'Suspend this admin?' : 'Reactivate this admin?' ?>')">
                      <i class="ti <?= $s['status']==='active' ? 'ti-ban' : 'ti-refresh' ?>"
                         style="font-size:14px;" aria-hidden="true"></i>
                    </button>
                  </form>

                  <form method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action"   value="delete">
                    <input type="hidden" name="admin_id" value="<?= (int)$s['id'] ?>">
                    <button type="submit" class="icon-btn danger" title="Remove"
                            onclick="return confirm('Permanently remove <?= h(addslashes($s['full_name'])) ?>? This cannot be undone.')">
                      <i class="ti ti-trash" style="font-size:14px;" aria-hidden="true"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>

            <?php if (empty($staff_list)): ?>
            <tr>
              <td colspan="7" style="text-align:center;padding:32px;color:var(--text-3);">
                No staff admins yet.
                <a href="admins.php?mode=add" style="color:var(--gold-dark);margin-left:6px;">Add one →</a>
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="info-bar info" style="margin-top:14px;">
        <i class="ti ti-shield-lock" aria-hidden="true"></i>
        Only Super Admins can add, suspend, or remove staff admin accounts. All changes are recorded in audit logs.
      </div>

      <!-- ════ ADD FORM ════ -->
      <?php elseif ($mode === 'add'): ?>

      <div style="max-width:540px;">
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">New staff admin</div>
              <div class="card-subtitle">The account will be active immediately upon creation.</div>
            </div>
          </div>

          <form method="POST" action="admins.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="full_name">Full name</label>
                <input class="form-input" type="text" id="full_name" name="full_name"
                       value="<?= h($_POST['full_name'] ?? '') ?>" placeholder="e.g. Maria Santos" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="phone">Phone number</label>
                <input class="form-input" type="tel" id="phone" name="phone"
                       value="<?= h($_POST['phone'] ?? '') ?>" placeholder="+63 9XX XXX XXXX">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="email">Email address</label>
              <input class="form-input" type="email" id="email" name="email"
                     value="<?= h($_POST['email'] ?? '') ?>" placeholder="staff@royalsuites.ph" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="password">Password</label>
              <input class="form-input" type="password" id="password" name="password"
                     placeholder="Min. 8 characters" required autocomplete="new-password">
            </div>

            <div class="section-divider"></div>

            <div style="font-size:12px;font-weight:500;color:var(--text-2);margin-bottom:10px;">
              Permissions
            </div>
            <div class="perm-list">
              <div class="perm-row">
                <div class="perm-label">
                  <i class="ti ti-calendar-check" style="font-size:15px;" aria-hidden="true"></i>
                  Approve / reject bookings
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" name="can_approve_bookings" value="1"
                         <?= (($_POST['can_approve_bookings'] ?? '1') === '1') ? 'checked' : '' ?>>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="perm-row">
                <div class="perm-label">
                  <i class="ti ti-door-enter" style="font-size:15px;" aria-hidden="true"></i>
                  Manage check-ins
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" name="can_manage_checkins" value="1"
                         <?= (($_POST['can_manage_checkins'] ?? '1') === '1') ? 'checked' : '' ?>>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="perm-row">
                <div class="perm-label">
                  <i class="ti ti-calendar-x" style="font-size:15px;" aria-hidden="true"></i>
                  Handle cancellations
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" name="can_handle_cancellations" value="1"
                         <?= isset($_POST['can_handle_cancellations']) ? 'checked' : '' ?>>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="perm-row locked">
                <div class="perm-label">
                  <i class="ti ti-users" style="font-size:15px;" aria-hidden="true"></i>
                  Manage admin accounts
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" disabled>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="perm-row locked">
                <div class="perm-label">
                  <i class="ti ti-chart-bar" style="font-size:15px;" aria-hidden="true"></i>
                  View analytics &amp; reports
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" disabled>
                  <span class="toggle-track"></span>
                </label>
              </div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;padding-top:16px;border-top:0.5px solid var(--border);">
              <a href="admins.php" class="btn">Cancel</a>
              <button type="submit" class="btn btn-gold">
                <i class="ti ti-user-plus" aria-hidden="true"></i> Create account
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- ════ EDIT FORM ════ -->
      <?php elseif ($mode === 'edit' && $edit_admin): ?>

      <div style="max-width:540px;">
        <div class="card">
          <div class="card-header">
            <div style="display:flex;align-items:center;gap:12px;">
              <div class="avatar avatar-blue avatar-lg">
                <?= h(initials($edit_admin['full_name'])) ?>
              </div>
              <div>
                <div class="card-title"><?= h($edit_admin['full_name']) ?></div>
                <div style="display:flex;gap:6px;margin-top:4px;">
                  <?= role_pill('staff_admin') ?>
                  <span class="pill <?= $edit_admin['status']==='active' ? 'pill-active' : 'pill-suspended' ?>">
                    <?= h(ucfirst($edit_admin['status'])) ?>
                  </span>
                </div>
              </div>
            </div>
            <div style="display:flex;gap:4px;">
              <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action"    value="suspend">
                <input type="hidden" name="admin_id"  value="<?= (int)$edit_admin['id'] ?>">
                <input type="hidden" name="new_status" value="<?= $edit_admin['status']==='active' ? 'suspended' : 'active' ?>">
                <button type="submit" class="icon-btn"
                        title="<?= $edit_admin['status']==='active' ? 'Suspend account' : 'Reactivate account' ?>"
                        onclick="return confirm('<?= $edit_admin['status']==='active' ? 'Suspend this account?' : 'Reactivate this account?' ?>')">
                  <i class="ti <?= $edit_admin['status']==='active' ? 'ti-ban' : 'ti-refresh' ?>"
                     style="font-size:14px;" aria-hidden="true"></i>
                </button>
              </form>
              <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action"   value="delete">
                <input type="hidden" name="admin_id" value="<?= (int)$edit_admin['id'] ?>">
                <button type="submit" class="icon-btn danger" title="Remove account"
                        onclick="return confirm('Permanently remove this account?')">
                  <i class="ti ti-trash" style="font-size:14px;" aria-hidden="true"></i>
                </button>
              </form>
            </div>
          </div>

          <form method="POST" action="admins.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action"   value="edit">
            <input type="hidden" name="admin_id" value="<?= (int)$edit_admin['id'] ?>">

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="full_name">Full name</label>
                <input class="form-input" type="text" id="full_name" name="full_name"
                       value="<?= h($_POST['full_name'] ?? $edit_admin['full_name']) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="phone">Phone number</label>
                <input class="form-input" type="tel" id="phone" name="phone"
                       value="<?= h($_POST['phone'] ?? $edit_admin['phone']) ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="email">Email address</label>
              <input class="form-input" type="email" id="email" name="email"
                     value="<?= h($_POST['email'] ?? $edit_admin['email']) ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="password">New password <span style="color:var(--text-3);font-weight:400;">(leave blank to keep current)</span></label>
              <input class="form-input" type="password" id="password" name="password"
                     placeholder="Min. 8 characters" autocomplete="new-password">
            </div>

            <div class="section-divider"></div>

            <div style="font-size:12px;font-weight:500;color:var(--text-2);margin-bottom:10px;">Permissions</div>
            <div class="perm-list">
              <?php
              $perms = [
                'can_approve_bookings'     => ['icon' => 'ti-calendar-check', 'label' => 'Approve / reject bookings'],
                'can_manage_checkins'      => ['icon' => 'ti-door-enter',      'label' => 'Manage check-ins'],
                'can_handle_cancellations' => ['icon' => 'ti-calendar-x',      'label' => 'Handle cancellations'],
              ];
              foreach ($perms as $key => $p):
                $checked = isset($_POST[$key])
                    ? 'checked'
                    : ($edit_admin[$key] ? 'checked' : '');
              ?>
              <div class="perm-row">
                <div class="perm-label">
                  <i class="ti <?= h($p['icon']) ?>" style="font-size:15px;" aria-hidden="true"></i>
                  <?= h($p['label']) ?>
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" name="<?= h($key) ?>" value="1" <?= $checked ?>>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <?php endforeach; ?>
              <div class="perm-row locked">
                <div class="perm-label"><i class="ti ti-users" style="font-size:15px;" aria-hidden="true"></i> Manage admin accounts</div>
                <label class="toggle-switch"><input type="checkbox" disabled><span class="toggle-track"></span></label>
              </div>
              <div class="perm-row locked">
                <div class="perm-label"><i class="ti ti-chart-bar" style="font-size:15px;" aria-hidden="true"></i> View analytics &amp; reports</div>
                <label class="toggle-switch"><input type="checkbox" disabled><span class="toggle-track"></span></label>
              </div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;padding-top:16px;border-top:0.5px solid var(--border);">
              <a href="admins.php" class="btn">Cancel</a>
              <button type="submit" class="btn btn-gold">
                <i class="ti ti-check" aria-hidden="true"></i> Save changes
              </button>
            </div>
          </form>
        </div>
      </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<?php render_footer(); ?>
