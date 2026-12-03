<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/public_cards.php';
$title='Our departments';
include __DIR__.'/includes/header.php';
?><section class="page-banner">
<div class="container">
<p class="eyebrow">CONNECTED SPECIALIST CARE</p>
<h1>Our departments</h1>
<p>Find the expertise you need, with your wellbeing at the center.</p>
</div>
</section>
<section class="section">
<div class="container grid"><?php department_cards(rows('SELECT * FROM departments ORDER BY id')); ?></div>
</section><?php include __DIR__.'/includes/footer.php'; ?>
