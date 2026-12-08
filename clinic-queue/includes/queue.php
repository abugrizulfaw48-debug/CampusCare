<?php
// All queue rules live here, so they can be tested without the web pages.
const ACTIVE = "('booked','waiting','in_progress')";
const REASONS = ['general', 'pharmacy', 'counselling'];
const MAX_NO_SHOWS = 3;
const AVG_MINUTES = 10;     // average consultation length, used for wait estimates
const NEAR_THRESHOLD = 3;   // send "nearly your turn" SMS at this position

class ClinicError extends Exception {}

function patient_id(PDO $db, $sid, $name, $phone): int {
    $s = $db->prepare("SELECT id FROM patients WHERE student_id=?");
    $s->execute([$sid]);
    $id = $s->fetchColumn();
    if ($id) {
        $db->prepare("UPDATE patients SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $id]);
        return (int)$id;
    }
    $db->prepare("INSERT INTO patients(student_id, name, phone) VALUES (?,?,?)")->execute([$sid, $name, $phone]);
    return (int)$db->lastInsertId();
}

function check_patient(PDO $db, $pid, $reason) {
    if (!in_array($reason, REASONS, true)) throw new ClinicError('Choose a reason for your visit.');
    $s = $db->prepare("SELECT no_show_count FROM patients WHERE id=?");
    $s->execute([$pid]);
    if ($s->fetchColumn() >= MAX_NO_SHOWS)
        throw new ClinicError('Too many missed appointments. Please see the clinic desk to book.');
    $s = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=? AND status IN " . ACTIVE);
    $s->execute([$pid]);
    if ($s->fetchColumn() > 0) throw new ClinicError('You already have an active appointment.');
}

function slot_free(PDO $db, $slotId, $lock = false): int {
    $s = $db->prepare("SELECT capacity FROM slots WHERE id=?" . ($lock ? " FOR UPDATE" : ""));
    $s->execute([$slotId]);
    $cap = $s->fetchColumn();
    if ($cap === false) throw new ClinicError('That time slot does not exist.');
    $u = $db->prepare("SELECT COUNT(*) FROM appointments WHERE slot_id=? AND status IN " . ACTIVE);
    $u->execute([$slotId]);
    return (int)$cap - (int)$u->fetchColumn();
}

function new_ref(): string { return bin2hex(random_bytes(5)); }

function book_slot(PDO $db, $pid, $slotId, $reason): int {
    // Locking the slot row means two students cannot take the last place at once.
    $db->beginTransaction();
    try {
        check_patient($db, $pid, $reason);
        if (slot_free($db, $slotId, true) <= 0) throw new ClinicError('That slot is full. Pick another time.');
        $db->prepare("INSERT INTO appointments(ref, patient_id, slot_id, reason, created_at) VALUES (?,?,?,?,NOW())")
           ->execute([new_ref(), $pid, $slotId, $reason]);
        $id = (int)$db->lastInsertId();
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function walk_in(PDO $db, $pid, $reason): int {
    check_patient($db, $pid, $reason);
    $db->prepare("INSERT INTO appointments(ref, patient_id, reason, status, checked_in_at, created_at) VALUES (?,?,?,'waiting',NOW(6),NOW())")
       ->execute([new_ref(), $pid, $reason]);
    return (int)$db->lastInsertId();
}

function move(PDO $db, $id, array $allowed, $new): array {
    $s = $db->prepare("SELECT status, patient_id FROM appointments WHERE id=?");
    $s->execute([$id]);
    $row = $s->fetch();
    if (!$row) throw new ClinicError('Appointment not found.');
    if (!in_array($row['status'], $allowed, true)) throw new ClinicError("That appointment can't be changed right now.");
    $db->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$new, $id]);
    return $row;
}

function check_in(PDO $db, $id) {
    move($db, $id, ['booked'], 'waiting');
    $db->prepare("UPDATE appointments SET checked_in_at=NOW(6) WHERE id=?")->execute([$id]);
}
function finish_appt(PDO $db, $id) { move($db, $id, ['in_progress'], 'done'); }
function cancel_appt(PDO $db, $id) { move($db, $id, ['booked', 'waiting'], 'cancelled'); }
function no_show(PDO $db, $id) {
    $row = move($db, $id, ['booked', 'waiting', 'in_progress'], 'no_show');
    $db->prepare("UPDATE patients SET no_show_count = no_show_count + 1 WHERE id=?")->execute([$row['patient_id']]);
}
function toggle_priority(PDO $db, $id) {
    $db->prepare("UPDATE appointments SET is_priority = 1 - is_priority WHERE id=? AND status='waiting'")->execute([$id]);
}

function reschedule(PDO $db, $id, $slotId) {
    $s = $db->prepare("SELECT status FROM appointments WHERE id=?");
    $s->execute([$id]);
    if ($s->fetchColumn() !== 'booked') throw new ClinicError('Only booked appointments can be rescheduled.');
    if (slot_free($db, $slotId) <= 0) throw new ClinicError('That slot is full. Pick another time.');
    $db->prepare("UPDATE appointments SET slot_id=? WHERE id=?")->execute([$slotId, $id]);
}

// Emergencies first, then by check-in time (not booking time).
function queue_list(PDO $db): array {
    return $db->query(
        "SELECT a.id, a.ref, a.reason, a.is_priority, p.name, p.student_id
         FROM appointments a JOIN patients p ON p.id = a.patient_id
         WHERE a.status='waiting' ORDER BY a.is_priority DESC, a.checked_in_at, a.id"
    )->fetchAll();
}

function position(PDO $db, $id) {
    foreach (queue_list($db) as $i => $row) if ((int)$row['id'] === (int)$id) return $i + 1;
    return null;
}

function call_next(PDO $db) {
    $q = queue_list($db);
    if (!$q) return null;
    move($db, $q[0]['id'], ['waiting'], 'in_progress');
    return (int)$q[0]['id'];
}

function list_appts(PDO $db, $status, $day = null): array {
    $sql = "SELECT a.id, a.ref, a.reason, p.name, p.student_id, s.start_time
            FROM appointments a JOIN patients p ON p.id = a.patient_id
            LEFT JOIN slots s ON s.id = a.slot_id WHERE a.status=?";
    $args = [$status];
    if ($day) { $sql .= " AND s.slot_date=?"; $args[] = $day; }
    $s = $db->prepare($sql . " ORDER BY s.start_time, a.id");
    $s->execute($args);
    return $s->fetchAll();
}

function get_by_ref(PDO $db, $ref) {
    $s = $db->prepare("SELECT a.*, p.name, s.slot_date, s.start_time FROM appointments a
        JOIN patients p ON p.id = a.patient_id LEFT JOIN slots s ON s.id = a.slot_id WHERE a.ref=?");
    $s->execute([$ref]);
    return $s->fetch();
}

function open_slots(PDO $db, $today): array {
    $s = $db->prepare("SELECT s.*, s.capacity - (SELECT COUNT(*) FROM appointments a
        WHERE a.slot_id = s.id AND a.status IN " . ACTIVE . ") AS free
        FROM slots s WHERE s.slot_date >= ? HAVING free > 0 ORDER BY s.slot_date, s.start_time");
    $s->execute([$today]);
    return $s->fetchAll();
}

// Texts never include the reason for the visit.
function notify(PDO $db, $apptId, $kind, $message) {
    $s = $db->prepare("SELECT p.phone FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id=?");
    $s->execute([$apptId]);
    $phone = $s->fetchColumn();
    if (!$phone) return;
    $status = send_sms($phone, $message);
    $db->prepare("INSERT INTO notifications(appointment_id, type, sent_at, delivery_status) VALUES (?,?,NOW(),?)")
       ->execute([$apptId, $kind, $status]);
}

function alert_near_front(PDO $db) {
    foreach (queue_list($db) as $i => $a) {
        $pos = $i + 1;
        if ($pos > NEAR_THRESHOLD) break;
        $s = $db->prepare("SELECT 1 FROM notifications WHERE appointment_id=? AND type='near'");
        $s->execute([$a['id']]);
        if (!$s->fetchColumn()) notify($db, $a['id'], 'near', "Clinic: you are number $pos in line. Please be nearby.");
    }
}
