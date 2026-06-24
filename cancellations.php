<?php
/* ============================================================
   The Royal Suites — Cancellations
   cancellations.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

$admin = current_admin();
$can_cancel = is_super_admin() || !empty($admin['perms']['can_handle_cancellations']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_cancel) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $booking_id = (int)($_POST['id'] ?? 0);

    if ($action === 'cancel' && $booking_id > 0) {
        try {
            db()->prepare("UPDATE bookings SET status='cancelled', reviewed_by=?, reviewed_at=NOW() WHERE id=?")
                ->execute([$admin['id'], $booking_id]);
            flash('success', 'Booking cancelled successfully.');
        } catch (Exception $e) {
            flash('error', 'Could not cancel booking.');
        }
    }
    header('Location: cancellations.php');
    exit;
}

try {
    $stmt = db()->query(
        "SELECT b.*, g.full_name AS guest_name, g.email AS guest_email, s.name AS suite_name, a.full_name AS reviewed_by_name
         FROM bookings b
         JOIN guests g ON g.id = b.guest_id
         JOIN suites s ON s.id = b.suite_id
         LEFT JOIN admins a ON a.id = b.reviewed_by
         WHERE b.status IN ('cancelled','rejected')
         ORDER BY b.updated_at DESC"
    );
    $rows = $stmt->fetchAll();
    $total = count($rows);
} catch (Exception $e) {
    $rows = [];
    $total = 0;
}

render_head('Cancellations');
?>
<div class="admin-layout">
  <?php render_sidebar('cancellations'); ?>
  <div class="page-content">
    <?php render_topbar('Cancellations', 'Review cancelled and rejected bookings'); ?>
    <main class="main-area">
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total cancellations</div><div class="stat-value"><?= (int)$total ?></div><div class="stat-sub">Cancelled or rejected</div></div>
        <div class="stat-card"><div class="stat-label">Permission</div><div class="stat-value" style="font-size:18px;"><?= $can_cancel ? 'Enabled' : 'Locked' ?></div><div class="stat-sub"><?= $can_cancel ? 'Can cancel bookings' : 'Contact super admin' ?></div></div>
        <div class="stat-card"><div class="stat-label">View</div><div class="stat-value" style="font-size:18px;">History</div><div class="stat-sub">Audit trail below</div></div>
        <div class="stat-card"><div class="stat-label">Note</div><div class="stat-value" style="font-size:18px;">No restore</div><div class="stat-sub">Use bookings page for active items</div></div>
      </div>

      <?php if (!$can_cancel): ?>
      <div class="info-bar warning" style="margin-bottom:16px;"><i class="ti ti-lock" aria-hidden="true"></i> Your account does not have permission to handle cancellations.</div>
      <?php endif; ?>

      <div class="card" style="padding:0;">
        <div class="card-header" style="padding:18px 24px 0;">
          <div>
            <div class="card-title">Cancellation log</div>
            <div class="card-subtitle">Cancelled and rejected bookings</div>
          </div>
        </div>
        <table class="data-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th style="padding-left:24px;">Guest</th>
              <th>Suite</th>
              <th>Status</th>
              <th>Updated</th>
              <th>Handled by</th>
              <th style="padding-right:24px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">No cancellations yet.</td></tr>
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
                <td><?= status_pill($row['status']) ?></td>
                <td style="font-size:12px;color:var(--text-3);"><?= h(date('M j, Y h:i A', strtotime($row['updated_at']))) ?></td>
                <td style="font-size:12px;color:var(--text-3;"><?= $row['reviewed_by_name'] ? h($row['reviewed_by_name']) : '—' ?></td>
                <td style="padding-right:24px;">
                  <?php if ($can_cancel && $row['status'] !== 'cancelled'): ?>
                    <form method="POST" action="cancellations.php" onsubmit="return confirm('Cancel this booking?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="cancel">
                      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                      <button type="submit" class="btn btn-reject btn-sm"><i class="ti ti-calendar-x" aria-hidden="true"></i> Cancel</button>
                    </form>
                  <?php else: ?>
                    <span style="font-size:11px;color:var(--text-3);">Archived</span>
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
