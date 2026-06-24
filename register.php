<?php
/* ============================================================
   The Royal Suites — Guest Registration
   register.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';

boot_session();

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

if (is_guest_logged_in()) {
    header('Location: guest_dashboard.php');
    exit;
}

guest_from_remember_cookie();
if (is_guest_logged_in()) {
    header('Location: guest_dashboard.php');
    exit;
}

$error = '';
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '' || $password === '' || $confirm_password === '') {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        try {
            $stmt = db()->prepare("SELECT id, password_hash FROM guests WHERE email = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$email]);
            $existing = $stmt->fetch();
            $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $phone_value = $phone !== '' ? $phone : null;

            if ($existing && !empty($existing['password_hash'])) {
                $error = 'A guest account already exists for that email.';
            } elseif ($existing) {
                db()->prepare(
                    "UPDATE guests
                     SET full_name = ?, email = ?, phone = ?, password_hash = ?, remember_token_hash = NULL, remember_token_expires_at = NULL
                     WHERE id = ?"
                )->execute([$full_name, $email, $phone_value, $password_hash, $existing['id']]);
                $guest_id = (int) $existing['id'];
            } else {
                db()->prepare(
                    "INSERT INTO guests (full_name, email, phone, password_hash)
                     VALUES (?, ?, ?, ?)"
                )->execute([$full_name, $email, $phone_value, $password_hash]);
                $guest_id = (int) db()->lastInsertId();
            }

            $stmt = db()->prepare("SELECT id, full_name, email, phone FROM guests WHERE id = ? LIMIT 1");
            $stmt->execute([$guest_id]);
            $guest = $stmt->fetch();

            login_guest($guest, false);
            header('Location: guest_dashboard.php');
            exit;
        } catch (Exception $e) {
            // TEMPORARY DEBUG: shows the real error so we can diagnose it.
            // Revert this to the generic message once the issue is fixed.
            $error = 'A system error occurred: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Guest Register — The Royal Suites</title>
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
      <span class="panel-label">Guest Registration</span>
    </div>

    <?php if ($error): ?>
      <div class="login-error">
        <i class="ti ti-alert-circle" aria-hidden="true"></i>
        <?= h($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="full_name">Full name</label>
        <input
          class="form-input"
          type="text"
          id="full_name"
          name="full_name"
          value="<?= h($full_name) ?>"
          placeholder="Your full name"
          required
          autocomplete="name"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="email">Email address</label>
        <input
          class="form-input"
          type="email"
          id="email"
          name="email"
          value="<?= h($email) ?>"
          placeholder="you@example.com"
          required
          autocomplete="email"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="phone">Phone number</label>
        <input
          class="form-input"
          type="text"
          id="phone"
          name="phone"
          value="<?= h($phone) ?>"
          placeholder="Optional"
          autocomplete="tel"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input
          class="form-input"
          type="password"
          id="password"
          name="password"
          placeholder="Create a password"
          required
          autocomplete="new-password"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm password</label>
        <input
          class="form-input"
          type="password"
          id="confirm_password"
          name="confirm_password"
          placeholder="Confirm your password"
          required
          autocomplete="new-password"
        >
      </div>

      <button type="submit" class="login-submit">
        <i class="ti ti-user-plus" aria-hidden="true"></i>
        Create guest account
      </button>

      <a class="guest-register-link" href="login.php?tab=guest">Back to guest login</a>
    </form>
  </div>
</div>

</body>
</html>