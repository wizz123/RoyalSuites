<?php
/* ============================================================
   The Royal Suites — Guest Dashboard
   guest_dashboard.php
   ============================================================ */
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

// Fetch this guest's bookings, most recent first, with suite details.
$stmt = db()->prepare(
    "SELECT b.id, b.reference_no, b.check_in_date, b.check_out_date,
            b.guests_count, b.total_amount, b.status, b.created_at,
            s.name AS suite_name, s.suite_type, s.floor
     FROM bookings b
     JOIN suites s ON s.id = b.suite_id
     WHERE b.guest_id = ?
     ORDER BY b.check_in_date DESC, b.id DESC"
);
$stmt->execute([$guest['id']]);
$bookings = $stmt->fetchAll();

$today = new DateTime('today');

$upcoming = [];
$past = [];
foreach ($bookings as $b) {
    $checkout = new DateTime($b['check_out_date']);
    if (in_array($b['status'], ['cancelled', 'rejected'], true)) {
        $past[] = $b;
    } elseif ($checkout >= $today) {
        $upcoming[] = $b;
    } else {
        $past[] = $b;
    }
}

function status_badge_class($status) {
    return match ($status) {
        'pending' => 'badge-pending',
        'approved' => 'badge-approved',
        'checked_in' => 'badge-checked-in',
        'checked_out' => 'badge-checked-out',
        'rejected', 'cancelled' => 'badge-cancelled',
        default => 'badge-pending',
    };
}

function status_label($status) {
    return match ($status) {
        'pending' => 'Pending review',
        'approved' => 'Approved',
        'checked_in' => 'Checked in',
        'checked_out' => 'Checked out',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        default => ucfirst($status),
    };
}

function render_booking_card($b) {
    $checkin = (new DateTime($b['check_in_date']))->format('M j, Y');
    $checkout = (new DateTime($b['check_out_date']))->format('M j, Y');
    $nights = (new DateTime($b['check_in_date']))->diff(new DateTime($b['check_out_date']))->days;
    ?>
    <div class="booking-card">
      <div class="booking-card-top">
        <div>
          <div class="booking-suite-name"><?= h($b['suite_name']) ?></div>
          <div class="booking-ref">Ref: <?= h($b['reference_no']) ?></div>
        </div>
        <span class="badge <?= status_badge_class($b['status']) ?>"><?= h(status_label($b['status'])) ?></span>
      </div>
      <div class="booking-card-details">
        <div><i class="ti ti-calendar-event" aria-hidden="true"></i> <?= h($checkin) ?> &rarr; <?= h($checkout) ?> (<?= $nights ?> night<?= $nights === 1 ? '' : 's' ?>)</div>
        <div><i class="ti ti-users" aria-hidden="true"></i> <?= (int) $b['guests_count'] ?> guest<?= $b['guests_count'] == 1 ? '' : 's' ?></div>
        <div><i class="ti ti-cash" aria-hidden="true"></i> &#8369;<?= number_format((float) $b['total_amount'], 2) ?></div>
      </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Guest Portal — The Royal Suites</title>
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
        <a class="active" href="guest_dashboard.php">Home</a>
        <a href="guest_about.php">About</a>
        <a href="guest_dining.php">Dining</a>
        <a href="guest_suites.php">Suites</a>
        <a href="guest_events.php">Events</a>
      </nav>
      <div class="guest-nav-actions">
        <a class="profile-link" href="guest_profile.php" aria-label="Guest Profile"><i class="ti ti-user"></i></a>
        <a href="book.php" class="book-btn">Book a suite</a>
        <a href="logout.php" class="logout-btn">Sign out</a>
      </div>
    </header>

    <main class="guest-page-content">
      <section class="page-hero">
        <div class="page-hero-media">
          <img src="images/royal%20suites.jpg" alt="Royal Suites luxury hallway">
          <div class="page-hero-overlay"></div>
        </div>
        <div class="page-hero-copy">
          <span class="hero-label">Timeless elegance, curated service</span>
          <h1>Where luxury meets unforgettable moments.</h1>
          <p>Step into refined accommodations, world-class dining, and personalized service designed to make every stay an experience you'll treasure.</p>
          <div class="hero-actions">
            <a href="guest_suites.php" class="primary-btn">Explore suites</a>
            <a href="book.php" class="secondary-btn">Book a stay</a>
          </div>
          <div class="hero-stats">
            <div class="hero-pill"><i class="ti ti-calendar-check"></i> <?= count($upcoming) ?> upcoming reservation<?= count($upcoming) === 1 ? '' : 's' ?></div>
            <div class="hero-pill"><i class="ti ti-star"></i> <?= count($bookings) ?> stays on record</div>
          </div>
        </div>
      </section>

      <section class="page-section">
        <div class="section-container">
          <div class="section-cards">
            <h2>Rooms designed for unforgettable stays</h2>
            <p><center>nature suites and curated experiences, brought together in one elegant introduction to your next visit.</p><center/>
            <div class="page-feature-grid">
              <a href="guest_suites.php" class="page-card">
                <img src="images/executive%20suites.jpg" alt="Luxury suite preview">
                <div class="page-card-content">
                  <h3>Signature suites</h3>
                  <p>Discover elegant rooms designed for relaxation, with bespoke amenities and distinctive style.</p>
                </div>
              </a>
              <a href="guest_dining.php" class="page-card">
                <img src="images/restaurant.jpg" alt="Fine dining at Royal Suites">
                <div class="page-card-content">
                  <h3>Dining</h3>
                  <p>Reserve tables, explore chef-crafted menus, and enjoy private dining experiences.</p>
                </div>
              </a>
              <a href="guest_events.php" class="page-card">
                <img src="images/grandball%20room.jpg" alt="Event venue at Royal Suites">
                <div class="page-card-content">
                  <h3>Events</h3>
                  <p>Explore private venues and bespoke gatherings crafted for unforgettable occasions.</p>
                </div>
              </a>
            </div>
          </div>
        </div>
        <div class="section-extra">
          <div class="info-panel">
            <h3>Priority access</h3>
            <p>Enjoy priority reservations, early check-in requests, and dedicated concierge support during your stay.</p>
          </div>
          <div class="info-panel">
            <h3>Tailored experiences</h3>
            <p>From private dining to event planning, we make each visit feel personal and effortlessly rewarding.</p>
          </div>
          <div class="info-panel">
            <h3>Seamless comfort</h3>
            <p>Every detail is taken care of so you can relax in refined spaces and enjoy memorable moments.</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>