<?php
require_once __DIR__.'/appointments.php';
require_role($role);
$panel=true;
$title=$role==='patient'?'My appointments':'Appointments';
$owner=$role==='admin'?0:profile_id($role);
$route=$role.'/'.($role==='patient'?'my_appointments':'appointments').'.php';
if(post()) {
    verify_csrf();
    try {
        $id=(int)($_POST['id']??0);
        if(($_POST['action']??'')==='notes'&&$role==='doctor') {
            $diagnosis=input('diagnosis',5000);
            $treatment=input('treatment',5000);
            $a=one("SELECT id FROM appointments WHERE id=? AND doctor_id=? AND status IN ('Approved','Completed') AND TIMESTAMP(appointment_date,appointment_time)<=?",[$id,$owner,date('Y-m-d H:i:s')]);
            if(!$a)throw new RuntimeException('Notes can only be added to your approved or completed visits after their scheduled time.');
            query('UPDATE appointments SET diagnosis=?,treatment=? WHERE id=? AND doctor_id=?',[$diagnosis,$treatment,$id,$owner]);
            flash('Clinical notes saved.');
        }
        else {
            change_status($id,input('status',20),$role,$owner);
            flash('Appointment status updated.');
        }
        redirect($route);
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$search=trim((string)($_GET['q']??''));
$status=(string)($_GET['status']??'');
$date=(string)($_GET['date']??'');
$params=[];
$conditions=[];
if($role!=='admin') {
    $conditions[]='a.'.($role==='doctor'?'doctor_id':'patient_id').'=?';
    $params[]=$owner;
}
if($search!=='') {
    $conditions[]='(pu.name LIKE ? OR du.name LIKE ? OR a.id=?)';
    array_push($params,'%'.$search.'%','%'.$search.'%',(int)$search);
}
if(in_array($status,['Pending','Approved','Rejected','Completed','Cancelled'],true)) {
    $conditions[]='a.status=?';
    $params[]=$status;
}
if(valid_date($date)) {
    $conditions[]='a.appointment_date=?';
    $params[]=$date;
}
$appointments=rows('SELECT a.*,pu.name patient,du.name doctor,dp.name department FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN users pu ON pu.id=p.user_id JOIN doctors d ON d.id=a.doctor_id JOIN users du ON du.id=d.user_id JOIN departments dp ON dp.id=d.department_id'.($conditions?' WHERE '.implode(' AND ',$conditions):'').' ORDER BY a.appointment_date DESC,a.appointment_time DESC,a.id DESC',$params);
$detail=null;
if(isset($_GET['view']))foreach($appointments as $a)if($a['id']==(int)$_GET['view'])$detail=$a;
include __DIR__.'/header.php';
?><form class="search-bar" method="get">
<label>Search<input name="q" value="<?= e($search) ?>" placeholder="Patient, doctor or reference">
</label>
<label>Status<select name="status">
<option value="">All statuses</option><?php foreach(['Pending','Approved','Rejected','Completed','Cancelled'] as $s): ?><option <?= $s===$status?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select>
</label>
<label>Date<input type="date" name="date" value="<?= e($date) ?>">
</label>
<button>Filter</button>
<a href="<?= url($route) ?>">Reset</a>
</form>
<?php if($detail): ?><section class="panel-card">
<h2>Appointment #<?= $detail['id'] ?></h2>
<dl class="detail-list">
<dt>Patient</dt>
<dd><?= e($detail['patient']) ?></dd>
<dt>Doctor</dt>
<dd><?= e($detail['doctor']) ?></dd>
<dt>Date & time</dt>
<dd><?= e($detail['appointment_date'].' '.substr($detail['appointment_time'],0,5)) ?> (Pakistan time)</dd>
<dt>Reason</dt>
<dd><?= e($detail['reason']) ?></dd>
<dt>Diagnosis</dt>
<dd><?= e($detail['diagnosis']?:'Not yet recorded') ?></dd>
<dt>Treatment</dt>
<dd><?= e($detail['treatment']?:'Not yet recorded') ?></dd>
</dl><?php if($role==='doctor'&&in_array($detail['status'],['Approved','Completed'],true)): ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="notes">
<input type="hidden" name="id" value="<?= $detail['id'] ?>"><?php textarea('Diagnosis','diagnosis',$detail['diagnosis']??'',5000);textarea('Treatment / follow-up notes','treatment',$detail['treatment']??'',5000); ?><button>Save clinical notes</button>
</form><?php endif; ?></section><?php endif; ?>
<section class="panel-card">
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Reference / patient</th>
<th>Doctor</th>
<th>Date & time</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody><?php foreach($appointments as $a): ?><tr>
<td>#<?= $a['id'] ?> · <?= e($a['patient']) ?></td>
<td><?= e($a['doctor']) ?><small><?= e($a['department']) ?></small>
</td>
<td><?= e($a['appointment_date']) ?><small><?= e(substr($a['appointment_time'],0,5)) ?></small>
</td>
<td><?= badge($a['status']) ?></td>
<td>
<p>
<a href="<?= url($route.'?view='.$a['id']) ?>">View details<?= $role==='doctor'?' / notes':'' ?></a>
</p><?php $options=[];if($role==='admin')$options=$a['status']==='Pending'?['Approved','Rejected','Cancelled']:($a['status']==='Approved'?['Cancelled']:[]);if($role==='doctor'&&$a['status']==='Approved'&&strtotime($a['appointment_date'].' '.$a['appointment_time'])<=time())$options=['Completed'];if($role==='patient'&&in_array($a['status'],['Pending','Approved'])&&strtotime($a['appointment_date'].' '.$a['appointment_time'])>time())$options=['Cancelled'];if($options): ?><form method="post" class="inline-form" data-confirm="Apply this appointment status change?"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
<select name="status" aria-label="New status for appointment <?= $a['id'] ?>"><?php foreach($options as $o): ?><option><?= $o ?></option><?php endforeach; ?></select>
<button>Update</button>
</form><?php endif; ?></td>
</tr><?php endforeach; ?></tbody>
</table>
</div><?php if(!$appointments)empty_state('No appointments match these filters.'); ?></section><?php include __DIR__.'/footer.php'; ?>
