<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_role('patient');
$owner=profile_id('patient');
$title='My profile';
$panel=true;
$p=one('SELECT * FROM patients WHERE id=?',[$owner]);
if(post()) {
    verify_csrf();
    try {
        $name=input('name',100);
        $email=email_input();
        $fields=patient_fields();
        $password=password_input(false);
        if($password!=='') {
            $current=input('current_password',72);
            $hash=scalar('SELECT password FROM users WHERE id=?',[$user['id']]);
            if(!password_verify($current,$hash))throw new RuntimeException('Your current password is incorrect.');
            if($password!==input('confirm_password',72))throw new RuntimeException('New passwords do not match.');
        }
        db()->beginTransaction();
        query('UPDATE users SET name=?,email=? WHERE id=?',[$name,$email,$user['id']]);
        query('UPDATE patients SET phone=?,gender=?,date_of_birth=?,address=? WHERE id=?',array_merge($fields,[$owner]));
        if($password!=='')query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$user['id']]);
        db()->commit();
        flash('Profile updated.');
        redirect('patient/profile.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
include __DIR__.'/../includes/header.php';
?><form class="panel-card" method="post"><?php csrf_field(); ?><h2>Personal details</h2>
<div class="form-grid"><?php field('Full name','name','text',$_POST['name']??$user['name']);field('Email','email','email',$_POST['email']??$user['email']);field('Phone','phone','tel',$_POST['phone']??$p['phone']); ?><label>Gender<select name="gender"><?php foreach(['Female','Male','Other'] as $g): ?><option <?= ($_POST['gender']??$p['gender'])===$g?'selected':'' ?>><?= $g ?></option><?php endforeach; ?></select>
</label>
<label>Date of birth<input type="date" name="date_of_birth" value="<?= e($_POST['date_of_birth']??$p['date_of_birth']) ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>" required>
</label><?php field('Address','address','text',$_POST['address']??$p['address']); ?></div>
<h2>Change password</h2>
<p class="hint">Leave these fields blank to keep your current password.</p>
<div class="form-grid">
<label>Current password<input type="password" name="current_password" autocomplete="current-password" maxlength="72">
</label><?php field('New password','password','password','',false);field('Confirm new password','confirm_password','password','',false); ?></div>
<button>Save profile</button>
</form><?php include __DIR__.'/../includes/footer.php'; ?>
