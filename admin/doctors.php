<?php
require_once __DIR__.'/../includes/auth.php';
require_role('admin');
$title='Doctors';
$panel=true;
if(post()) {
    verify_csrf();
    try {
        $doctor=one('SELECT * FROM doctors WHERE id=?',[(int)($_POST['id']??0)]);
        if(!$doctor)throw new RuntimeException('Doctor not found.');
        query('UPDATE users SET active=1-active WHERE id=?',[$doctor['user_id']]);
        flash('Doctor account status updated. Existing appointments and records are preserved.');
        redirect('admin/doctors.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$search=trim((string)($_GET['q']??''));
$doctors=rows('SELECT d.*,u.name,u.email,u.active,dp.name department FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dp ON dp.id=d.department_id WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.name',['%'.$search.'%','%'.$search.'%']);
include __DIR__.'/../includes/header.php';
?><div class="section-heading">
<p class="muted">Manage your specialists, credentials and weekly schedules.</p>
<a class="btn" href="<?= url('admin/add_doctor.php') ?>">Add doctor</a>
</div>
<form class="search-bar">
<label>Search doctors<input name="q" value="<?= e($search) ?>" placeholder="Name or email">
</label>
<button>Search</button>
</form>
<section class="panel-card">
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Doctor</th>
<th>Department</th>
<th>Fee</th>
<th>Account</th>
<th>Actions</th>
</tr>
</thead>
<tbody><?php foreach($doctors as $d): ?><tr>
<td><?= e($d['name']) ?><small><?= e($d['email']) ?></small>
</td>
<td><?= e($d['department']) ?><small><?= e($d['specialization']) ?></small>
</td>
<td>PKR <?= number_format((float)$d['consultation_fee']) ?></td>
<td><?= $d['active']?'Active':'Inactive' ?></td>
<td>
<a href="<?= url('admin/add_doctor.php?id='.$d['id']) ?>">Edit & schedule</a>
<form method="post" data-confirm="Change this doctor's account access? Deactivation also hides the doctor from new bookings."><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
<button class="text-button"><?= $d['active']?'Deactivate':'Activate' ?></button>
</form>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div><?php if(!$doctors)empty_state('No doctors found. Add your first specialist.'); ?></section><?php include __DIR__.'/../includes/footer.php'; ?>
