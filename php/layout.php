<?php
/* ============================================================
   The Royal Suites — Admin Panel
   php/layout.php  ·  Shared header / sidebar / footer partials
   ============================================================ */

function render_head(string $title = 'Admin Panel'): void {
    $full_title = h($title) . ' — ' . APP_NAME;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#1C150A">
  <title>{$full_title}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdn.jsdelivr.net">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body>
HTML;
}

function render_sidebar(string $active = 'dashboard'): void {
    $admin = current_admin();
    $is_super = is_super_admin();

    $pending_bookings = 0;
    $pending_checkins = 0;
    try {
        $pending_bookings = db()->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
        $pending_checkins = db()->query("SELECT COUNT(*) FROM bookings WHERE status='approved' AND check_in_date = CURDATE()")->fetchColumn();
    } catch (Exception $e) {}

    $pb = $pending_bookings > 0 ? '<span class="nav-badge red">' . (int)$pending_bookings . '</span>' : '';
    $pc = $pending_checkins > 0 ? '<span class="nav-badge">' . (int)$pending_checkins . '</span>' : '';

    $nav = [
        'overview' => null,
        'dashboard'     => ['icon' => 'ti-layout-dashboard', 'label' => 'Dashboard',         'href' => 'dashboard.php',    'badge' => ''],
        'reservations' => null,
        'bookings'      => ['icon' => 'ti-calendar-check',   'label' => 'Bookings',           'href' => 'bookings.php',     'badge' => $pb],
        'checkins'      => ['icon' => 'ti-door-enter',        'label' => 'Check-ins',          'href' => 'checkins.php',     'badge' => $pc],
        'cancellations' => ['icon' => 'ti-calendar-x',       'label' => 'Cancellations',      'href' => 'cancellations.php','badge' => ''],
    ];

    if ($is_super) {
        $nav['management'] = null;
        $nav['admins']     = ['icon' => 'ti-users',     'label' => 'Admin accounts', 'href' => 'admins.php',    'badge' => ''];
        $nav['suites']     = ['icon' => 'ti-building',  'label' => 'Suites & rooms', 'href' => 'suites.php',    'badge' => ''];
        $nav['analytics']  = ['icon' => 'ti-chart-bar', 'label' => 'Analytics',      'href' => 'analytics.php', 'badge' => ''];
        $nav['system'] = null;
        $nav['settings']   = ['icon' => 'ti-settings',  'label' => 'Settings',       'href' => 'settings.php',  'badge' => ''];
        $nav['auditlogs']  = ['icon' => 'ti-lock',      'label' => 'Audit logs',     'href' => 'auditlogs.php', 'badge' => ''];
    }

    echo '<aside class="sidebar">';
    echo '<div class="sidebar-logo">';
    echo '<div class="wordmark">The Royal Suites</div>';
    echo '<div class="panel-label">Admin Panel</div>';
    echo '</div>';
    echo '<nav class="sidebar-nav">';

    foreach ($nav as $key => $item) {
        if ($item === null) {
            $label = ucfirst($key);
            echo '<div class="nav-section-label">' . h($label) . '</div>';
            continue;
        }
        $cls = $active === $key ? ' active' : '';
        echo '<a href="' . h($item['href']) . '" class="nav-link' . $cls . '">';
        echo '<i class="ti ' . h($item['icon']) . '" aria-hidden="true"></i>';
        echo h($item['label']);
        echo $item['badge'];
        echo '</a>';
    }

    echo '</nav>';
    echo '<div class="sidebar-footer">';
    echo '<a href="profile.php" class="nav-link' . ($active === 'profile' ? ' active' : '') . '">';
    echo '<i class="ti ti-user" aria-hidden="true"></i> My profile';
    echo '</a>';
    echo '<a href="logout.php" class="nav-link">';
    echo '<i class="ti ti-logout" aria-hidden="true"></i> Sign out';
    echo '</a>';
    echo '</div>';
    echo '</aside>';
}

function render_topbar(string $title, string $breadcrumb = ''): void {
    $admin = current_admin();
    $initials = initials($admin['full_name']);
    $avcls    = avatar_class($admin['role']);
    $role_label = $admin['role'] === 'super_admin' ? 'Super Admin' : 'Staff Admin';

    $flash = get_flash();
    $flash_html = '';
    if ($flash) {
        $bar_class = match($flash['type']) {
            'success' => 'success',
            'error'   => 'danger',
            default   => 'info',
        };
        $icon = match($flash['type']) {
            'success' => 'ti-circle-check',
            'error'   => 'ti-alert-circle',
            default   => 'ti-info-circle',
        };
        $flash_html = '<div id="page-flash" class="info-bar ' . $bar_class . '" style="margin:8px 32px 0;">'
            . '<i class="ti ' . $icon . '" aria-hidden="true"></i>'
            . h($flash['message'])
            . '</div>';
    }

    echo '<div class="topbar">';
    echo '<div class="topbar-left" style="display:flex;align-items:center;gap:14px;">';
    echo '<button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-expanded="false">';
    echo '<i class="ti ti-menu-2"></i></button>';
    echo '<div><h1>' . h($title) . '</h1>';
    if ($breadcrumb) echo '<div class="breadcrumb">' . h($breadcrumb) . '</div>';
    echo '</div></div>';
    echo '<div class="topbar-right">';
    echo '<a href="profile.php" class="topbar-admin">';
    echo '<div><div class="admin-name">' . h($admin['full_name']) . '</div>';
    echo '<div class="admin-role">' . h($role_label) . '</div></div>';
    echo '<div class="avatar ' . $avcls . '">' . h($initials) . '</div>';
    echo '</a>';
    echo '</div>';
    echo '</div>';
    if ($flash_html) echo '<div style="padding:0 32px;">' . $flash_html . '</div>';
}

function render_footer(): void {
    echo <<<HTML
<div class="mobile-overlay" id="mobileOverlay" aria-hidden="true"></div>
<div id="toast" class="toast" aria-live="polite"></div>
<script>
// Toast
function showToast(msg, dur = 2800) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), dur);
}

// Auto-hide flash
const flash = document.getElementById('page-flash');
if (flash) {
  setTimeout(() => {
    flash.style.transition = 'opacity 0.4s';
    flash.style.opacity = '0';
    setTimeout(() => flash.remove(), 400);
  }, 4000);
}

// Mobile sidebar
const menuBtn = document.getElementById('mobileMenuBtn');
const sidebar = document.querySelector('.sidebar');
const overlay = document.getElementById('mobileOverlay');

function openMenu() {
  sidebar && sidebar.classList.add('open');
  overlay && overlay.classList.add('active');
  overlay && overlay.removeAttribute('aria-hidden');
  menuBtn && menuBtn.setAttribute('aria-expanded','true');
}

function closeMenu() {
  sidebar && sidebar.classList.remove('open');
  overlay && overlay.classList.remove('active');
  overlay && overlay.setAttribute('aria-hidden','true');
  menuBtn && menuBtn.setAttribute('aria-expanded','false');
}

menuBtn && menuBtn.addEventListener('click', () => {
  sidebar && sidebar.classList.contains('open') ? closeMenu() : openMenu();
});

overlay && overlay.addEventListener('click', closeMenu);

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeMenu();
});
</script>
</body>
</html>
HTML;
}
