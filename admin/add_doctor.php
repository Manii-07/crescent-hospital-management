<?php
require_once __DIR__.'/../includes/auth.php';
require_role('admin');
$id=(int)($_GET['id']??0);
$doctor=$id?one('SELECT d.*,u.name,u.email FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id=?',[$id]):null;
if($id&&!$doctor) {
    http_response_code(404);
    exit('Doctor not found.');
}
$title=$id?'Edit doctor':'Add doctor';
$panel=true;
if(post()) {
    verify_csrf();
    try {
        $name=input('name',100);
        $email=email_input();
        $password=password_input(!$id);
        $department=(int)($_POST['department_id']??0);
        $specialization=input('specialization',150);
        $qualification=input('qualification',150);
        $bio=input('biography',3000);
        $fee=input('consultation_fee',15);
        if(!is_numeric($fee)||$fee<0||$fee>99999999.99)throw new RuntimeException('Enter a valid non-negative consultation fee.');
        if(!one('SELECT id FROM departments WHERE id=?',[$department]))throw new RuntimeException('Select a valid department.');
        $schedules=[];
        foreach(range(1,7) as $day) {
            if(empty($_POST['enabled'][$day]))continue;
            $start=$_POST['start'][$day]??'';
            $end=$_POST['end'][$day]??'';
            $slot=(int)($_POST['slot'][$day]??30);
            if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$start)||!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$end)||$start>=$end||$slot<10||$slot>120||strtotime($end)-strtotime($start)<$slot*60)throw new RuntimeException('Each enabled day needs a valid start, end and 10–120 minute slot.');
            $schedules[]=[$day,$start,$end,$slot];
        }
        db()->beginTransaction();
        if($id) {
            query('SELECT id FROM doctors WHERE id=? FOR UPDATE',[$id]);
            query('UPDATE users SET name=?,email=? WHERE id=?',[$name,$email,$doctor['user_id']]);
            if($password!=='')query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$doctor['user_id']]);
            query('UPDATE doctors SET department_id=?,specialization=?,qualification=?,biography=?,consultation_fee=? WHERE id=?',[$department,$specialization,$qualification,$bio,$fee,$id]);
            query('DELETE FROM doctor_schedules WHERE doctor_id=?',[$id]);
        }
        else {
            query("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'doctor')",[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $uid=db()->lastInsertId();
            query('INSERT INTO doctors(user_id,department_id,specialization,qualification,biography,consultation_fee) VALUES(?,?,?,?,?,?)',[$uid,$department,$specialization,$qualification,$bio,$fee]);
            $id=(int)db()->lastInsertId();
        }
        foreach($schedules as $s)query('INSERT INTO doctor_schedules(doctor_id,weekday,start_time,end_time,slot_minutes) VALUES(?,?,?,?,?)',array_merge([$id],$s));
        db()->commit();
        flash('Doctor and schedule saved. Share the credentials with the doctor privately.');
        redirect('admin/doctors.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$schedule=[];
if($doctor)foreach(rows('SELECT * FROM doctor_schedules WHERE doctor_id=?',[$doctor['id']]) as $s)$schedule[$s['weekday']]=$s;
include __DIR__.'/../includes/header.php';
?><form class="panel-card" method="post"><?php csrf_field(); ?><h2>Profile & credentials</h2>
<div class="form-grid"><?php field('Full name','name','text',$_POST['name']??$doctor['name']??'');field('Email / login','email','email',$_POST['email']??$doctor['email']??'');field($doctor?'New password (leave blank to keep)':'Initial password','password','password','',!$doctor); ?><label>Department<select name="department_id" required>
<option value="">Select department</option><?php foreach(rows('SELECT * FROM departments ORDER BY name') as $d): ?><option value="<?= $d['id'] ?>" <?= ($_POST['department_id']??$doctor['department_id']??0)==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
</label><?php field('Specialization','specialization','text',$_POST['specialization']??$doctor['specialization']??'');field('Qualification','qualification','text',$_POST['qualification']??$doctor['qualification']??''); ?><label>Consultation fee (PKR)<input type="number" name="consultation_fee" min="0" max="99999999.99" step="0.01" value="<?= e($_POST['consultation_fee']??$doctor['consultation_fee']??0) ?>" required>
</label>
<div class="full"><?php textarea('Short biography','biography',$_POST['biography']??$doctor['biography']??'',3000); ?></div>
</div>
<h2>Weekly availability</h2>
<p class="hint">Enable working days and set slot lengths. Existing bookings remain valid after schedule changes. All times are Pakistan time.</p>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Day</th>
<th>From</th>
<th>Until</th>
<th>Minutes per visit</th>
</tr>
</thead>
<tbody><?php foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $day=>$label):$s=$schedule[$day]??null;$enabled=post()?isset($_POST['enabled'][$day]):($s!==null||(!$doctor&&$day<=5)); ?><tr>
<td>
<label>
<input type="checkbox" name="enabled[<?= $day ?>]" value="1" <?= $enabled?'checked':'' ?>> <?= $label ?></label>
</td>
<td>
<input aria-label="<?= $label ?> start" type="time" name="start[<?= $day ?>]" value="<?= e($_POST['start'][$day]??substr($s['start_time']??'09:00',0,5)) ?>">
</td>
<td>
<input aria-label="<?= $label ?> end" type="time" name="end[<?= $day ?>]" value="<?= e($_POST['end'][$day]??substr($s['end_time']??'17:00',0,5)) ?>">
</td>
<td>
<input aria-label="<?= $label ?> slot minutes" type="number" min="10" max="120" name="slot[<?= $day ?>]" value="<?= e($_POST['slot'][$day]??$s['slot_minutes']??30) ?>">
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div>
<div class="actions">
<button>Save doctor</button>
<a href="<?= url('admin/doctors.php') ?>">Back to doctors</a>
</div>
</form><?php include __DIR__.'/../includes/footer.php'; ?>
