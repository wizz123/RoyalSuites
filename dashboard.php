<?php
/* ============================================================
   The Royal Suites — Admin Panel
   dashboard.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

$admin = current_admin();

// Stats
try {
    $pending   = db()->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
    $today_ci  = db()->query("SELECT COUNT(*) FROM bookings WHERE status='approved' AND check_in_date = CURDATE()")->fetchColumn();
    $occupied  = db()->query("SELECT COUNT(*) FROM suites WHERE status='occupied'")->fetchColumn();
    $cancelled = db()->query("SELECT COUNT(*) FROM bookings WHERE status IN ('cancelled','rejected') AND WEEK(updated_at)=WEEK(NOW())")->fetchColumn();
    $total_suites = db()->query("SELECT COUNT(*) FROM suites")->fetchColumn();

    // Recent bookings
    $stmt = db()->query(
        "SELECT b.*, g.full_name AS guest_name, g.email AS guest_email,
                s.name AS suite_name
         FROM bookings b
         JOIN guests g ON g.id = b.guest_id
         JOIN suites s ON s.id = b.suite_id
         ORDER BY b.created_at DESC
         LIMIT 6"
    );
    $recent = $stmt->fetchAll();
} catch (Exception $e) {
    $pending = $today_ci = $occupied = $cancelled = $total_suites = 0;
    $recent = [];
}

render_head('Dashboard');
?>
<div class="admin-layout">
  <?php render_sidebar('dashboard'); ?>

  <div class="page-content">
    <?php render_topbar('Dashboard', date('l, F j, Y')); ?>

    <main class="main-area">

      <!-- Stat cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon"><i class="ti ti-calendar-clock" aria-hidden="true"></i></div>
          <div class="stat-label">Pending bookings</div>
          <div class="stat-value"><?= (int)$pending ?></div>
          <div class="stat-sub">Awaiting approval</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="color:var(--green)"><i class="ti ti-door-enter" aria-hidden="true"></i></div>
          <div class="stat-label">Check-ins today</div>
          <div class="stat-value"><?= (int)$today_ci ?></div>
          <div class="stat-sub">Guests arriving</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="color:var(--blue)"><i class="ti ti-bed" aria-hidden="true"></i></div>
          <div class="stat-label">Occupied suites</div>
          <div class="stat-value"><?= (int)$occupied ?> <span style="font-size:14px;color:var(--text-3)">/ <?= (int)$total_suites ?></span></div>
          <div class="stat-sub">Currently in use</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="color:var(--red)"><i class="ti ti-calendar-x" aria-hidden="true"></i></div>
          <div class="stat-label">Cancellations</div>
          <div class="stat-value"><?= (int)$cancelled ?></div>
          <div class="stat-sub">This week</div>
        </div>
      </div>

      <!-- Recent bookings -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Recent bookings</div>
            <div class="card-subtitle">Latest reservation activity</div>
          </div>
          <a href="bookings.php" class="btn btn-sm">
            <i class="ti ti-arrow-right" aria-hidden="true"></i> View all
          </a>
        </div>

        <?php if (empty($recent)): ?>
          <p style="font-size:13px;color:var(--text-3);text-align:center;padding:24px 0;">
            No bookings yet.
          </p>
        <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Guest</th>
              <th>Suite</th>
              <th>Check-in</th>
              <th>Check-out</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $b): ?>
            <tr>
              <td>
                <div class="guest-cell">
                  <div class="avatar avatar-blue" style="width:30px;height:30px;font-size:11px;">
                    <?= h(initials($b['guest_name'])) ?>
                  </div>
                  <div>
                    <div class="guest-name"><?= h($b['guest_name']) ?></div>
                    <div class="guest-email"><?= h($b['guest_email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= h($b['suite_name']) ?></td>
              <td><?= h(date('M j, Y', strtotime($b['check_in_date']))) ?></td>
              <td><?= h(date('M j, Y', strtotime($b['check_out_date']))) ?></td>
              <td><?= status_pill($b['status']) ?></td>
              <td>
                <?php if ($b['status'] === 'pending' && ($admin['perms']['can_approve_bookings'] || is_super_admin())): ?>
                <div style="display:flex;gap:4px;">
                  <form method="POST" action="bookings.php" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" class="btn btn-approve btn-sm">
                      <i class="ti ti-check" aria-hidden="true"></i> Approve
                    </button>
                  </form>
                  <form method="POST" action="bookings.php" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" class="btn btn-reject btn-sm">
                      <i class="ti ti-x" aria-hidden="true"></i> Reject
                    </button>
                  </form>
                </div>
                <?php else: ?>
                  <a href="bookings.php?view=<?= (int)$b['id'] ?>" class="btn btn-sm">
                    <i class="ti ti-eye" aria-hidden="true"></i> View
                  </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<?php render_footer(); ?>
