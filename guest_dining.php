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
  <title>Dining — The Royal Suites</title>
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
        <a class="active" href="guest_dining.php">Dining</a>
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
          <span class="hero-chip">Dining</span>
          <h1>Culinary experiences designed for every stay.</h1>
          <p>Enjoy elevated breakfasts, signature dinners, and private dining tailored to your visit. Our menus bring together local flavors and refined presentation.</p>
          <div class="hero-pill"><i class="ti ti-knife"></i> Fine dining</div>
          <div class="hero-pill"><i class="ti ti-heart"></i> Private service</div>
        </div>
        <div class="page-hero-media">
          <img src="images/restaurant.jpg" alt="Restaurant dining area">
          <div class="page-hero-overlay"></div>
        </div>
      </section>

      <section class="page-section">
        <div class="section-container">
          <div class="section-cards">
            <h2>Dining for every occasion</h2>
            <p><center>From leisurely brunch and intimate dinners to chef-led experiences, our venues are ready for relaxing meals and special moments.</p><center/>
            <div class="page-feature-grid">
              <div class="page-card">
                <img src="images/restaurant.jpg"    alt="Restaurant dining area">
                <div class="page-card-content">
                  <h3>Fine dining restaurant</h3>
                  <p>Enjoy refined menus, beautiful table settings, and an elegant atmosphere.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/japanese%20restaurant.jpg" alt="Japanese restaurant dining">
                <div class="page-card-content">
                  <h3>Japanese dining</h3>
                  <p>Discover elevated flavors and intimate preparations inspired by Japanese culinary tradition.</p>
                </div>
              </div>
              <div class="page-card">
                <img src="images/cooking.jpg" alt="Chef preparing food">
                <div class="page-card-content">
                  <h3>Private dining</h3>
                  <p>Arrange private meals and curated dining moments for special occasions or quiet evenings.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="section-extra">
          <div class="info-panel">
            <h3>Seasonal menus</h3>
            <p>Our kitchen celebrates fresh ingredients with curated dishes that change with the seasons.</p>
          </div>
          <div class="info-panel">
            <h3>Private moments</h3>
            <p>Create unforgettable dining experiences with bespoke service for small groups and special celebrations.</p>
          </div>
          <div class="info-panel">
            <h3>Local flavours</h3>
            <p>Enjoy inspired dishes that blend international refinement with local ingredients and culinary craft.</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>