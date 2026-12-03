<?php
require_once __DIR__.'/includes/auth.php';
if(current_user()) redirect(current_user()['role'].'/dashboard.php');
$title='Sign in';
if(post()) {
    verify_csrf();
    try {
        if(($_SESSION['login_attempts']??0)>=8 && time()-($_SESSION['last_attempt']??0)<60) throw new RuntimeException('Please wait one minute before trying again.');
        $email=email_input();
        $password=input('password',72);
        $user=one('SELECT * FROM users WHERE email=? AND active=1',[$email]);
        if(!$user || !password_verify($password,$user['password'])) {
            $_SESSION['login_attempts']=($_SESSION['login_attempts']??0)+1;
            $_SESSION['last_attempt']=time();
            throw new RuntimeException('The email or password is incorrect.');
        }
        session_regenerate_id(true);
        $_SESSION['user_id']=$user['id'];
        $_SESSION['login_attempts']=0;
        unset($_SESSION['csrf']);
        redirect($user['role'].'/dashboard.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
include __DIR__.'/includes/header.php';
?><div class="form-card">
<p class="eyebrow">YOUR SECURE CARE PORTAL</p>
<h1 style="font-size:2rem">Welcome back.</h1>
<p class="muted">Sign in to manage your appointments and care.</p>
<form method="post"><?php csrf_field();field('Email address','email','email',$_POST['email']??''); ?><label>Password<input type="password" name="password" required maxlength="72" autocomplete="current-password">
</label>
<button>Sign in</button>
</form>
<p class="hint" style="margin-top:24px">New patient? <a href="<?= url('register.php') ?>">Create an account</a>
</p>
<p class="hint">Doctors and administrators sign in here using their assigned credentials.</p>
</div><?php include __DIR__.'/includes/footer.php'; ?>
