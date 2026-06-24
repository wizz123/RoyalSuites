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
  <title>Suites — The Royal Suites</title>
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
        <a class="active" href="guest_suites.php">Suites</a>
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
        <div class="page-hero-copy">
          <span class="hero-chip">Suites</span>
          <h1>Find the suite best suited to your visit.</h1>
          <p>From executive rooms to the presidential suite, each accommodation blends refined comfort with elevated amenities and modern finishes.</p>
          <div class="hero-pill"><i class="ti ti-building"></i> Signature suites</div>
          <div class="hero-pill"><i class="ti ti-bed"></i> Thoughtful details</div>
        </div>
        <div class="page-hero-media">
          <img src="images/presidential room.png" alt="Presidential suite">
          <div class="page-hero-overlay"></div>
        </div>
      </section>

      <section class="page-section">
        <div class="section-container">
          <div class="section-cards">
            <h2>Suite categories</h2>
            <p><center>Discover the rooms designed for business travel, leisure getaways, and upscale stays with plenty of space to relax.</p><center/>
            <div class="page-feature-grid">
              <div class="page-card">
                <img src="images/presidential room.png" alt="Presidential suite">
                <div class="page-card-content">
                  <h3>Presidential Suite</h3>
                  <p>Spacious elegance with premium finishes and the highest level of luxury.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/executive%20suites.jpg" alt="Executive suite">
                <div class="page-card-content">
                  <h3>Executive Suite</h3>
                  <p>Refined comfort ideal for business or leisure stays, with upscale amenities.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/deluxe%20room.jpg" alt="Deluxe room">
                <div class="page-card-content">
                  <h3>Deluxe Room</h3>
                  <p>Comfortable and polished, designed for a restful guest experience.</p>
                </div>
              </div>
            </div>
          </div>

        </div>
        <div class="section-extra">
          <div class="info-panel">
            <h3>Tailored stays</h3>
            <p>Choose a suite that suits your style, whether you want quiet retreat, executive space, or full luxury.</p>
          </div>
          <div class="info-panel">
            <h3>Wellness amenities</h3>
            <p>Enjoy premium room features, upscale bedding, and a range of guest services to keep you comfortable.</p>
          </div>
          <div class="info-panel">
            <h3>Flexible booking</h3>
            <p>We offer custom arrangements and attentive assistance so every reservation feels effortless.</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>