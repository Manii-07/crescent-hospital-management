<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/public_cards.php';
$title='Our doctors';
$department=(int)($_GET['department']??0);
$search=trim((string)($_GET['q']??''));
$sql='SELECT d.*,u.name,dp.name department FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dp ON dp.id=d.department_id WHERE u.active=1';
$params=[];
if($department) {
    $sql.=' AND d.department_id=?';
    $params[]=$department;
}
if($search!=='') {
    $sql.=' AND (u.name LIKE ? OR d.specialization LIKE ?)';
    $params[]='%'.$search.'%';
    $params[]='%'.$search.'%';
}
$doctors=rows($sql.' ORDER BY u.name',$params);
include __DIR__.'/includes/header.php';
?>
<section class="page-banner">
<div class="container">
<p class="eyebrow">YOUR CARE TEAM</p>
<h1>Find the right doctor for you.</h1>
<p>Explore our specialists, their qualifications and consultation fees.</p>
</div>
</section>
<section class="section">
<div class="container">
<form class="search-bar" method="get">
<label>Search doctors<input name="q" value="<?= e($search) ?>" placeholder="Name or specialization">
</label>
<label>Department<select name="department">
<option value="">All departments</option><?php foreach(rows('SELECT * FROM departments ORDER BY name') as $d): ?><option value="<?= $d['id'] ?>" <?= $department==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
</label>
<button>Find doctors</button>
</form>
<div class="grid"><?php doctor_cards($doctors); ?></div><?php if(!$doctors) empty_state('No doctors match your search. Try another department or name.'); ?></div>
</section><?php include __DIR__.'/includes/footer.php'; ?>
