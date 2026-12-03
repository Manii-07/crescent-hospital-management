<?php
require_once __DIR__.'/auth.php';
require_role($role);
$panel=true;
$title='Medical reports';
$owner=$role==='admin'?0:profile_id($role);
$route=$role.'/'.($role==='patient'?'my_reports':'reports').'.php';
if(post()) {
    verify_csrf();
    $destination=null;
    try {
        if($role!=='doctor')throw new RuntimeException('Only doctors can upload reports.');
        $appointment=(int)($_POST['appointment_id']??0);
        $titleInput=input('title',150);
        $a=one("SELECT id FROM appointments WHERE id=? AND doctor_id=? AND status IN ('Approved','Completed')",[$appointment,$owner]);
        if(!$a)throw new RuntimeException('Choose one of your approved or completed appointments.');
        $file=$_FILES['report']??null;
        if(!$file||$file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Select a PDF up to 5 MB. The upload did not complete.');
        if($file['size']<5||$file['size']>5*1024*1024)throw new RuntimeException('PDF files must be between 5 bytes and 5 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $signature=file_get_contents($file['tmp_name'],false,null,0,5);
        if(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='pdf'||$mime!=='application/pdf'||$signature!=='%PDF-')throw new RuntimeException('Only valid PDF documents are accepted.');
        $filename=bin2hex(random_bytes(24)).'.pdf';
        $destination=__DIR__.'/../uploads/reports/'.$filename;
        if(!move_uploaded_file($file['tmp_name'],$destination))throw new RuntimeException('Could not save the uploaded file. Check upload folder permissions.');
        query('INSERT INTO medical_reports(appointment_id,title,filename,original_name,file_size) VALUES(?,?,?,?,?)',[$appointment,$titleInput,$filename,mb_substr(basename($file['name']),0,255),$file['size']]);
        $destination=null;
        flash('Medical report uploaded. The patient can now view and download it.');
        redirect($route);
    }
    catch(Throwable $ex) {
        if($destination&&is_file($destination))unlink($destination);
        $error=handle_error($ex);
    }
}
$params=[];
$where='';
if($role!=='admin') {
    $where=' WHERE a.'.($role==='doctor'?'doctor_id':'patient_id').'=?';
    $params[]=$owner;
}
$search=trim((string)($_GET['q']??''));
if($search!=='') {
    $where.=($where?' AND':' WHERE').' (r.title LIKE ? OR pu.name LIKE ?)';
    array_push($params,'%'.$search.'%','%'.$search.'%');
}
$reports=rows('SELECT r.*,a.patient_id,a.doctor_id,pu.name patient,du.name doctor FROM medical_reports r JOIN appointments a ON a.id=r.appointment_id JOIN patients p ON p.id=a.patient_id JOIN users pu ON pu.id=p.user_id JOIN doctors d ON d.id=a.doctor_id JOIN users du ON du.id=d.user_id'.$where.' ORDER BY r.id DESC',$params);
include __DIR__.'/header.php';
?><?php if($role==='doctor'):$visits=rows("SELECT a.id,a.appointment_date,u.name FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN users u ON u.id=p.user_id WHERE a.doctor_id=? AND a.status IN ('Approved','Completed') ORDER BY a.appointment_date DESC",[$owner]); ?><section class="panel-card">
<h2>Upload a patient report</h2>
<p class="hint">PDF only, up to 5 MB. The selected appointment determines the patient and doctor association.</p>
<form method="post" enctype="multipart/form-data"><?php csrf_field(); ?><div class="form-grid">
<label>Appointment<select name="appointment_id" required>
<option value="">Select a visit</option><?php foreach($visits as $v): ?><option value="<?= $v['id'] ?>">#<?= $v['id'] ?> · <?= e($v['name'].' · '.$v['appointment_date']) ?></option><?php endforeach; ?></select>
</label><?php field('Report title','title'); ?><label>PDF document<input type="file" name="report" accept="application/pdf,.pdf" required>
</label>
</div>
<button>Upload report</button>
</form>
</section><?php endif; ?><form class="search-bar">
<label>Search reports<input name="q" value="<?= e($search) ?>" placeholder="Report title or patient">
</label>
<button>Search</button>
</form>
<section class="panel-card">
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Report</th>
<th>Patient</th>
<th>Doctor</th>
<th>Uploaded</th>
<th>Access</th>
</tr>
</thead>
<tbody><?php foreach($reports as $r): ?><tr>
<td><?= e($r['title']) ?><small>Visit #<?= $r['appointment_id'] ?> · <?= number_format($r['file_size']/1024) ?> KB</small>
</td>
<td><?= e($r['patient']) ?></td>
<td><?= e($r['doctor']) ?></td>
<td><?= e($r['created_at']) ?></td>
<td>
<a href="<?= url('report.php?id='.$r['id']) ?>" target="_blank" rel="noopener">View PDF</a> · <a href="<?= url('report.php?id='.$r['id'].'&download=1') ?>">Download</a>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div><?php if(!$reports)empty_state('No medical reports found. Reports uploaded by your care team will appear here.'); ?></section><?php include __DIR__.'/footer.php'; ?>
