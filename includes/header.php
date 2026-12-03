<?php
require_once __DIR__.'/auth.php';
$hospital=settings();
$user=current_user();
$panel=$panel ?? false;
$title=$title ?? 'Care that feels personal';
$navs=['admin'=>['dashboard'=>'Overview','doctors'=>'Doctors','patients'=>'Patients','departments'=>'Departments','appointments'=>'Appointments','reports'=>'Medical reports','messages'=>'Messages','settings'=>'Hospital settings'], 'doctor'=>['dashboard'=>'Overview','appointments'=>'Appointments','patients'=>'My patients','reports'=>'Medical reports'], 'patient'=>['dashboard'=>'Overview','book_appointment'=>'Book appointment','my_appointments'=>'My appointments','my_reports'=>'Medical reports','profile'=>'My profile']];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Crescent Hospital — explore specialist care and manage your appointments securely.">
<title><?= e($title) ?> | <?= e($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<script src="<?= url('assets/js/script.js') ?>" defer>
</script>
</head>
<body class="<?= $panel ? 'panel-body' : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if ($panel): ?>
<aside class="sidebar">
<a class="brand" href="<?= url() ?>">
<span class="brand-mark">+</span>
<span><?= e($hospital['hospital_name']) ?><small>CARE, CONNECTED.</small>
</span>
</a>
<p class="nav-label"><?= e(ucfirst($user['role'])) ?> workspace</p>
<nav><?php foreach($navs[$user['role']] as $file=>$label): ?><a class="<?= basename($_SERVER['SCRIPT_NAME'],'.php')===$file?'active':'' ?>" href="<?= url($user['role'].'/'.$file.'.php') ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
<div class="sidebar-bottom">
<a href="<?= url() ?>">Visit hospital website</a>
<p class="muted">Your care. In one place.</p>
</div>
</aside>
<div class="workspace">
<header class="panel-top">
<span>Patient care / <?= e($title) ?></span>
<div class="user-menu">
<span class="avatar small"><?= e(initials($user['name'])) ?></span>
<span><?= e($user['name']) ?><small><?= e(ucfirst($user['role'])) ?></small>
</span>
<form action="<?= url('logout.php') ?>" method="post"><?php csrf_field(); ?><button class="text-button">Sign out</button>
</form>
</div>
</header>
<main id="main" class="panel-main">
<div class="page-heading">
<div>
<p class="eyebrow">YOUR HEALTHCARE WORKSPACE</p>
<h1><?= e($title) ?></h1>
</div>
<span class="muted"><?= date('D, d M Y') ?></span>
</div>
<?php else: ?>
<div class="utility">
<div class="container">
<span>Here for you. Every step of the way.</span>
<a href="tel:<?= e(preg_replace('/[^+0-9]/','',$hospital['phone'])) ?>">Call <?= e($hospital['phone']) ?></a>
</div>
</div>
<header class="site-header container">
<a class="brand" href="<?= url() ?>">
<span class="brand-mark">+</span>
<span><?= e($hospital['hospital_name']) ?><small>CARE, CONNECTED.</small>
</span>
</a>
<button class="menu-toggle" aria-expanded="false" aria-controls="main-nav">Menu</button>
<nav id="main-nav"><?php foreach(['about'=>'About us','doctors'=>'Our doctors','departments'=>'Departments','services'=>'Services','contact'=>'Contact'] as $file=>$label): ?><a class="<?= basename($_SERVER['SCRIPT_NAME'],'.php')===$file?'active':'' ?>" href="<?= url($file.'.php') ?>"><?= e($label) ?></a><?php endforeach; ?><a class="nav-login" href="<?= url($user ? $user['role'].'/dashboard.php' : 'login.php') ?>"><?= $user ? 'My dashboard' : 'Patient portal' ?></a>
</nav>
</header>
<main id="main">
<?php endif; ?>
<?php if(isset($_SESSION['flash'])): [$message,$type]=$_SESSION['flash']; unset($_SESSION['flash']); ?><div class="alert <?= e($type) ?>" role="status"><?= e($message) ?></div><?php endif; ?>
<?php if(!empty($error)): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
