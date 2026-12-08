<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();
$db = db();
$queue = queue_list($db);
page_start('Staff queue', 20); ?>
<div class="row"><h1>Queue</h1>
  <?= post_btn('next', 0, 'Call next patient') ?>
  <form class="inline" method="post" action="<?= BASE ?>/staff/logout.php"><?= csrf_field() ?><button class="quiet">Sign out</button></form>
</div>

<h2>Waiting (<?= count($queue) ?>)</h2>
<?php if (!$queue) echo '<p class="muted">No one is waiting. Check in a booked patient or add a walk-in.</p>'; ?>
<table><?php foreach ($queue as $i => $a): ?>
  <tr><td><?= $i + 1 ?></td><td><?= h($a['name']) ?><br><span class="muted"><?= h($a['student_id']) ?>, <?= h($a['reason']) ?></span></td>
  <td><?= $a['is_priority'] ? '<strong>Emergency</strong>' : '' ?></td>
  <td><?= post_btn('priority', $a['id'], 'Emergency', 'quiet') ?> <?= post_btn('noshow', $a['id'], 'No-show', 'danger') ?></td></tr>
<?php endforeach; ?></table>

<h2>With the nurse</h2>
<table><?php foreach (list_appts($db, 'in_progress') as $a): ?>
  <tr><td><?= h($a['name']) ?><br><span class="muted"><?= h($a['student_id']) ?></span></td>
  <td><?= post_btn('done', $a['id'], 'Mark as seen') ?> <?= post_btn('noshow', $a['id'], 'No-show', 'danger') ?></td></tr>
<?php endforeach; ?></table>

<h2>Booked today</h2>
<table><?php foreach (list_appts($db, 'booked', date('Y-m-d')) as $a): ?>
  <tr><td><?= h(substr($a['start_time'], 0, 5)) ?></td><td><?= h($a['name']) ?><br><span class="muted"><?= h($a['student_id']) ?></span></td>
  <td><?= post_btn('checkin', $a['id'], 'Check in') ?> <?= post_btn('noshow', $a['id'], 'No-show', 'danger') ?></td></tr>
<?php endforeach; ?></table>

<h2>Add a walk-in</h2>
<form method="post" action="<?= BASE ?>/staff/action.php" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="walkin">
  <input name="student_id" placeholder="Student ID" aria-label="Student ID" required>
  <input name="name" placeholder="Full name" aria-label="Full name" required>
  <input name="phone" placeholder="Phone" aria-label="Phone" required>
  <select name="reason" aria-label="Reason"><?php foreach (REASONS as $r) echo '<option value="' . h($r) . '">' . h(ucfirst($r)) . '</option>'; ?></select>
  <button type="submit">Add to queue</button>
</form>

<h2>Add a slot</h2>
<form method="post" action="<?= BASE ?>/staff/action.php" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="addslot">
  <input name="date" type="date" aria-label="Date" required>
  <input name="start_time" type="time" aria-label="Start time" required>
  <input name="capacity" type="number" min="1" value="4" aria-label="Capacity" required>
  <button class="quiet" type="submit">Add slot</button>
</form>
<?php page_end();
