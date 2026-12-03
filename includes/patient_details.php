<?php
require_once __DIR__.'/auth.php';
require_role($role);
$id=(int)($_GET['id']??0);
$patient=one('SELECT p.*,u.name,u.email FROM patients p JOIN users u ON u.id=p.user_id WHERE p.id=?',[$id]);
$params=[$id];
$scope='a.patient_id=?';
if($role==='doctor') {
    $owner=profile_id('doctor');
    $scope.=' AND a.doctor_id=?';
    $params[]=$owner;
    if(!scalar('SELECT COUNT(*) FROM appointments a WHERE '.$scope,$params))$patient=null;
}
if(!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}
$appointments=rows('SELECT a.*,u.name doctor FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE '.$scope.' ORDER BY appointment_date DESC,appointment_time DESC',$params);
$reports=rows('SELECT r.* FROM medical_reports r JOIN appointments a ON a.id=r.appointment_id WHERE '.$scope.' ORDER BY r.id DESC',$params);
$title='Patient profile';
$panel=true;
include __DIR__.'/header.php';
?><section class="panel-card">
<h2><?= e($patient['name']) ?></h2>
<dl class="detail-list"><?php foreach(['email'=>'Email','phone'=>'Phone','gender'=>'Gender','date_of_birth'=>'Date of birth','address'=>'Address'] as $key=>$label): ?><dt><?= $label ?></dt>
<dd><?= e($patient[$key]) ?></dd><?php endforeach; ?></dl>
</section>
<section class="panel-card">
<h2>Authorized appointment history</h2>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Visit</th>
<th>Doctor</th>
<th>Status</th>
<th>Reason & notes</th>
</tr>
</thead>
<tbody><?php foreach($appointments as $a): ?><tr>
<td>#<?= $a['id'] ?><small><?= e($a['appointment_date'].' '.substr($a['appointment_time'],0,5)) ?></small>
</td>
<td><?= e($a['doctor']) ?></td>
<td><?= badge($a['status']) ?></td>
<td><?= e($a['reason']) ?><small>Diagnosis: <?= e($a['diagnosis']?:'Not recorded') ?></small>
<small>Treatment: <?= e($a['treatment']?:'Not recorded') ?></small>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div>
</section>
<section class="panel-card">
<h2>Medical reports</h2><?php foreach($reports as $r): ?><p>
<a href="<?= url('report.php?id='.$r['id']) ?>"><?= e($r['title']) ?></a> <small><?= e($r['created_at']) ?></small>
</p><?php endforeach;if(!$reports)empty_state('No reports for the visits you are authorized to view.'); ?></section><?php include __DIR__.'/footer.php'; ?>
