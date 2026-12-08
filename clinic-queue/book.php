<?php
require __DIR__ . '/includes/bootstrap.php';
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        foreach (['student_id', 'name', 'phone', 'reason', 'slot_id'] as $k)
            if (trim($_POST[$k] ?? '') === '') throw new ClinicError('Fill in every field.');
        $pid = patient_id($db, trim($_POST['student_id']), trim($_POST['name']), trim($_POST['phone']));
        $id = book_slot($db, $pid, (int)$_POST['slot_id'], $_POST['reason']);
        $s = $db->prepare("SELECT ref FROM appointments WHERE id=?");
        $s->execute([$id]);
        $ref = $s->fetchColumn();
        notify($db, $id, 'confirmation', "Clinic booking confirmed. Reference: $ref");
        redirect(BASE . '/status.php?ref=' . urlencode($ref));
    } catch (ClinicError $e) {
        flash($e->getMessage());
        redirect(BASE . '/book.php');
    }
}
$slots = open_slots($db, date('Y-m-d'));
page_start('Book a clinic visit'); ?>
<h1>Book a clinic visit</h1>
<?php if (!$slots) echo '<p>No slots are open right now. Check again later or visit the clinic desk.</p>'; ?>
<form method="post"><?= csrf_field() ?>
  <label for="student_id">Student ID</label><input id="student_id" name="student_id" required>
  <label for="name">Full name</label><input id="name" name="name" required>
  <label for="phone">Phone number (for SMS)</label><input id="phone" name="phone" inputmode="tel" placeholder="024 123 4567" required>
  <label for="reason">Reason for visit</label>
  <select id="reason" name="reason"><?php foreach (REASONS as $r) echo '<option value="' . h($r) . '">' . h(ucfirst($r)) . '</option>'; ?></select>
  <label for="slot_id">Time slot</label>
  <select id="slot_id" name="slot_id"><?php foreach ($slots as $s)
      echo '<option value="' . (int)$s['id'] . '">' . h($s['slot_date']) . ' at ' . h(substr($s['start_time'], 0, 5)) . ' (' . (int)$s['free'] . ' free)</option>'; ?></select>
  <p><button type="submit">Book appointment</button></p>
</form>
<?php page_end();
