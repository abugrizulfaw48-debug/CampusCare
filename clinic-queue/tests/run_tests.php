<?php
// Run from the project folder:  C:\xampp\php\php.exe tests\run_tests.php
// Uses a separate database called clinic_test, so your real data is never touched.
putenv('CLINIC_DB=clinic_test');
require __DIR__ . '/../config.php';

$raw = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$raw->exec('CREATE DATABASE IF NOT EXISTS clinic_test');
$raw->exec('USE clinic_test');
foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/../schema.sql')))) as $sql) $raw->exec($sql);

require __DIR__ . '/../includes/bootstrap.php';
$db = db();
$passed = 0; $failed = 0;

function reset_db(PDO $db) {
    $db->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (['notifications', 'appointments', 'slots', 'patients'] as $t) $db->exec("TRUNCATE $t");
    $db->exec('SET FOREIGN_KEY_CHECKS=1');
}
function patient($db, $n) { return patient_id($db, "S$n", "Student $n", sprintf('02400000%02d', $n)); }
function slot($db, $cap = 2) {
    static $t = 0;
    $db->prepare("INSERT INTO slots(slot_date, start_time, capacity) VALUES ('2099-01-01', ?, ?)")
       ->execute([sprintf('%02d:00:00', ++$t % 24), $cap]);
    return (int)$db->lastInsertId();
}
function waiting($db, $n, $slot) { $a = book_slot($db, patient($db, $n), $slot, 'general'); check_in($db, $a); return $a; }
function throws(callable $f): bool { try { $f(); } catch (ClinicError $e) { return true; } return false; }
function test($name, callable $f) {
    global $db, $passed, $failed;
    reset_db($db);
    try { $ok = $f($db); } catch (Throwable $e) { $ok = false; echo "  error: " . $e->getMessage() . "\n"; }
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $ok ? $passed++ : $failed++;
}

test('queue follows check-in order, not booking order', function ($db) {
    $s = slot($db);
    $a = book_slot($db, patient($db, 1), $s, 'general');
    $b = book_slot($db, patient($db, 2), $s, 'general');
    check_in($db, $b); check_in($db, $a);
    return array_column(queue_list($db), 'id') == [$b, $a];
});
test('emergency jumps the queue', function ($db) {
    $s = slot($db, 3);
    $a = waiting($db, 1, $s); $b = waiting($db, 2, $s);
    toggle_priority($db, $b);
    return position($db, $b) === 1 && position($db, $a) === 2;
});
test('full slot is refused', function ($db) {
    $s = slot($db, 1);
    book_slot($db, patient($db, 1), $s, 'general');
    return throws(fn() => book_slot($db, patient($db, 2), $s, 'general'));
});
test('one active appointment per patient', function ($db) {
    $s = slot($db, 3); $p = patient($db, 1);
    book_slot($db, $p, $s, 'general');
    return throws(fn() => book_slot($db, $p, $s, 'pharmacy'));
});
test('three no-shows block booking', function ($db) {
    $s = slot($db, 5); $p = patient($db, 1);
    for ($i = 0; $i < MAX_NO_SHOWS; $i++) no_show($db, book_slot($db, $p, $s, 'general'));
    return throws(fn() => book_slot($db, $p, $s, 'general'));
});
test('call next then finish', function ($db) {
    $a = waiting($db, 1, slot($db));
    $ok = call_next($db) === $a && call_next($db) === null;
    finish_appt($db, $a);
    return $ok && position($db, $a) === null;
});
test('reschedule and cancel', function ($db) {
    $s1 = slot($db); $s2 = slot($db, 1);
    $a = book_slot($db, patient($db, 1), $s1, 'general');
    reschedule($db, $a, $s2);
    cancel_appt($db, $a);
    return throws(fn() => cancel_appt($db, $a));
});
test('phone numbers are normalised for Ghana', function ($db) {
    return normalize_phone('024 123 4567') === '+233241234567' && normalize_phone('233241234567') === '+233241234567';
});

echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
