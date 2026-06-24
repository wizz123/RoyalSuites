<?php
/* ============================================================
   The Royal Suites — Audit Logs
   auditlogs.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_super_admin();

try {
    $logs = db()->query(
        "SELECT l.*, a.full_name AS admin_name
         FROM audit_logs l
         LEFT JOIN admins a ON a.id = l.admin_id
         ORDER BY l.created_at DESC
         LIMIT 100"
    )->fetchAll();
} catch (Exception $e) {
    $logs = [];
}

render_head('Audit Logs');
?>
<div class="admin-layout">
  <?php render_sidebar('auditlogs'); ?>
  <div class="page-content">
    <?php render_topbar('Audit logs', 'Recent admin activity and security events'); ?>
    <main class="main-area">
      <div class="card" style="padding:0;">
        <div class="card-header" style="padding:18px 24px 0;">
          <div>
            <div class="card-title">Activity stream</div>
            <div class="card-subtitle">Latest 100 admin actions</div>
          </div>
        </div>
        <table class="data-table" style="margin-top:8px;">
          <thead>
            <tr>
              <th style="padding-left:24px;">Time</th>
              <th>Admin</th>
              <th>Action</th>
              <th>Target</th>
              <th>Detail</th>
              <th>IP address</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">No audit logs found.</td></tr>
            <?php else: foreach ($logs as $log): ?>
              <tr>
                <td style="padding-left:24px;font-size:12px;color:var(--text-3);"><?= h(date('M j, Y h:i A', strtotime($log['created_at']))) ?></td>
                <td><?= h($log['admin_name'] ?? 'System') ?></td>
                <td><span class="pill pill-staff"><?= h(str_replace('_', ' ', $log['action'])) ?></span></td>
                <td><?= h($log['target'] ?? '—') ?></td>
                <td style="font-size:12px;color:var(--text-3);"><?= h($log['detail'] ?? '—') ?></td>
                <td style="font-size:12px;color:var(--text-3);"><?= h($log['ip_address'] ?? '—') ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<?php render_footer(); ?>
