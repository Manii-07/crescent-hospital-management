<?php
require_once __DIR__.'/includes/auth.php';
if(current_user()) redirect(current_user()['role'].'/dashboard.php');
$title='Create patient account';
if(post()) {
    verify_csrf();
    try {
        $name=input('name',100);
        $email=email_input();
        $password=password_input();
        if($password!==input('confirm_password',72))throw new RuntimeException('Passwords do not match.');
        $fields=patient_fields();
        db()->beginTransaction();
        query("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'patient')",[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        $id=db()->lastInsertId();
        query('INSERT INTO patients(user_id,phone,gender,date_of_birth,address) VALUES(?,?,?,?,?)',array_merge([$id],$fields));
        db()->commit();
        flash('Your account is ready. Please sign in.');
        redirect('login.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
include __DIR__.'/includes/header.php';
?><div class="form-card wide">
<p class="eyebrow">TAKE THE FIRST STEP</p>
<h1 style="font-size:2rem">Your care starts here.</h1>
<p class="muted">Create a patient account to book visits and access your reports.</p>
<form method="post"><?php csrf_field(); ?><div class="form-grid"><?php field('Full name','name','text',$_POST['name']??'');field('Email address','email','email',$_POST['email']??'');field('Phone number','phone','tel',$_POST['phone']??''); ?><label>Gender<select name="gender" required>
<option value="">Select gender</option><?php foreach(['Female','Male','Other'] as $v): ?><option <?= ($_POST['gender']??'')===$v?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select>
</label>
<label>Date of birth<input type="date" name="date_of_birth" min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= e($_POST['date_of_birth']??'') ?>" required>
</label><?php field('Address','address','text',$_POST['address']??'');field('Password (10–72 characters)','password','password');field('Confirm password','confirm_password','password'); ?></div>
<button>Create patient account</button>
<p class="hint" style="margin-top:20px">Already registered? <a href="<?= url('login.php') ?>">Sign in</a>
</p>
</form>
</div><?php include __DIR__.'/includes/footer.php'; ?>
