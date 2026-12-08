<?php
// Run once in the browser, then DELETE this file.
require __DIR__ . '/includes/bootstrap.php';
$db = db();
$db->prepare("INSERT IGNORE INTO staff(username, password_hash) VALUES (?, ?)")
   ->execute(['nurse', password_hash('changeme', PASSWORD_DEFAULT)]);
for ($h = 9; $h < 16; $h++) {
    $db->prepare("INSERT IGNORE INTO slots(slot_date, start_time, capacity) VALUES (?, ?, 4)")
       ->execute([date('Y-m-d'), sprintf('%02d:00:00', $h)]);
}
echo 'Setup done. Staff login: nurse / changeme. Change the password, then delete setup.php.';
