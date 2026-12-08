<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE . '/staff/index.php');
csrf_check();
$db = db();
$id = (int)($_POST['id'] ?? 0);
try {
    switch ($_POST['action'] ?? '') {
        case 'next':
            $nid = call_next($db);
            if ($nid) notify($db, $nid, 'come_now', 'Clinic: it is your turn. Please come in now.');
            else flash('The queue is empty.');
            break;
        case 'checkin':  check_in($db, $id); break;
        case 'done':     finish_appt($db, $id); break;
        case 'noshow':   no_show($db, $id); break;
        case 'priority': toggle_priority($db, $id); break;
        case 'walkin':
            foreach (['student_id', 'name', 'phone', 'reason'] as $k)
                if (trim($_POST[$k] ?? '') === '') throw new ClinicError('Fill in every field.');
            walk_in($db, patient_id($db, trim($_POST['student_id']), trim($_POST['name']), trim($_POST['phone'])), $_POST['reason']);
            break;
        case 'addslot':
            $db->prepare("INSERT INTO slots(slot_date, start_time, capacity) VALUES (?,?,?)")
               ->execute([$_POST['date'] ?? '', $_POST['start_time'] ?? '', max(1, (int)($_POST['capacity'] ?? 4))]);
            break;
        default: flash('Unknown action.');
    }
    alert_near_front($db);
} catch (ClinicError $e) {
    flash($e->getMessage());
} catch (PDOException $e) {
    flash('Could not save that. Check the details and try again.');
}
redirect(BASE . '/staff/index.php');
