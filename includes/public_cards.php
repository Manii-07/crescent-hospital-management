<?php
function department_cards(array $departments): void {
    foreach($departments as $i=>$d):
?>
<article class="card">
<span class="line-icon" aria-hidden="true"><?= ['♡','✧','✚','♧','⊕','◈'][$i%6] ?></span>
<h3><?= e($d['name']) ?></h3>
<p><?= e($d['description']) ?></p>
<a class="card-link" href="<?= url('doctors.php?department='.(int)$d['id']) ?>">Explore specialists</a>
</article>
<?php endforeach; }
function doctor_cards(array $doctors): void { foreach($doctors as $d): ?>
<article class="card doctor-card">
<span class="avatar"><?= e(initials($d['name'])) ?></span>
<p class="eyebrow"><?= e($d['department']) ?></p>
<h3><?= e($d['name']) ?></h3>
<p class="specialty"><?= e($d['specialization']) ?></p>
<p><?= e($d['qualification']) ?></p>
<p><?= e($d['biography']) ?></p>
<div class="fee">
<small>PKR <?= number_format((float)$d['consultation_fee']) ?></small>
<a class="card-link" href="<?= url('patient/book_appointment.php?doctor='.(int)$d['id'].'&department='.(int)$d['department_id']) ?>">Book a visit</a>
</div>
</article>
<?php endforeach; }
