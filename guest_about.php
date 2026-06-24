<?php
require_once __DIR__ . '/php/config.php';
boot_session();
require_guest_login();
$guest = current_guest();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About — The Royal Suites</title>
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
        <a class="active" href="guest_about.php">About</a>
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
        <div class="page-hero-copy">
          <span class="hero-chip">About</span>
          <h1>Discover the guest story behind Royal Suites.</h1>
          <p>Thoughtful design, discreet service, and welcoming atmosphere come together to make each stay feel special. Discover the details that define Royal Suites hospitality.</p>
          <div class="hero-pill"><i class="ti ti-star"></i> Refined spaces</div>
          <div class="hero-pill"><i class="ti ti-heart"></i> Attentive service</div>
        </div>
        <div class="page-hero-media">
          <img src="images/home.jpg" alt="Luxury entrance of Royal Suites">
          <div class="page-hero-overlay"></div>
        </div>
      </section>

      <section class="page-section">
        <div class="section-container">
          <div class="section-cards">
            <h2>Designed for effortless stays</h2>
            <p><center>From arrival to departure, every detail is considered so guests can relax, dine, and enjoy exceptional hospitality.</p><center/>
            <div class="page-feature-grid">
              <div class="page-card">
                <img src="images/bar.jpg" alt="Lounge and bar area">
                <div class="page-card-content">
                  <h3>Warm lounge spaces</h3>
                  <p>Enjoy social moments and quiet retreats in beautifully curated lounge areas.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/pool.jpg" alt="Resort pool">
                <div class="page-card-content">
                  <h3>Elegant relaxation</h3>
                  <p>Refresh with calm poolside settings and luxurious amenities throughout the property.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/restaurant.jpg" alt="Restaurant dining area">
                <div class="page-card-content">
                  <h3>Culinary experiences</h3>
                  <p>Savor chef-crafted menus and an inviting dining atmosphere for every season.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="section-extra">
          <div class="info-panel">
            <h3>Crafted hospitality</h3>
            <p>Our team anticipates your needs, delivering attentive service with the perfect balance of warmth and discretion.</p>
          </div>
          <div class="info-panel">
            <h3>Elegant surroundings</h3>
            <p>Enjoy thoughtfully designed spaces that highlight comfort, style, and a sense of calm from arrival to departure.</p>
          </div>
          <div class="info-panel">
            <h3>Exceptional moments</h3>
            <p>Whether you’re here for work or leisure, our guest experience is tailored to leave a lasting impression.</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>