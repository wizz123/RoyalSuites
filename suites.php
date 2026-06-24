<?php
/* ============================================================
   The Royal Suites — Suites & Rooms
   suites.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_login();

try {
    $rows = db()->query("SELECT * FROM suites ORDER BY floor ASC, name ASC")->fetchAll();
    $total = count($rows);
    $available = 0;
    $occupied = 0;
    $maintenance = 0;
    foreach ($rows as $row) {
        if ($row['status'] === 'available') $available++;
        if ($row['status'] === 'occupied') $occupied++;
        if ($row['status'] === 'maintenance') $maintenance++;
    }
} catch (Exception $e) {
    $rows = [];
    $total = $available = $occupied = $maintenance = 0;
}

render_head('Suites & Rooms');
?>
<div class="admin-layout">
  <?php render_sidebar('suites'); ?>
  <div class="page-content">
    <?php render_topbar('Suites & rooms', 'Overview of room inventory and status'); ?>
    <main class="main-area">
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total suites</div><div class="stat-value"><?= (int)$total ?></div><div class="stat-sub">Across all floors</div></div>
        <div class="stat-card"><div class="stat-label">Available</div><div class="stat-value"><?= (int)$available ?></div><div class="stat-sub">Ready for booking</div></div>
        <div class="stat-card"><div class="stat-label">Occupied</div><div class="stat-value"><?= (int)$occupied ?></div><div class="stat-sub">Currently in use</div></div>
        <div class="stat-card"><div class="stat-label">Maintenance</div><div class="stat-value"><?= (int)$maintenance ?></div><div class="stat-sub">Unavailable rooms</div></div>
      </div>

      <div class="card" style="padding:0;">
        <div class="card-header" style="padding:18px 24px 0;">
          <div>
            <div class="card-title">Suite inventory</div>
            <div class="card-subtitle">Live room status pulled from the database</div>
          </div>
        </div>
        <table class="data-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th style="padding-left:24px;">Suite</th>
              <th>Type</th>
              <th>Floor</th>
              <th>Capacity</th>
              <th>Rate / night</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">No suites found.</td></tr>
            <?php else: foreach ($rows as $row): ?>
              <tr>
                <td style="padding-left:24px;">
                  <div class="guest-cell">
                    <div class="avatar avatar-gold" style="width:30px;height:30px;font-size:11px;"><i class="ti ti-building" aria-hidden="true"></i></div>
                    <div>
                      <div class="guest-name"><?= h($row['name']) ?></div>
                      <div class="guest-email">Suite #<?= (int)$row['id'] ?></div>
                    </div>
                  </div>
                </td>
                <td><?= h($row['suite_type'] ?? '—') ?></td>
                <td><?= $row['floor'] !== null ? (int)$row['floor'] : '—' ?></td>
                <td><?= (int)$row['capacity'] ?></td>
                <td>₱<?= number_format((float)$row['rate_per_night'], 2) ?></td>
                <td>
                  <?php
                    $status = $row['status'];
                    if ($status === 'available') echo '<span class="pill pill-approved">Available</span>';
                    elseif ($status === 'occupied') echo '<span class="pill pill-pending">Occupied</span>';
                    else echo '<span class="pill pill-rejected">Maintenance</span>';
                  ?>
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
