<?php
require_once __DIR__.'/auth.php';
$user=require_role($role);
$title='Overview';
$panel=true;
$where='';
$params=[];
if($role==='doctor') {
    $owner=profile_id('doctor');
    $where=' WHERE doctor_id=?';
    $params=[$owner];
}
if($role==='patient') {
    $owner=profile_id('patient');
    $where=' WHERE patient_id=?';
    $params=[$owner];
}
$stats=[];
if($role==='admin') {
    $stats['Doctors']=scalar('SELECT COUNT(*) FROM doctors');
    $stats['Patients']=scalar('SELECT COUNT(*) FROM patients');
    $stats['Departments']=scalar('SELECT COUNT(*) FROM departments');
}
if($role==='doctor')$stats["Today's appointments"]=scalar('SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND appointment_date=?',[$owner,date('Y-m-d')]);
$stats['Total appointments']=scalar('SELECT COUNT(*) FROM appointments'.$where,$params);
foreach(['Pending','Completed'] as $status)$stats[$status.' appointments']=scalar('SELECT COUNT(*) FROM appointments'.$where.($where?' AND':' WHERE').' status=?',array_merge($params,[$status]));
if($role==='patient')$stats['Medical reports']=scalar('SELECT COUNT(*) FROM medical_reports r JOIN appointments a ON a.id=r.appointment_id WHERE a.patient_id=?',[$owner]);
$recent=rows('SELECT a.*,pu.name patient,du.name doctor FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN users pu ON pu.id=p.user_id JOIN doctors d ON d.id=a.doctor_id JOIN users du ON du.id=d.user_id'.($where ? str_replace(['doctor_id','patient_id'],['a.doctor_id','a.patient_id'],$where) : '').' ORDER BY a.created_at DESC,a.id DESC LIMIT 8',$params);
include __DIR__.'/header.php';
?><div class="cta">
<div>
<h2 style="font-size:1.7rem">Welcome, <?= e($user['name']) ?>.</h2>
<p><?= $role==='patient'?'Your appointments, reports and care team — all together.':'Here is what is happening across your care workspace.' ?></p>
</div>
<a class="btn" href="<?= url($role==='patient'?'patient/book_appointment.php':$role.'/appointments.php') ?>"><?= $role==='patient'?'Book an appointment':'View appointments' ?></a>
</div>
<div class="stats"><?php foreach($stats as $label=>$value): ?><div class="stat">
<span><?= e($label) ?></span>
<strong><?= (int)$value ?></strong>
</div><?php endforeach; ?></div>
<section class="panel-card">
<h2>Recent appointments</h2><?php if(!$recent): empty_state('No appointments yet. Your recent visits will appear here.'); else: ?><div class="table-wrap">
<table>
<thead>
<tr>
<th>Reference</th>
<th>Patient</th>
<th>Doctor</th>
<th>Date & time</th>
<th>Status</th>
</tr>
</thead>
<tbody><?php foreach($recent as $a): ?><tr>
<td>#<?= $a['id'] ?></td>
<td><?= e($a['patient']) ?></td>
<td><?= e($a['doctor']) ?></td>
<td><?= e($a['appointment_date']) ?><small><?= e(substr($a['appointment_time'],0,5)) ?></small>
</td>
<td><?= badge($a['status']) ?></td>
</tr><?php endforeach; ?></tbody>
</table>
</div><?php endif; ?></section><?php include __DIR__.'/footer.php'; ?>
