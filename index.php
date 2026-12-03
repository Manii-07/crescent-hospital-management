<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/public_cards.php';
$title='Care that feels personal';
include __DIR__.'/includes/header.php';
?>
<section class="hero">
<div class="container hero-grid">
<div class="hero-copy">
<p class="eyebrow">EXPERTISE YOU CAN TRUST. CARE YOU CAN FEEL.</p>
<h1>Better health.<br>Brighter days.<br>
<em>By your side.</em>
</h1>
<p>From your first question to your next step, find the right care for you and the people you love.</p>
<div class="actions">
<a class="btn" href="<?= url('patient/book_appointment.php') ?>">Book an appointment</a>
<a class="btn secondary" href="<?= url('doctors.php') ?>">Find a doctor</a>
</div>
<p class="hero-note">Specialist care, connected through your patient portal.</p>
</div>
<div class="hero-photo">
<img src="<?= url('assets/images/care.jpg') ?>" alt="Doctor providing attentive care in a bright clinical setting">
<div class="photo-caption">
<strong>People first. Always.</strong>
<small>Care built around you.</small>
</div>
</div>
</div>
</section>
<div class="container">
<div class="quick-links">
<a href="<?= url('doctors.php') ?>">
<span class="line-icon" aria-hidden="true">✚</span>
<span>
<strong>Find your specialist</strong>
<small>Care for your unique needs</small>
</span>
</a>
<a href="<?= url('patient/book_appointment.php') ?>">
<span class="line-icon" aria-hidden="true">▦</span>
<span>
<strong>Make an appointment</strong>
<small>A simple step toward better health</small>
</span>
</a>
<a href="<?= url('contact.php') ?>">
<span class="line-icon" aria-hidden="true">⌖</span>
<span>
<strong>Plan your visit</strong>
<small>We’ll help you find your way</small>
</span>
</a>
</div>
</div>
<section class="section">
<div class="container">
<div class="section-heading">
<div>
<p class="eyebrow">SPECIALIZED CARE, CLOSE TO HOME</p>
<h2>A healthier you starts here.</h2>
<p>Explore care across our medical departments.</p>
</div>
<a class="card-link" href="<?= url('departments.php') ?>">View all departments</a>
</div>
<div class="grid"><?php department_cards(rows('SELECT * FROM departments ORDER BY id LIMIT 6')); ?></div>
</div>
</section>
<section class="section soft">
<div class="container split">
<img class="feature-image" src="<?= url('assets/images/hospital.jpg') ?>" alt="A welcoming modern hospital interior" loading="lazy">
<div>
<p class="eyebrow">A PERSONAL APPROACH TO HEALTH</p>
<h2>More than a visit.<br>A partner in your care.</h2>
<p><?= e(settings()['introduction']) ?></p>
<ul class="check-list">
<li>Specialists across connected departments</li>
<li>Appointments that fit your schedule</li>
<li>Your medical reports, securely in one place</li>
</ul>
<a class="btn" href="<?= url('about.php') ?>">Get to know us</a>
</div>
</div>
</section>
<section class="section">
<div class="container">
<div class="section-heading">
<div>
<p class="eyebrow">MEET YOUR CARE TEAM</p>
<h2>Good care starts with people.</h2>
</div>
<a class="card-link" href="<?= url('doctors.php') ?>">Meet all doctors</a>
</div>
<div class="grid"><?php $doctors=rows('SELECT d.*,u.name,dp.name department FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dp ON dp.id=d.department_id WHERE u.active=1 ORDER BY d.id LIMIT 3'); doctor_cards($doctors); ?></div><?php if(!$doctors) empty_state('Our care team will appear here once doctors are added.'); ?></div>
</section>
<section class="section soft">
<div class="container">
<div class="section-heading">
<div>
<p class="eyebrow">CARE MADE SIMPLER</p>
<h2>Support at every step.</h2>
</div>
<a class="card-link" href="<?= url('services.php') ?>">Explore our services</a>
</div>
<div class="grid">
<article class="card">
<h3>Specialist consultations</h3>
<p>Browse departments and choose a doctor for an in-person consultation.</p>
</article>
<article class="card">
<h3>Appointment coordination</h3>
<p>Request an available time and follow your booking status online.</p>
</article>
<article class="card">
<h3>Connected records</h3>
<p>Keep your visit history and doctor-uploaded reports together in your secure portal.</p>
</article>
</div>
</div>
</section>
<section class="section">
<div class="container">
<div class="cta">
<div>
<h2>Let’s take the next step together.</h2>
<p>Your care team is just an appointment away.</p>
</div>
<a class="btn" href="<?= url('patient/book_appointment.php') ?>">Book your visit</a>
</div>
</div>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>
