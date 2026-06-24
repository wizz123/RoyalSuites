<?php
/* ============================================================
   The Royal Suites — Analytics
   analytics.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

try {
    $pending = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
    $approved = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='approved'")->fetchColumn();
    $checked_in = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='checked_in'")->fetchColumn();
    $checked_out = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='checked_out'")->fetchColumn();
    $cancelled = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status IN ('cancelled','rejected')")->fetchColumn();
    $suites_total = (int)db()->query("SELECT COUNT(*) FROM suites")->fetchColumn();
    $occupied = (int)db()->query("SELECT COUNT(*) FROM suites WHERE status='occupied'")->fetchColumn();
    $available = (int)db()->query("SELECT COUNT(*) FROM suites WHERE status='available'")->fetchColumn();
    $staff_total = (int)db()->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    $guest_total = (int)db()->query("SELECT COUNT(*) FROM guests")->fetchColumn();
} catch (Exception $e) {
    $pending = $approved = $checked_in = $checked_out = $cancelled = 0;
    $suites_total = $occupied = $available = $staff_total = $guest_total = 0;
}

$booking_total = max(1, $pending + $approved + $checked_in + $checked_out + $cancelled);
$occupancy_pct = $suites_total > 0 ? round(($occupied / max(1, $suites_total)) * 100) : 0;

render_head('Analytics');
?>
<div class="admin-layout">
  <?php render_sidebar('analytics'); ?>
  <div class="page-content">
    <?php render_topbar('Analytics', 'System overview and operational snapshot'); ?>
    <main class="main-area">
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Pending</div><div class="stat-value"><?= (int)$pending ?></div><div class="stat-sub">Waiting approval</div></div>
        <div class="stat-card"><div class="stat-label">Approved</div><div class="stat-value"><?= (int)$approved ?></div><div class="stat-sub">Ready to arrive</div></div>
        <div class="stat-card"><div class="stat-label">Checked in</div><div class="stat-value"><?= (int)$checked_in ?></div><div class="stat-sub">Currently in-house</div></div>
        <div class="stat-card"><div class="stat-label">Cancelled</div><div class="stat-value"><?= (int)$cancelled ?></div><div class="stat-sub">Rejected or cancelled</div></div>
      </div>

      <div class="card" style="margin-bottom:16px;">
        <div class="card-header">
          <div>
            <div class="card-title">Occupancy snapshot</div>
            <div class="card-subtitle">Quick health check for the property</div>
          </div>
        </div>
        <div style="display:grid;gap:12px;">
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-2);margin-bottom:6px;"><span>Suite occupancy</span><span><?= (int)$occupancy_pct ?>%</span></div>
            <div style="height:10px;background:var(--surface-3);border-radius:999px;overflow:hidden;"><div style="width:<?= (int)$occupancy_pct ?>%;height:100%;background:linear-gradient(90deg,var(--gold-dark),var(--gold));"></div></div>
          </div>
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
            <div class="stat-card" style="margin:0;"><div class="stat-label">Suites</div><div class="stat-value"><?= (int)$suites_total ?></div><div class="stat-sub">Inventory total</div></div>
            <div class="stat-card" style="margin:0;"><div class="stat-label">Guests</div><div class="stat-value"><?= (int)$guest_total ?></div><div class="stat-sub">Registered guests</div></div>
            <div class="stat-card" style="margin:0;"><div class="stat-label">Staff</div><div class="stat-value"><?= (int)$staff_total ?></div><div class="stat-sub">Admin accounts</div></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Booking lifecycle</div>
            <div class="card-subtitle">Distribution across current booking statuses</div>
          </div>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>Status</th><th>Count</th><th>Share</th></tr>
          </thead>
          <tbody>
            <?php
              $rows = [
                ['Pending', $pending], ['Approved', $approved], ['Checked in', $checked_in], ['Checked out', $checked_out], ['Cancelled / rejected', $cancelled],
              ];
              foreach ($rows as [$label, $count]):
                $share = round(($count / $booking_total) * 100);
            ?>
            <tr>
              <td><?= h($label) ?></td>
              <td><?= (int)$count ?></td>
              <td><?= (int)$share ?>%</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<?php render_footer(); ?>
