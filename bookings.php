<?php
/* ============================================================
   The Royal Suites — Admin Panel
   bookings.php  ·  Approve / reject bookings & reservations
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

$admin   = current_admin();
$is_super = is_super_admin();
$can_approve = $is_super || $admin['perms']['can_approve_bookings'];

/* ── Handle POST actions ──────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_approve) {
    verify_csrf();
    $action     = $_POST['action'] ?? '';
    $booking_id = (int)($_POST['id'] ?? 0);

    $allowed = ['approve', 'reject', 'checkin', 'checkout'];
    $map     = [
        'approve'  => 'approved',
        'reject'   => 'rejected',
        'checkin'  => 'checked_in',
        'checkout' => 'checked_out',
    ];

    if (in_array($action, $allowed) && $booking_id > 0) {
        try {
            $new_status = $map[$action];
            $stmt = db()->prepare(
                "UPDATE bookings SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?"
            );
            $stmt->execute([$new_status, $admin['id'], $booking_id]);

            db()->prepare(
                "INSERT INTO audit_logs (admin_id, action, target, ip_address)
                 VALUES (?, ?, ?, ?)"
            )->execute([
                $admin['id'],
                "booking_{$action}",
                "booking #{$booking_id}",
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);

            flash('success', 'Booking ' . ucfirst($new_status) . ' successfully.');
        } catch (Exception $e) {
            flash('error', 'Could not update booking. Please try again.');
        }
    }
    header('Location: bookings.php');
    exit;
}

/* ── Filters ──────────────────────────────────────────────── */
$filter   = $_GET['status'] ?? 'all';
$search   = trim($_GET['q'] ?? '');
$page_num = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page_num - 1) * $per_page;

$where  = [];
$params = [];

if ($filter !== 'all') {
    $where[]  = 'b.status = ?';
    $params[] = $filter;
}
if ($search !== '') {
    $where[]  = '(g.full_name LIKE ? OR g.email LIKE ? OR b.reference_no LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $count_stmt = db()->prepare(
        "SELECT COUNT(*) FROM bookings b JOIN guests g ON g.id=b.guest_id $where_sql"
    );
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();

    $stmt = db()->prepare(
        "SELECT b.*, g.full_name AS guest_name, g.email AS guest_email,
                g.phone AS guest_phone, s.name AS suite_name,
                a.full_name AS reviewed_by_name
         FROM bookings b
         JOIN guests g ON g.id = b.guest_id
         JOIN suites s ON s.id = b.suite_id
         LEFT JOIN admins a ON a.id = b.reviewed_by
         $where_sql
         ORDER BY FIELD(b.status,'pending','approved','checked_in','checked_out','rejected','cancelled'),
                  b.created_at DESC
         LIMIT $per_page OFFSET $offset"
    );
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $bookings = [];
    $total    = 0;
}

$total_pages = (int)ceil($total / $per_page);

render_head('Bookings');
?>
<div class="admin-layout">
  <?php render_sidebar('bookings'); ?>

  <div class="page-content">
    <?php render_topbar('Bookings & Reservations', 'Review and manage all guest bookings'); ?>

    <main class="main-area">

      <?php if (!$can_approve): ?>
      <div class="info-bar warning" style="margin-bottom:16px;">
        <i class="ti ti-lock" aria-hidden="true"></i>
        Your account does not have permission to approve or reject bookings. Contact the Super Admin.
      </div>
      <?php endif; ?>

      <!-- Filters -->
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap;">
        <div style="display:flex;gap:4px;">
          <?php
          $statuses = ['all'=>'All','pending'=>'Pending','approved'=>'Approved',
                       'checked_in'=>'Checked in','rejected'=>'Rejected','cancelled'=>'Cancelled'];
          foreach ($statuses as $val => $label):
            $active = $filter === $val ? 'style="background:var(--gold-bg);color:var(--gold);border-color:var(--gold-muted);"' : '';
          ?>
          <a href="?status=<?= h($val) ?>&q=<?= h($search) ?>"
             class="btn btn-sm" <?= $active ?>>
            <?= h($label) ?>
          </a>
          <?php endforeach; ?>
        </div>

        <form method="GET" action="bookings.php" style="margin-left:auto;display:flex;gap:6px;">
          <input type="hidden" name="status" value="<?= h($filter) ?>">
          <input class="form-input" type="search" name="q" value="<?= h($search) ?>"
                 placeholder="Search guest or reference…" style="width:220px;">
          <button type="submit" class="btn btn-sm">
            <i class="ti ti-search" aria-hidden="true"></i>
          </button>
        </form>
      </div>

      <!-- Table -->
      <div class="card" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th style="padding-left:24px;">Ref #</th>
              <th>Guest</th>
              <th>Suite</th>
              <th>Check-in</th>
              <th>Check-out</th>
              <th>Nights</th>
              <th>Amount</th>
              <th>Status</th>
              <th style="padding-right:24px;">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($bookings)): ?>
            <tr>
              <td colspan="9" style="text-align:center;padding:32px;color:var(--text-3);">
                No bookings found.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($bookings as $b):
              $nights = (int)((strtotime($b['check_out_date']) - strtotime($b['check_in_date'])) / 86400);
            ?>
            <tr>
              <td style="padding-left:24px;">
                <span style="font-family:monospace;font-size:12px;color:var(--text-2);">
                  <?= h($b['reference_no']) ?>
                </span>
              </td>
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
              <td style="text-align:center;"><?= $nights ?></td>
              <td>₱<?= number_format($b['total_amount'], 2) ?></td>
              <td><?= status_pill($b['status']) ?></td>
              <td style="padding-right:24px;">
                <?php if ($b['status'] === 'pending' && $can_approve): ?>
                <div style="display:flex;gap:4px;">
                  <form method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" class="btn btn-approve btn-sm">
                      <i class="ti ti-check" aria-hidden="true"></i> Approve
                    </button>
                  </form>
                  <form method="POST" style="display:inline;"
                        onsubmit="return confirm('Reject this booking?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" class="btn btn-reject btn-sm">
                      <i class="ti ti-x" aria-hidden="true"></i> Reject
                    </button>
                  </form>
                </div>

                <?php elseif ($b['status'] === 'approved' && $can_approve): ?>
                <form method="POST" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="checkin">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button type="submit" class="btn btn-approve btn-sm">
                    <i class="ti ti-door-enter" aria-hidden="true"></i> Check in
                  </button>
                </form>

                <?php elseif ($b['status'] === 'checked_in' && $can_approve): ?>
                <form method="POST" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="checkout">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button type="submit" class="btn btn-sm">
                    <i class="ti ti-door-exit" aria-hidden="true"></i> Check out
                  </button>
                </form>

                <?php else: ?>
                <span style="font-size:11px;color:var(--text-3);">
                  <?= $b['reviewed_by_name'] ? 'by ' . h($b['reviewed_by_name']) : '—' ?>
                </span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:16px;">
        <div style="font-size:12px;color:var(--text-3);">
          Showing <?= ($offset + 1) ?>–<?= min($offset + $per_page, $total) ?> of <?= $total ?> bookings
        </div>
        <div style="display:flex;gap:4px;">
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
          <a href="?status=<?= h($filter) ?>&q=<?= h($search) ?>&page=<?= $p ?>"
             class="btn btn-sm"
             <?= $p === $page_num ? 'style="background:var(--gold-bg);color:var(--gold);border-color:var(--gold-muted);"' : '' ?>>
            <?= $p ?>
          </a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>

    </main>
  </div>
</div>

<?php render_footer(); ?>
