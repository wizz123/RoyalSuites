<?php
/* ============================================================
   The Royal Suites — Check-ins
   checkins.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

$admin = current_admin();
$can_manage_checkins = is_super_admin() || !empty($admin['perms']['can_manage_checkins']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_manage_checkins) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $booking_id = (int)($_POST['id'] ?? 0);

    if (in_array($action, ['checkin', 'checkout'], true) && $booking_id > 0) {
        $new_status = $action === 'checkin' ? 'checked_in' : 'checked_out';
        try {
            db()->prepare("UPDATE bookings SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?")
                ->execute([$new_status, $admin['id'], $booking_id]);
            flash('success', 'Booking ' . str_replace('_', ' ', $new_status) . ' successfully.');
        } catch (Exception $e) {
            flash('error', 'Could not update check-in status.');
        }
    }
    header('Location: checkins.php');
    exit;
}

try {
    $today = date('Y-m-d');
    $arrivals = db()->prepare(
        "SELECT b.*, g.full_name AS guest_name, g.email AS guest_email, g.phone AS guest_phone, s.name AS suite_name
         FROM bookings b
         JOIN guests g ON g.id = b.guest_id
         JOIN suites s ON s.id = b.suite_id
         WHERE b.check_in_date <= ? AND b.check_out_date >= ? AND b.status IN ('approved','checked_in')
         ORDER BY FIELD(b.status,'approved','checked_in'), b.check_in_date ASC, b.created_at DESC"
    );
    $arrivals->execute([$today, $today]);
    $rows = $arrivals->fetchAll();

    $stats = [
        'today' => db()->prepare("SELECT COUNT(*) FROM bookings WHERE status='approved' AND check_in_date = ?"),
        'inhouse' => db()->query("SELECT COUNT(*) FROM bookings WHERE status='checked_in'")->fetchColumn(),
        'expected' => db()->prepare("SELECT COUNT(*) FROM bookings WHERE status='approved' AND check_in_date >= CURDATE()"),
    ];
    $stats['today']->execute([$today]);
    $stats['expected']->execute();
    $checkins_today = (int)$stats['today']->fetchColumn();
    $inhouse = (int)$stats['inhouse'];
    $expected = (int)$stats['expected']->fetchColumn();
} catch (Exception $e) {
    $rows = [];
    $checkins_today = $inhouse = $expected = 0;
}

render_head('Check-ins');
?>
<div class="admin-layout">
  <?php render_sidebar('checkins'); ?>

  <div class="page-content">
    <?php render_topbar('Check-ins', 'Manage arrivals and in-house guests'); ?>

    <main class="main-area">
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Check-ins today</div><div class="stat-value"><?= (int)$checkins_today ?></div><div class="stat-sub">Approved for arrival</div></div>
        <div class="stat-card"><div class="stat-label">In house</div><div class="stat-value"><?= (int)$inhouse ?></div><div class="stat-sub">Currently checked in</div></div>
        <div class="stat-card"><div class="stat-label">Expected arrivals</div><div class="stat-value"><?= (int)$expected ?></div><div class="stat-sub">Approved bookings ahead</div></div>
        <div class="stat-card"><div class="stat-label">Permission</div><div class="stat-value" style="font-size:18px;"><?= $can_manage_checkins ? 'Enabled' : 'Locked' ?></div><div class="stat-sub"><?= $can_manage_checkins ? 'Can process arrivals' : 'Contact super admin' ?></div></div>
      </div>

      <?php if (!$can_manage_checkins): ?>
      <div class="info-bar warning" style="margin-bottom:16px;"><i class="ti ti-lock" aria-hidden="true"></i> Your account does not have permission to manage check-ins.</div>
      <?php endif; ?>

      <div class="card" style="padding:0;">
        <div class="card-header" style="padding:18px 24px 0;">
          <div>
            <div class="card-title">Arrival list</div>
            <div class="card-subtitle">Guests with approved check-in dates today or earlier</div>
          </div>
        </div>

        <table class="data-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th style="padding-left:24px;">Guest</th>
              <th>Suite</th>
              <th>Arrival</th>
              <th>Departure</th>
              <th>Status</th>
              <th style="padding-right:24px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">No arrivals found.</td></tr>
            <?php else: foreach ($rows as $row): ?>
              <tr>
                <td style="padding-left:24px;">
                  <div class="guest-cell">
                    <div class="avatar avatar-blue" style="width:30px;height:30px;font-size:11px;"><?= h(initials($row['guest_name'])) ?></div>
                    <div>
                      <div class="guest-name"><?= h($row['guest_name']) ?></div>
                      <div class="guest-email"><?= h($row['guest_email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= h($row['suite_name']) ?></td>
                <td><?= h(date('M j, Y', strtotime($row['check_in_date']))) ?></td>
                <td><?= h(date('M j, Y', strtotime($row['check_out_date']))) ?></td>
                <td><?= status_pill($row['status']) ?></td>
                <td style="padding-right:24px;">
                  <?php if ($can_manage_checkins): ?>
                    <div style="display:flex;gap:4px;">
                      <?php if ($row['status'] === 'approved'): ?>
                        <form method="POST" action="checkins.php">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="checkin">
                          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                          <button type="submit" class="btn btn-approve btn-sm"><i class="ti ti-door-enter" aria-hidden="true"></i> Check in</button>
                        </form>
                      <?php else: ?>
                        <span style="font-size:11px;color:var(--text-3);">Checked in</span>
                        <form method="POST" action="checkins.php">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="checkout">
                          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                          <button type="submit" class="btn btn-sm"><i class="ti ti-door-exit" aria-hidden="true"></i> Check out</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <span style="font-size:11px;color:var(--text-3);">Read only</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<?php render_footer(); ?>
