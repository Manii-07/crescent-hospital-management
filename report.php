<?php
require_once __DIR__.'/includes/auth.php';
$user=current_user();
if(!$user)redirect('login.php');
$r=one('SELECT r.*,a.patient_id,a.doctor_id FROM medical_reports r JOIN appointments a ON a.id=r.appointment_id WHERE r.id=?',[(int)($_GET['id']??0)]);
if(!$r||($user['role']==='patient'&&(int)$r['patient_id']!==profile_id('patient'))||($user['role']==='doctor'&&(int)$r['doctor_id']!==profile_id('doctor'))) {
    http_response_code(404);
    exit('Report not found.');
}
$path=__DIR__.'/uploads/reports/'.basename($r['filename']);
if(!is_file($path)) {
    http_response_code(404);
    exit('Report file is unavailable.');
}
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header("Content-Security-Policy: sandbox");
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.(isset($_GET['download'])?'attachment':'inline').'; filename="medical-report-'.(int)$r['id'].'.pdf"');
session_write_close();
readfile($path);
exit;
