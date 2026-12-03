<?php
require_once __DIR__.'/includes/auth.php';
$title='Our services';
include __DIR__.'/includes/header.php';
?><section class="page-banner">
<div class="container">
<p class="eyebrow">HERE FOR YOUR NEXT STEP</p>
<h1>Care, made accessible.</h1>
<p>From finding a specialist to following up after a visit.</p>
</div>
</section>
<section class="section">
<div class="container grid"><?php foreach([['Specialist consultations','Find a doctor by department, explore their expertise and see consultation fees before booking.','doctors.php','Find a specialist'],['Online appointments','Choose a date and an available time. Your request will be reviewed by our administration team.','patient/book_appointment.php','Book an appointment'],['Medical reports','Access PDF reports uploaded by your doctor through your personal patient portal.','patient/my_reports.php','Open my reports'],['Visit history','Keep track of pending, approved and completed appointments in one place.','patient/my_appointments.php','View my appointments'],['Patient support','Send a question to our hospital team or find our contact details before your visit.','contact.php','Contact our team'],['Personal health profile','Keep your contact information up to date so your care team has the details they need.','patient/profile.php','Manage my profile']] as [$name,$description,$link,$label]): ?><article class="card">
<h3><?= e($name) ?></h3>
<p><?= e($description) ?></p>
<a class="card-link" href="<?= url($link) ?>"><?= e($label) ?></a>
</article><?php endforeach; ?></div>
</section><?php include __DIR__.'/includes/footer.php'; ?>
