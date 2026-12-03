<?php
require_once __DIR__.'/../includes/appointments.php';
$owner=profile_id('patient');
$panel=true;
$title='Book an appointment';
$department=(int)($_GET['department']??$_POST['department']??0);
$doctorId=(int)($_GET['doctor']??$_POST['doctor']??0);
$date=(string)($_GET['date']??$_POST['date']??date('Y-m-d'));
if(!valid_date($date))$date=date('Y-m-d');
if(post()) {
    verify_csrf();
    try {
        book_appointment($owner,$doctorId,$department,$date,input('time',5),input('reason',1000));
        flash('Your appointment request has been sent. It is pending administrator approval.');
        redirect('patient/my_appointments.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$departments=rows('SELECT * FROM departments ORDER BY name');
$doctors=rows('SELECT d.id,d.consultation_fee,u.name FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.department_id=? AND u.active=1 ORDER BY u.name',[$department]);
if(!in_array($doctorId,array_map('intval',array_column($doctors,'id')),true))$doctorId=0;
$slots=$doctorId?available_slots($doctorId,$date):[];
include __DIR__.'/../includes/header.php';
?><section class="panel-card">
<h2>Find a time that works for you</h2>
<p class="muted">Choose a department, specialist and date to see real availability. All times are Pakistan time. You can book up to 180 days ahead.</p>
<form method="get">
<div class="form-grid">
<label>Department<select name="department" required data-refresh-booking>
<option value="">Select a department</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>" <?= $department==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
</label>
<label>Doctor<select name="doctor" required data-refresh-booking>
<option value="">Select a doctor</option><?php foreach($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= $doctorId==$d['id']?'selected':'' ?>><?= e($d['name']) ?> · PKR <?= number_format((float)$d['consultation_fee']) ?></option><?php endforeach; ?></select>
</label>
<label>Appointment date<input type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d',strtotime('+180 days')) ?>" required data-refresh-booking>
</label>
</div>
<button>Check availability</button>
</form>
</section>
<?php if($doctorId): ?><section class="panel-card">
<h2>Available times · <?= e($date) ?></h2><?php if(!$slots):empty_state('No times available on this day. Try another date or doctor.');else: ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="department" value="<?= $department ?>">
<input type="hidden" name="doctor" value="<?= $doctorId ?>">
<input type="hidden" name="date" value="<?= e($date) ?>">
<label>Choose a time<select name="time" required>
<option value="">Select an available slot</option><?php foreach($slots as $slot): ?><option><?= $slot ?></option><?php endforeach; ?></select>
</label><?php textarea('Reason for your visit','reason',$_POST['reason']??'',1000); ?><p class="hint">Your booking will be Pending until reviewed by the hospital team.</p>
<button>Request appointment</button>
</form><?php endif; ?></section><?php endif;include __DIR__.'/../includes/footer.php'; ?>
