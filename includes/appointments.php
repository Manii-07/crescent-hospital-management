<?php
require_once __DIR__ . '/auth.php';
function available_slots(int $doctorId,string $date): array {
    if (!valid_date($date) || $date < date('Y-m-d') || $date > date('Y-m-d',strtotime('+180 days'))) return [];
    $schedule=one('SELECT s.* FROM doctor_schedules s JOIN doctors d ON d.id=s.doctor_id JOIN users u ON u.id=d.user_id WHERE s.doctor_id=? AND s.weekday=? AND u.active=1',[$doctorId,date('N',strtotime($date))]);
    if (!$schedule) return [];
    $booked=array_column(rows("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND occupied=1",[$doctorId,$date]),'appointment_time');
    $slots=[];
    $end=strtotime($date.' '.$schedule['end_time']);
    $step=(int)$schedule['slot_minutes']*60;
    for ($t=strtotime($date.' '.$schedule['start_time']); $t+$step <= $end; $t+=$step) {
        if ($t > time() && !in_array(date('H:i:s',$t),$booked,true)) $slots[]=date('H:i',$t);
    }
    return $slots;
}
function book_appointment(int $patientId,int $doctorId,int $departmentId,string $date,string $time,string $reason): void {
    // Lock the doctor so simultaneous bookings validate against a consistent schedule.
    db()->beginTransaction();
    $doctor=one('SELECT d.id FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id=? AND d.department_id=? AND u.active=1 FOR UPDATE',[$doctorId,$departmentId]);
    if (!$doctor || !in_array($time,available_slots($doctorId,$date),true)) throw new RuntimeException('That doctor or time is unavailable. Please choose an available slot.');
    query('INSERT INTO appointments(patient_id,doctor_id,appointment_date,appointment_time,reason) VALUES(?,?,?,?,?)',[$patientId,$doctorId,$date,$time,$reason]);
    db()->commit();
}
function change_status(int $id,string $new,string $role,int $owner=0): void {
    db()->beginTransaction();
    $a=one('SELECT * FROM appointments WHERE id=? FOR UPDATE',[$id]);
    if (!$a || ($role==='patient' && (int)$a['patient_id']!==$owner) || ($role==='doctor' && (int)$a['doctor_id']!==$owner)) throw new RuntimeException('Appointment not found.');
    $allowed=$role==='admin' ? ['Pending'=>['Approved','Rejected','Cancelled'],'Approved'=>['Cancelled']] : ($role==='doctor' ? ['Approved'=>['Completed']] : ['Pending'=>['Cancelled'],'Approved'=>['Cancelled']]);
    if (!in_array($new,$allowed[$a['status']] ?? [],true)) throw new RuntimeException('This status change is not permitted.');
    if ($role==='patient' && strtotime($a['appointment_date'].' '.$a['appointment_time'])<=time()) throw new RuntimeException('Past appointments cannot be cancelled.');
    if ($new==='Completed' && strtotime($a['appointment_date'].' '.$a['appointment_time'])>time()) throw new RuntimeException('An appointment cannot be completed before its scheduled time.');
    query('UPDATE appointments SET status=? WHERE id=?',[$new,$id]);
    db()->commit();
}
