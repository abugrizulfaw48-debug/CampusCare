<?php
require __DIR__ . '/includes/bootstrap.php';
$db = db();
$a = get_by_ref($db, $_GET['ref'] ?? '');
if (!$a) { http_response_code(404); exit('Appointment not found.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['do'] ?? '') === 'cancel') cancel_appt($db, $a['id']);
        elseif (($_POST['do'] ?? '') === 'reschedule') reschedule($db, $a['id'], (int)($_POST['slot_id'] ?? 0));
    } catch (ClinicError $e) { flash($e->getMessage()); }
    redirect(BASE . '/status.php?ref=' . urlencode($a['ref']));
}
$pos = position($db, $a['id']);
$slots = open_slots($db, date('Y-m-d'));
page_start('Your appointment', 30); ?>
<h1>Your appointment</h1>
<p><?= h($a['name']) ?>. Reference <strong><?= h($a['ref']) ?></strong>. Keep this page's link.</p>
<p>Status: <strong><?= h(str_replace('_', ' ', $a['status'])) ?></strong></p>
<?php if ($a['status'] === 'booked'): ?>
  <p>Booked for <?= h($a['slot_date']) ?> at <?= h(substr($a['start_time'], 0, 5)) ?>. Ask the clinic desk to check you in when you arrive.</p>
<?php elseif ($pos): ?>
  <p class="muted">Your place in line</p><p class="big"><?= (int)$pos ?></p>
  <p>Estimated wait: about <?= ($pos - 1) * AVG_MINUTES ?> minutes. This page refreshes every 30 seconds.</p>
<?php elseif ($a['status'] === 'in_progress'): ?>
  <p>It is your turn. Please go in.</p>
<?php endif; ?>
<?php if ($a['status'] === 'booked'): ?>
  <h2>Change of plans?</h2>
  <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="reschedule">
    <select name="slot_id" aria-label="New slot"><?php foreach ($slots as $s)
      echo '<option value="' . (int)$s['id'] . '">' . h($s['slot_date']) . ' at ' . h(substr($s['start_time'], 0, 5)) . '</option>'; ?></select>
    <button class="quiet" type="submit">Move appointment</button>
  </form>
<?php endif; ?>
<?php if (in_array($a['status'], ['booked', 'waiting'], true)): ?>
  <form method="post" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><button class="danger">Cancel appointment</button></form>
<?php endif; ?>
<?php page_end();
