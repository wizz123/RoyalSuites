<?php
/* ============================================================
   The Royal Suites — Book a Suite
   book.php
   ============================================================ */
require_once __DIR__ . '/php/config.php';

boot_session();
require_guest_login();

$guest = current_guest();

$error = '';
$success = '';

// Fetch suites available for booking.
$suites = db()->query(
    "SELECT id, name, suite_type, floor, capacity, rate_per_night
     FROM suites
     WHERE status = 'available'
     ORDER BY rate_per_night ASC"
)->fetchAll();

$suite_id = $_POST['suite_id'] ?? ($_GET['suite_id'] ?? '');
$check_in = $_POST['check_in_date'] ?? '';
$check_out = $_POST['check_out_date'] ?? '';
$guests_count = $_POST['guests_count'] ?? '1';
$notes = $_POST['notes'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $suite_id = (int) $suite_id;
    $guests_count = (int) $guests_count;
    $notes = trim($notes);

    $selected_suite = null;
    foreach ($suites as $s) {
        if ((int) $s['id'] === $suite_id) {
            $selected_suite = $s;
            break;
        }
    }

    $today = new DateTime('today');
    $check_in_dt = DateTime::createFromFormat('Y-m-d', $check_in) ?: null;
    $check_out_dt = DateTime::createFromFormat('Y-m-d', $check_out) ?: null;

    if (!$selected_suite) {
        $error = 'Please select a valid, available suite.';
    } elseif (!$check_in_dt || !$check_out_dt) {
        $error = 'Please provide valid check-in and check-out dates.';
    } elseif ($check_in_dt < $today) {
        $error = 'Check-in date cannot be in the past.';
    } elseif ($check_out_dt <= $check_in_dt) {
        $error = 'Check-out date must be after the check-in date.';
    } elseif ($guests_count < 1 || $guests_count > (int) $selected_suite['capacity']) {
        $error = "This suite accommodates up to {$selected_suite['capacity']} guest(s).";
    } else {
        // Check for overlapping bookings on the same suite (excluding cancelled/rejected).
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE suite_id = ?
               AND status NOT IN ('cancelled', 'rejected')
               AND check_in_date < ?
               AND check_out_date > ?"
        );
        $stmt->execute([$selected_suite['id'], $check_out, $check_in]);
        $conflict = (int) $stmt->fetchColumn();

        if ($conflict > 0) {
            $error = 'This suite is already booked for part of the selected dates. Please choose different dates.';
        } else {
            $nights = $check_in_dt->diff($check_out_dt)->days;
            $total_amount = $nights * (float) $selected_suite['rate_per_night'];
            $reference_no = 'RS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            try {
                db()->prepare(
                    "INSERT INTO bookings
                        (reference_no, guest_id, suite_id, check_in_date, check_out_date, guests_count, total_amount, status, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
                )->execute([
                    $reference_no,
                    $guest['id'],
                    $selected_suite['id'],
                    $check_in,
                    $check_out,
                    $guests_count,
                    $total_amount,
                    $notes !== '' ? $notes : null,
                ]);

                header('Location: guest_dashboard.php?booked=1');
                exit;
            } catch (Exception $e) {
                $error = 'A system error occurred. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book a Suite — The Royal Suites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <style>
    .book-wrap { max-width: 760px; margin: 0 auto; padding: 32px 16px; }
    .back-link { display:inline-flex; align-items:center; gap:6px; font-size:13px; color:var(--text-2); text-decoration:none; margin-bottom:18px; }
    .suite-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(220px,1fr)); gap:12px; margin-bottom:24px; }
    .suite-option { border:1px solid var(--border,#e7e2d8); border-radius:14px; padding:14px; cursor:pointer; background:#fff; transition:border-color .15s; }
    .suite-option input { display:none; }
    .suite-option.selected { border-color:#92660c; box-shadow:0 0 0 1px #92660c inset; }
    .suite-name { font-weight:600; font-size:14px; }
    .suite-meta { font-size:12px; color:var(--text-2); margin-top:4px; }
    .suite-rate { font-size:14px; font-weight:600; margin-top:10px; color:#92660c; }
    .form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .summary-box { border:1px dashed var(--border,#e7e2d8); border-radius:12px; padding:14px; font-size:13px; color:var(--text-2); margin:18px 0; display:none; }
    .summary-box.visible { display:block; }
    .summary-box strong { color:var(--text-1); }
  </style>
</head>
<body>
  <div class="login-page">
    <div class="book-wrap">

      <div class="login-logo" style="margin-bottom:8px;">
        <img class="login-brand-logo" src="RoyalLogo.png" alt="Royal Suites logo">
        <div class="login-divider"></div>
        <span class="panel-label">Book a Suite</span>
      </div>

      <a href="guest_dashboard.php" class="back-link"><i class="ti ti-arrow-left" aria-hidden="true"></i> Back to dashboard</a>

      <?php if ($error): ?>
        <div class="login-error">
          <i class="ti ti-alert-circle" aria-hidden="true"></i>
          <?= h($error) ?>
        </div>
      <?php endif; ?>

      <?php if (empty($suites)): ?>
        <div class="login-error" style="background:#fdf0d5; color:#92660c;">
          <i class="ti ti-info-circle" aria-hidden="true"></i>
          No suites are currently available for booking. Please check back later.
        </div>
      <?php else: ?>

      <form method="POST" action="book.php" id="bookingForm" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label class="form-label">Choose a suite</label>
          <div class="suite-grid" id="suiteGrid">
            <?php foreach ($suites as $s): ?>
              <label class="suite-option" data-rate="<?= h($s['rate_per_night']) ?>" data-capacity="<?= (int) $s['capacity'] ?>">
                <input type="radio" name="suite_id" value="<?= (int) $s['id'] ?>" <?= (string) $suite_id === (string) $s['id'] ? 'checked' : '' ?> required>
                <div class="suite-name"><?= h($s['name']) ?></div>
                <div class="suite-meta">
                  <?= h($s['suite_type'] ?: 'Room') ?>
                  <?= $s['floor'] !== null ? ' · Floor ' . (int) $s['floor'] : '' ?>
                  · Up to <?= (int) $s['capacity'] ?> guest<?= (int) $s['capacity'] === 1 ? '' : 's' ?>
                </div>
                <div class="suite-rate">&#8369;<?= number_format((float) $s['rate_per_night'], 2) ?> / night</div>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="check_in_date">Check-in</label>
            <input class="form-input" type="date" id="check_in_date" name="check_in_date"
                   value="<?= h($check_in) ?>" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="check_out_date">Check-out</label>
            <input class="form-input" type="date" id="check_out_date" name="check_out_date"
                   value="<?= h($check_out) ?>" min="<?= date('Y-m-d') ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="guests_count">Number of guests</label>
          <input class="form-input" type="number" id="guests_count" name="guests_count" min="1"
                 value="<?= h($guests_count) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="notes">Special requests (optional)</label>
          <textarea class="form-input" id="notes" name="notes" rows="3" placeholder="e.g. late check-in, extra pillows..."><?= h($notes) ?></textarea>
        </div>

        <div class="summary-box" id="summaryBox"></div>

        <button type="submit" class="login-submit">
          <i class="ti ti-calendar-plus" aria-hidden="true"></i>
          Submit booking request
        </button>
        <p style="font-size:12px; color:var(--text-2); margin-top:10px; text-align:center;">
          Your booking will be reviewed by our team before confirmation.
        </p>
      </form>

      <?php endif; ?>
    </div>
  </div>

  <script>
    const suiteGrid = document.getElementById('suiteGrid');
    const checkInInput = document.getElementById('check_in_date');
    const checkOutInput = document.getElementById('check_out_date');
    const summaryBox = document.getElementById('summaryBox');

    function getSelectedSuite() {
      const checked = suiteGrid.querySelector('input[name="suite_id"]:checked');
      return checked ? checked.closest('.suite-option') : null;
    }

    function highlightSelected() {
      document.querySelectorAll('.suite-option').forEach(el => el.classList.remove('selected'));
      const sel = getSelectedSuite();
      if (sel) sel.classList.add('selected');
      updateSummary();
    }

    function updateSummary() {
      const sel = getSelectedSuite();
      const inDate = checkInInput.value;
      const outDate = checkOutInput.value;

      if (!sel || !inDate || !outDate) {
        summaryBox.classList.remove('visible');
        return;
      }

      const rate = parseFloat(sel.dataset.rate);
      const d1 = new Date(inDate);
      const d2 = new Date(outDate);
      const nights = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));

      if (nights <= 0 || isNaN(rate)) {
        summaryBox.classList.remove('visible');
        return;
      }

      const total = nights * rate;
      summaryBox.innerHTML =
        `<strong>${nights} night${nights === 1 ? '' : 's'}</strong> at ₱${rate.toLocaleString(undefined, {minimumFractionDigits:2})}/night &nbsp;→&nbsp; <strong>Estimated total: ₱${total.toLocaleString(undefined, {minimumFractionDigits:2})}</strong>`;
      summaryBox.classList.add('visible');
    }

    suiteGrid?.addEventListener('change', highlightSelected);
    checkInInput?.addEventListener('change', updateSummary);
    checkOutInput?.addEventListener('change', updateSummary);

    highlightSelected();
  </script>
</body>
</html>