<?php
require_once __DIR__ . '/php/config.php';
boot_session();
require_guest_login();
$guest = current_guest();
$guest_created_at = null;
if ($guest && isset($guest['id'])) {
    $stmt = db()->prepare("SELECT created_at FROM guests WHERE id = ? LIMIT 1");
    $stmt->execute([$guest['id']]);
    $guest_created_at = $stmt->fetchColumn() ?: null;
}

$stmt = db()->prepare(
    "SELECT b.id, b.reference_no, b.check_in_date, b.check_out_date,
            b.guests_count, b.total_amount, b.status, s.name AS suite_name
     FROM bookings b
     JOIN suites s ON s.id = b.suite_id
     WHERE b.guest_id = ?
     ORDER BY b.check_in_date DESC, b.id DESC"
);
$stmt->execute([$guest['id']]);
$bookings = $stmt->fetchAll();
$today = new DateTime('today');
$upcoming = [];
foreach ($bookings as $b) {
    if (new DateTime($b['check_out_date']) >= $today && !in_array($b['status'], ['cancelled', 'rejected'], true)) {
        $upcoming[] = $b;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Guest Profile — The Royal Suites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body>
  <div class="guest-home guest-page">
    <header class="guest-nav">
      <a class="brand" href="guest_dashboard.php">
        <img src="RoyalLogo.png" alt="Royal Suites logo">
        Royal Suites
      </a>
      <nav class="nav-links" aria-label="Guest page navigation">
        <a href="guest_dashboard.php">Home</a>
        <a href="guest_about.php">About</a>
        <a href="guest_dining.php">Dining</a>
        <a href="guest_suites.php">Suites</a>
        <a href="guest_events.php">Events</a>
      </nav>
      <div class="guest-nav-actions">
        <a class="profile-link active" href="guest_profile.php" aria-label="Guest Profile"><i class="ti ti-user"></i></a>
        <a href="book.php" class="book-btn">Book a suite</a>
        <a href="logout.php" class="logout-btn">Sign out</a>
      </div>
    </header>

    <main class="guest-page-content">
      <section class="page-hero profile-hero">
        <div class="page-hero-copy">
          <span class="hero-chip">Guest profile</span>
          <h1>Manage your reservation details and preferences.</h1>
          <p>Keep your contact information current, review upcoming stays, and see the key details that matter most for your next visit.</p>
          <div class="hero-pill"><i class="ti ti-user"></i> <?= h($guest['full_name']) ?></div>
          <div class="hero-pill"><i class="ti ti-mail"></i> <?= h($guest['email']) ?></div>
        </div>
        <div class="page-hero-media">
          <img src="images/lounge%20%26%20bar.jpg" alt="Guest profile overview">
          <div class="page-hero-overlay"></div>
        </div>
      </section>

      <section class="page-section">
        <h2>Your profile and reservations</h2>
        <p>Review your current bookings, personal details, and stay preferences so every arrival feels seamless.</p>
        <div class="profile-grid">
          <div class="guest-info-card profile-card">
            <h3>Guest details</h3>
            <div class="profile-row"><span>Name</span><strong><?= h($guest['full_name']) ?></strong></div>
            <div class="profile-row"><span>Email</span><strong><?= h($guest['email']) ?></strong></div>
            <div class="profile-row"><span>Phone</span><strong><?= h($guest['phone'] ?: 'Not provided') ?></strong></div>
            <div class="profile-row"><span>Member since</span><strong><?= h($guest_created_at ? (new DateTime($guest_created_at))->format('M j, Y') : 'Unknown') ?></strong></div>
            <div class="profile-row"><span>Upcoming stays</span><strong><?= count($upcoming) ?></strong></div>
          </div>

          <div class="profile-panel profile-card">
            <h3>Current reservations</h3>
            <?php if (empty($upcoming)): ?>
              <div class="empty-state">You have no active bookings right now.</div>
            <?php else: ?>
              <div class="booking-list">
                <?php foreach ($upcoming as $b): ?>
                  <div class="booking-card">
                    <div class="booking-card-top">
                      <div>
                        <div class="booking-suite-name"><?= h($b['suite_name']) ?></div>
                        <div class="booking-ref">Ref: <?= h($b['reference_no']) ?></div>
                      </div>
                      <span class="badge badge-approved">Upcoming</span>
                    </div>
                    <div class="booking-card-details">
                      <div><?= h((new DateTime($b['check_in_date']))->format('M j, Y')) ?> &rarr; <?= h((new DateTime($b['check_out_date']))->format('M j, Y')) ?></div>
                      <div><?= (int)$b['guests_count'] ?> guest<?= $b['guests_count'] == 1 ? '' : 's' ?></div>
                      <div>&#8369;<?= number_format((float)$b['total_amount'], 2) ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>