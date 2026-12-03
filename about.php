<?php
require_once __DIR__.'/includes/auth.php';
$title='About us';
include __DIR__.'/includes/header.php';
?><section class="page-banner">
<div class="container">
<p class="eyebrow">GET TO KNOW US</p>
<h1>Care with a human touch.</h1>
<p>A shared commitment to listening, understanding and helping you take your next step.</p>
</div>
</section>
<section class="section">
<div class="container split">
<img class="feature-image" src="<?= url('assets/images/hospital.jpg') ?>" alt="Bright modern healthcare environment">
<div>
<h2>Built around your wellbeing.</h2>
<p><?= e(settings()['introduction']) ?></p>
<p>Our patient portal connects you with your care team. Choose a specialist, request a visit and return to your medical reports whenever you need them.</p>
<a class="btn" href="<?= url('doctors.php') ?>">Meet our specialists</a>
</div>
</div>
</section>
<section class="section soft">
<div class="container">
<h2>What matters to us</h2>
<div class="grid">
<article class="card">
<h3>Listening first</h3>
<p>Every patient has a story. Clear communication helps us understand what matters to you.</p>
</article>
<article class="card">
<h3>Working together</h3>
<p>Coordinated appointments and records help connect patients with their assigned care teams.</p>
</article>
<article class="card">
<h3>Respecting privacy</h3>
<p>Personal appointments and reports are protected by individual accounts and role-based access.</p>
</article>
</div>
</div>
</section><?php include __DIR__.'/includes/footer.php'; ?>
