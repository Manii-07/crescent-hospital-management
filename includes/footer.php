<?php
if($panel ?? false):
?></main>
<footer class="panel-footer"> <?= e(settings()['hospital_name']) ?> · Hospital management system</footer>
</div>
<?php else: ?></main>
<footer class="site-footer">
<div class="container footer-grid">
<div>
<a class="brand" href="<?= url() ?>">
<span class="brand-mark">+</span>
<span><?= e(settings()['hospital_name']) ?><small>CARE, CONNECTED.</small>
</span>
</a>
<p>Thoughtful care. Clear answers.<br>A healthier tomorrow, together.</p>
</div>
<div>
<h3>Your care</h3>
<a href="<?= url('doctors.php') ?>">Find a doctor</a>
<a href="<?= url('patient/book_appointment.php') ?>">Book an appointment</a>
<a href="<?= url('login.php') ?>">Patient portal</a>
</div>
<div>
<h3>Explore</h3>
<a href="<?= url('about.php') ?>">About our hospital</a>
<a href="<?= url('departments.php') ?>">Our departments</a>
<a href="<?= url('contact.php') ?>">Get in touch</a>
</div>
<div>
<h3>Visit us</h3>
<p><?= e(settings()['address']) ?></p>
<a href="tel:<?= e(preg_replace('/[^+0-9]/','',settings()['phone'])) ?>"><?= e(settings()['phone']) ?></a>
<a href="mailto:<?= e(settings()['email']) ?>"><?= e(settings()['email']) ?></a><?php foreach(['facebook_url'=>'Facebook','instagram_url'=>'Instagram'] as $key=>$label): if(settings()[$key]): ?><a href="<?= e(settings()[$key]) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?></a><?php endif; endforeach; ?></div>
</div>
<div class="container footer-note">
<span>© <?= date('Y') ?> <?= e(settings()['hospital_name']) ?></span>
<span>University project · Demonstration hospital, not a live healthcare service</span>
</div>
</footer><?php endif; ?></body>
</html>
