<?php
require_once __DIR__.'/../includes/auth.php';
require_role('admin');
$title='Departments';
$panel=true;
if(post()) {
    verify_csrf();
    try {
        $id=(int)($_POST['id']??0);
        if(($_POST['action']??'')==='delete') {
            query('DELETE FROM departments WHERE id=?',[$id]);
            flash('Department deleted.');
        }
        else {
            $name=input('name',100);
            $description=input('description',3000);
            if($id)query('UPDATE departments SET name=?,description=? WHERE id=?',[$name,$description,$id]);
            else query('INSERT INTO departments(name,description) VALUES(?,?)',[$name,$description]);
            flash('Department saved.');
        }
        redirect('admin/departments.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$edit=isset($_GET['edit'])?one('SELECT * FROM departments WHERE id=?',[(int)$_GET['edit']]):null;
include __DIR__.'/../includes/header.php';
?>
<div class="grid two">
<section class="panel-card">
<h2><?= $edit?'Edit department':'Add department' ?></h2>
<form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><?php field('Department name','name','text',$_POST['name']??$edit['name']??'');textarea('Description','description',$_POST['description']??$edit['description']??'',3000); ?><button>Save department</button><?php if($edit): ?> <a href="<?= url('admin/departments.php') ?>">Cancel edit</a><?php endif; ?></form>
</section>
<section class="panel-card">
<h2>All departments</h2>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Name</th>
<th>Doctors</th>
<th>Actions</th>
</tr>
</thead>
<tbody><?php foreach(rows('SELECT dp.*,COUNT(d.id) doctors FROM departments dp LEFT JOIN doctors d ON d.department_id=dp.id GROUP BY dp.id ORDER BY dp.name') as $d): ?><tr>
<td><?= e($d['name']) ?></td>
<td><?= $d['doctors'] ?></td>
<td>
<a href="<?= url('admin/departments.php?edit='.$d['id']) ?>">Edit</a>
<form method="post" data-confirm="Delete this department? Departments with doctors cannot be deleted."><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
<input type="hidden" name="action" value="delete">
<button class="text-button">Delete</button>
</form>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div>
</section>
</div><?php include __DIR__.'/../includes/footer.php'; ?>
