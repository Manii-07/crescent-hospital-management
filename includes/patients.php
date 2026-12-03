<?php
require_once __DIR__.'/auth.php';
require_role($role);
$panel=true;
$title=$role==='admin'?'Patients':'My patients';
$search=trim((string)($_GET['q']??''));
$params=['%'.$search.'%','%'.$search.'%'];
$sql='SELECT p.*,u.name,u.email FROM patients p JOIN users u ON u.id=p.user_id WHERE (u.name LIKE ? OR u.email LIKE ?)';
if($role==='doctor') {
    $sql.=' AND EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id=p.id AND a.doctor_id=?)';
    $params[]=profile_id('doctor');
}
$patients=rows($sql.' ORDER BY u.name',$params);
include __DIR__.'/header.php';
?><form class="search-bar">
<label>Search patients<input name="q" placeholder="Name or email" value="<?= e($search) ?>">
</label>
<button>Search</button>
</form>
<section class="panel-card">
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Patient</th>
<th>Phone</th>
<th>Date of birth</th>
<th>Profile</th>
</tr>
</thead>
<tbody><?php foreach($patients as $p): ?><tr>
<td><?= e($p['name']) ?><small><?= e($p['email']) ?></small>
</td>
<td><?= e($p['phone']) ?></td>
<td><?= e($p['date_of_birth']) ?></td>
<td>
<a href="<?= url($role.'/patient_details.php?id='.$p['id']) ?>">View patient</a>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div><?php if(!$patients)empty_state('No matching patients.'); ?></section><?php include __DIR__.'/footer.php'; ?>
