<?php
require_once __DIR__ . '/php/config.php';
boot_session();
require_guest_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Events — The Royal Suites</title>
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
        <a class="active" href="guest_events.php">Events</a>
      </nav>
      <div class="guest-nav-actions">
        <a class="profile-link" href="guest_profile.php" aria-label="Guest Profile"><i class="ti ti-user"></i></a>
        <a href="book.php" class="book-btn">Book a suite</a>
        <a href="logout.php" class="logout-btn">Sign out</a>
      </div>
    </header>

    <main class="guest-page-content">
      <section class="page-hero">
        <div class="page-hero-copy">
          <span class="hero-chip">Events</span>
          <h1>Elegant venues for meetings and celebrations.</h1>
          <p>Host business meetings, weddings, and private events in spaces created for memorable occasions and seamless planning.</p>
          <div class="hero-pill"><i class="ti ti-calendar-event"></i> Ballroom events</div>
          <div class="hero-pill"><i class="ti ti-tree-deciduous"></i> Garden receptions</div>
        </div>
        <div class="page-hero-media">
          <img src="images/grandball%20room.jpg" alt="Grand ballroom event space">
          <div class="page-hero-overlay"></div>
        </div>
      </section>

      <section class="page-section">
        <div class="section-container">
          <div class="section-cards">
            <h2>Venues for every gathering</h2>
            <p><center>Choose from ballrooms, garden terraces, and meeting spaces designed to support your event with attentive service and modern amenities.</p><center/>
            <div class="banner-grid">
              <div class="banner-card">
                <img src="images/grandball%20room.jpg" alt="Grand ballroom event space">
                <span>Grand Ballroom</span>
              </div>
              <div class="banner-card">
                <img src="images/garden%20terrace.jpg" alt="Garden terrace event venue">
                <span>Garden Terrace</span>
              </div>
              <div class="banner-card">
                <img src="images/conference%20room.png" alt="Conference room event space">
                <span>Conference & Meetings</span>
              </div>
            </div>
          </div>
        </div>
        <div class="section-extra">
          <div class="info-panel">
            <h3>Event planning</h3>
            <p>Our planners handle every detail, from catering and seating to AV support and guest arrival.</p>
          </div>
          <div class="info-panel">
            <h3>Venue variety</h3>
            <p>Choose from ballrooms, terraces, and private meeting spaces suited to both corporate and private events.</p>
          </div>
          <div class="info-panel">
            <h3>Custom service</h3>
            <p>Enjoy expert guidance and thoughtful execution for a flawless, memorable occasion.</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>