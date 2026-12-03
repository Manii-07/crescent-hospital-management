<?php
require_once __DIR__.'/includes/auth.php';
$title='Contact us';
if(post()) {
    verify_csrf();
    try {
        $name=input('name',100);
        $email=email_input();
        $message=input('message',4000);
        query('INSERT INTO contact_messages(name,email,message) VALUES(?,?,?)',[$name,$email,$message]);
        flash('Your message has been sent to the hospital team.');
        redirect('contact.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
include __DIR__.'/includes/header.php';
?><section class="page-banner">
<div class="container">
<p class="eyebrow">WE’RE HERE TO HELP</p>
<h1>Let’s talk about your care.</h1>
<p>For general questions, send us a message. Please avoid including private medical information.</p>
</div>
</section>
<section class="section">
<div class="container split">
<div>
<h2>Plan your visit</h2>
<p><?= e(settings()['address']) ?></p>
<h3>Call our team</h3>
<p>
<a href="tel:<?= e(preg_replace('/[^+0-9]/','',settings()['phone'])) ?>"><?= e(settings()['phone']) ?></a>
</p>
<h3>Email</h3>
<p>
<a href="mailto:<?= e(settings()['email']) ?>"><?= e(settings()['email']) ?></a>
</p>
<p class="hint">This is a university demonstration project. This inbox is not monitored for real care or emergencies.</p>
</div>
<form class="card" method="post"><?php csrf_field(); ?><h2>Send a message</h2><?php field('Your name','name','text',$_POST['name']??'');field('Email address','email','email',$_POST['email']??'');textarea('How can we help?','message',$_POST['message']??'',4000); ?><button>Send message</button>
</form>
</div>
</section><?php include __DIR__.'/includes/footer.php'; ?>
