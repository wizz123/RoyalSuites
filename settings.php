<?php
/* ============================================================
   The Royal Suites — Settings
   settings.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/layout.php';
require_super_admin();

$settings_saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $settings_saved = true;
    flash('success', 'Settings saved locally for this session.');
    header('Location: settings.php');
    exit;
}

render_head('Settings');
?>
<div class="admin-layout">
  <?php render_sidebar('settings'); ?>
  <div class="page-content">
    <?php render_topbar('Settings', 'System preferences and panel branding'); ?>
    <main class="main-area">
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Access</div><div class="stat-value" style="font-size:18px;">Super Admin</div><div class="stat-sub">Restricted to owner</div></div>
        <div class="stat-card"><div class="stat-label">Theme</div><div class="stat-value" style="font-size:18px;">Royal Gold</div><div class="stat-sub">Matches current CSS</div></div>
        <div class="stat-card"><div class="stat-label">Branding</div><div class="stat-value" style="font-size:18px;">RoyalLogo</div><div class="stat-sub">Shared login artwork</div></div>
        <div class="stat-card"><div class="stat-label">Session</div><div class="stat-value" style="font-size:18px;">Secure</div><div class="stat-sub">Cookie + CSRF enabled</div></div>
      </div>

      <div class="card" style="max-width:820px;">
        <div class="card-header">
          <div>
            <div class="card-title">Panel settings</div>
            <div class="card-subtitle">Placeholder controls that match the current UI</div>
          </div>
        </div>
        <form method="POST" action="settings.php">
          <?= csrf_field() ?>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="site_name">Site name</label>
              <input class="form-input" id="site_name" name="site_name" value="The Royal Suites">
            </div>
            <div class="form-group">
              <label class="form-label" for="contact_email">Contact email</label>
              <input class="form-input" id="contact_email" name="contact_email" value="admin@royalsuites.ph">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="timezone">Timezone</label>
              <input class="form-input" id="timezone" name="timezone" value="Asia/Manila">
            </div>
            <div class="form-group">
              <label class="form-label" for="booking_window">Booking window</label>
              <input class="form-input" id="booking_window" name="booking_window" value="365 days">
            </div>
          </div>

          <div class="perm-list" style="margin-top:4px;">
            <div class="perm-row"><div class="perm-label"><i class="ti ti-bell" aria-hidden="true"></i> Email notifications</div><label class="toggle-switch"><input type="checkbox" checked><span class="toggle-track"></span></label></div>
            <div class="perm-row"><div class="perm-label"><i class="ti ti-shield-lock" aria-hidden="true"></i> Require staff permissions</div><label class="toggle-switch"><input type="checkbox" checked><span class="toggle-track"></span></label></div>
            <div class="perm-row"><div class="perm-label"><i class="ti ti-device-desktop" aria-hidden="true"></i> Show analytics on login</div><label class="toggle-switch"><input type="checkbox"><span class="toggle-track"></span></label></div>
          </div>

          <div style="display:flex;gap:10px;margin-top:18px;">
            <button type="submit" class="btn btn-gold"><i class="ti ti-device-floppy" aria-hidden="true"></i> Save settings</button>
            <a href="dashboard.php" class="btn">Cancel</a>
          </div>
        </form>
      </div>
    </main>
  </div>
</div>
<?php render_footer(); ?>
