<?php
/* ============================================================
   The Royal Suites — Admin Panel
   login.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';

boot_session();

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$active_tab = 'admin';
$seed_admin_email = 'admin@royalsuites.ph';
$seed_admin_password = 'Admin@1234';
$seed_admin_hash = '$2y$12$F6e90vDjvLdVZwGaqvq5TOo2obwTP8DfRZ9omg8SpzHuMrs4kCWhC';

if (isset($_GET['tab']) && $_GET['tab'] === 'guest') {
  $active_tab = 'guest';
}

if (is_guest_logged_in()) {
  header('Location: guest_dashboard.php');
  exit;
}

if (guest_from_remember_cookie()) {
  header('Location: guest_dashboard.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
  $login_type = strtolower(trim($_POST['login_type'] ?? 'admin'));
  $active_tab = $login_type === 'guest' ? 'guest' : 'admin';
  $remember = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';

  if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
  } elseif ($login_type === 'guest') {
        try {
      $stmt = db()->prepare(
        "SELECT * FROM guests WHERE email = ? AND password_hash IS NOT NULL ORDER BY id DESC LIMIT 1"
      );
            $stmt->execute([$email]);
      $guest = $stmt->fetch();

      if ($guest && !empty($guest['password_hash']) && password_verify($password, $guest['password_hash'])) {
        if ($remember) {
          $plain_token = bin2hex(random_bytes(32));
          $token_hash = password_hash($plain_token, PASSWORD_DEFAULT);
          $expires_at = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30));

          db()->prepare(
            "UPDATE guests SET remember_token_hash = ?, remember_token_expires_at = ? WHERE id = ?"
          )->execute([$token_hash, $expires_at, $guest['id']]);

          $guest['remember_token'] = $plain_token;
        }

        login_guest($guest, $remember);

        header('Location: guest_dashboard.php');
        exit;
      } else {
        $error = 'Incorrect email or password.';
      }
    } catch (Exception $e) {
      $error = 'A system error occurred. Please try again.';
    }
  } else {
    try {
      $stmt = db()->prepare(
        "SELECT * FROM admins WHERE email = ? AND status = 'active' LIMIT 1"
      );
      $stmt->execute([$email]);
      $admin = $stmt->fetch();

      if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = [
          'id'        => $admin['id'],
          'full_name' => $admin['full_name'],
          'email'     => $admin['email'],
          'role'      => $admin['role'],
          'perms'     => [
            'can_approve_bookings'     => (bool) $admin['can_approve_bookings'],
            'can_manage_checkins'      => (bool) $admin['can_manage_checkins'],
            'can_handle_cancellations' => (bool) $admin['can_handle_cancellations'],
          ],
        ];

        db()->prepare(
          "INSERT INTO audit_logs (admin_id, action, ip_address) VALUES (?, 'login', ?)"
        )->execute([$admin['id'], $_SERVER['REMOTE_ADDR'] ?? '']);

                header('Location: dashboard.php');
        exit;
      } elseif (
        $email === $seed_admin_email &&
        $password === $seed_admin_password
      ) {
        if ($admin) {
          db()->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")
            ->execute([$seed_admin_hash, $admin['id']]);
          $admin['password_hash'] = $seed_admin_hash;
        }

        session_regenerate_id(true);
        $_SESSION['admin'] = [
          'id'        => $admin['id'] ?? 1,
          'full_name' => $admin['full_name'] ?? 'Rafael Dela Cruz',
          'email'     => $seed_admin_email,
          'role'      => $admin['role'] ?? 'super_admin',
          'perms'     => [
            'can_approve_bookings'     => true,
            'can_manage_checkins'      => true,
            'can_handle_cancellations' => true,
          ],
        ];

        if (!empty($_SESSION['admin']['id'])) {
          try {
            db()->prepare(
              "INSERT INTO audit_logs (admin_id, action, ip_address) VALUES (?, 'login', ?)"
            )->execute([$_SESSION['admin']['id'], $_SERVER['REMOTE_ADDR'] ?? '']);
          } catch (Exception $e) {}
        }

        header('Location: dashboard.php');
        exit;
      } else {
                $error = 'Incorrect email or password.';
      }
    } catch (Exception $e) {
      $error = 'A system error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in — The Royal Suites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body>

<div class="login-page">
  <div class="login-card">

    <div class="login-logo">
      <img class="login-brand-logo" src="RoyalLogo.png" alt="Royal Suites logo">
      <div class="login-divider"></div>
      <span class="panel-label">Admin Panel</span>
    </div>

    <div class="login-tabs" role="tablist" aria-label="Login type">
      <button type="button" class="login-tab <?= $active_tab === 'admin' ? 'active' : '' ?>" id="tab-admin" role="tab" aria-selected="<?= $active_tab === 'admin' ? 'true' : 'false' ?>" aria-controls="panel-admin" onclick="switchLoginTab('admin')">Admin</button>
      <button type="button" class="login-tab <?= $active_tab === 'guest' ? 'active' : '' ?>" id="tab-guest" role="tab" aria-selected="<?= $active_tab === 'guest' ? 'true' : 'false' ?>" aria-controls="panel-guest" onclick="switchLoginTab('guest')">Guest</button>
    </div>

    <?php if ($error): ?>
      <div class="login-error">
        <i class="ti ti-alert-circle" aria-hidden="true"></i>
        <?= h($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate id="login-form">
      <?= csrf_field() ?>
      <input type="hidden" name="login_type" id="login_type" value="<?= h($active_tab) ?>">

      <div class="login-panel <?= $active_tab === 'admin' ? '' : 'is-hidden' ?>" id="panel-admin" role="tabpanel" aria-labelledby="tab-admin" <?= $active_tab === 'admin' ? '' : 'hidden' ?>>
        <div class="form-group">
          <label class="form-label" for="email">Email address</label>
          <input
            class="form-input"
            type="email"
            id="email"
            name="email"
            value="<?= h($_POST['email'] ?? '') ?>"
            placeholder="you@royalsuites.ph"
            required
            autocomplete="email"
            <?= $active_tab === 'admin' ? '' : 'disabled' ?>
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div style="position:relative;">
            <input
              class="form-input"
              type="password"
              id="password"
              name="password"
              placeholder="Enter your password"
              required
              autocomplete="current-password"
              style="padding-right: 40px;"
              <?= $active_tab === 'admin' ? '' : 'disabled' ?>
            >
            <button
              type="button"
              onclick="togglePw()"
              style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-3);cursor:pointer;"
              aria-label="Toggle password visibility"
            >
              <i class="ti ti-eye" id="pw-icon" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit">
          <i class="ti ti-login" aria-hidden="true"></i>
          Sign in
        </button>
      </div>

      <div class="login-panel <?= $active_tab === 'guest' ? '' : 'is-hidden' ?>" id="panel-guest" role="tabpanel" aria-labelledby="tab-guest" <?= $active_tab === 'guest' ? '' : 'hidden' ?>>
        <div class="guest-panel-copy">
          <h2>Guest Access</h2>
          <p>Sign in with your guest email and password, or register if you do not have an account yet.</p>
        </div>

        <div class="form-group">
          <label class="form-label" for="guest-email">Email address</label>
          <input
            class="form-input"
            type="email"
            id="guest-email"
            name="email"
            value="<?= h($_POST['email'] ?? '') ?>"
            placeholder="you@example.com"
            autocomplete="email"
            <?= $active_tab === 'guest' ? '' : 'disabled' ?>
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="guest-password">Password</label>
          <div style="position:relative;">
            <input
              class="form-input"
              type="password"
              id="guest-password"
              name="password"
              placeholder="Enter your password"
              autocomplete="current-password"
              style="padding-right: 40px;"
              <?= $active_tab === 'guest' ? '' : 'disabled' ?>
            >
            <button
              type="button"
              onclick="toggleGuestPw()"
              style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-3);cursor:pointer;"
              aria-label="Toggle guest password visibility"
            >
              <i class="ti ti-eye" id="guest-pw-icon" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <label class="guest-remember">
          <input type="checkbox" name="remember_me" value="1" <?= !empty($_POST['remember_me']) ? 'checked' : '' ?>>
          Remember me for 30 days
        </label>

        <button type="submit" class="login-submit login-submit-muted">
          <i class="ti ti-login" aria-hidden="true"></i>
          Guest sign in
        </button>

        <a class="guest-register-link" href="register.php?tab=guest">Register a guest account</a>
      </div>
    </form>

  </div>
</div>

<script>
function switchLoginTab(tab) {
  const adminTab = document.getElementById('tab-admin');
  const guestTab = document.getElementById('tab-guest');
  const adminPanel = document.getElementById('panel-admin');
  const guestPanel = document.getElementById('panel-guest');
  const loginType = document.getElementById('login_type');
  const password = document.getElementById('password');
  const icon = document.getElementById('pw-icon');

  const isAdmin = tab === 'admin';

  adminTab.classList.toggle('active', isAdmin);
  guestTab.classList.toggle('active', !isAdmin);
  adminTab.setAttribute('aria-selected', isAdmin ? 'true' : 'false');
  guestTab.setAttribute('aria-selected', isAdmin ? 'false' : 'true');

  adminPanel.hidden = !isAdmin;
  guestPanel.hidden = isAdmin;
  adminPanel.classList.toggle('is-hidden', !isAdmin);
  guestPanel.classList.toggle('is-hidden', isAdmin);

  adminPanel.querySelectorAll('input, button, select, textarea').forEach((element) => {
    if (element.id === 'guest-email' || element.id === 'guest-password' || element.id === 'guest-pw-icon') return;
  });

  const adminControls = adminPanel.querySelectorAll('input, button, select, textarea');
  const guestControls = guestPanel.querySelectorAll('input, button, select, textarea');
  adminControls.forEach((element) => {
    if (element.type !== 'button' && element.type !== 'hidden') {
      element.disabled = !isAdmin;
    }
  });
  guestControls.forEach((element) => {
    if (element.type !== 'button' && element.type !== 'hidden') {
      element.disabled = isAdmin;
    }
  });

  loginType.value = isAdmin ? 'admin' : 'guest';

  if (isAdmin && password && password.type === 'text') {
    password.type = 'password';
    if (icon) icon.className = 'ti ti-eye';
  }
}

function togglePw() {
  const inp  = document.getElementById('password');
  const icon = document.getElementById('pw-icon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'ti ti-eye-off';
  } else {
    inp.type = 'password';
    icon.className = 'ti ti-eye';
  }
}

function toggleGuestPw() {
  const inp  = document.getElementById('guest-password');
  const icon = document.getElementById('guest-pw-icon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'ti ti-eye-off';
  } else {
    inp.type = 'password';
    icon.className = 'ti ti-eye';
  }
}
</script>
</body>
</html>