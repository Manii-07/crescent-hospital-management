<?php
// Real HTTP/MySQL integration checks. Temporary records are removed in finally.
if(PHP_SAPI!=='cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../config/database.php';
date_default_timezone_set('Asia/Karachi');
$base=rtrim($argv[1]??'http://localhost/Hospital_Management','/');
$tag='hms-test-'.bin2hex(random_bytes(5));
$password=bin2hex(random_bytes(12));
$ids=[];
$cookies=[];
$temp=[];
$checks=0;
function sql(string $q,array $p=[]): PDOStatement {
    $s=db()->prepare($q);
    $s->execute($p);
    return $s;
}
function check(bool $ok,string $message): void {
    global $checks;
    if(!$ok)throw new RuntimeException('FAIL: '.$message);
    $checks++;
    echo "PASS: $message\n";
}
function client(): string {
    global $cookies;
    $f=tempnam(sys_get_temp_dir(),'hms-cookie-');
    $cookies[]=$f;
    return $f;
}
function request(string $jar,string $path,?array $data=null): array {
    global $base;
    $c=curl_init($base.'/'.$path);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20]);
    if($data!==null) {
        curl_setopt($c,CURLOPT_POST,true);
        curl_setopt($c,CURLOPT_POSTFIELDS,count(array_filter($data,fn($v)=>$v instanceof CURLFile))?$data:http_build_query($data));
    }
    $body=curl_exec($c);
    if($body===false)throw new RuntimeException(curl_error($c));
    $status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
    curl_close($c);
    if(preg_match('/<(?:b|br)[^>]*>.*(?:Warning|Fatal error)|We could not load this page/s',$body))throw new RuntimeException('PHP error on '.$path);
    return [$status,$body];
}
function token(string $html): string {
    if(!preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$m))throw new RuntimeException('Missing CSRF token');
    return $m[1];
}
function submit(string $jar,string $path,array $data): array {
    [, $html]=request($jar,$path);
    $data['csrf']=token($html);
    return request($jar,$path,$data);
}
function login(string $jar,string $email,string $password): void {
    [$status]=submit($jar,'login.php',['email'=>$email,'password'=>$password]);
    check($status===302,'Login '.$email);
}
try {
    $guest=client();
    foreach(['','about.php','doctors.php','departments.php','services.php','contact.php','login.php','register.php'] as $page) {
        [$s,$html]=request($guest,$page);
        check($s===200,'Public page '.$page);
        preg_match_all('~(?:href|src)="(/Hospital_Management/[^"?#]*)~',$html,$matches);
        foreach(array_unique($matches[1]) as $link) {
            $relative=substr($link,strlen('/Hospital_Management/'));
            if($relative!==''&&!str_contains($relative,'/dashboard.php'))check(is_file(__DIR__.'/../'.$relative),'Local link / asset exists: '.$relative);
        }
    }
    [$s]=request($guest,'admin/dashboard.php');
    check($s===302,'Guests cannot open dashboards');
    $adminEmail=$tag.'-admin@example.test';
    sql("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'admin')",[$tag.' Admin',$adminEmail,password_hash($password,PASSWORD_DEFAULT)]);
    $ids[]=(int)db()->lastInsertId();
    $admin=client();
    login($admin,$adminEmail,$password);
    [$s]=submit($admin,'admin/departments.php',['name'=>$tag,'description'=>'Integration test department']);
    check($s===302,'Admin creates department');
    $dep=(int)sql('SELECT id FROM departments WHERE name=?',[$tag])->fetchColumn();
    [$s]=submit($admin,'admin/departments.php?edit='.$dep,['id'=>$dep,'name'=>$tag,'description'=>'Updated test department']);
    check($s===302&&sql('SELECT description FROM departments WHERE id=?',[$dep])->fetchColumn()==='Updated test department','Admin edits department');
    $doctorData=['name'=>$tag.' Doctor','email'=>$tag.'-doctor@example.test','password'=>$password,'department_id'=>$dep,'specialization'=>'General care','qualification'=>'MBBS','biography'=>'Test doctor','consultation_fee'=>'1500'];
    foreach(range(1,7) as $day) {
        $doctorData['enabled'][$day]=1;
        $doctorData['start'][$day]='09:00';
        $doctorData['end'][$day]='17:00';
        $doctorData['slot'][$day]=30;
    }
    [$s]=submit($admin,'admin/add_doctor.php',$doctorData);
    check($s===302,'Admin creates doctor with credentials and schedule');
    $doc=sql('SELECT d.* FROM doctors d JOIN users u ON u.id=d.user_id WHERE u.email=?',[$doctorData['email']])->fetch();
    $ids[]=(int)$doc['user_id'];
    $doctor=client();
    login($doctor,$doctorData['email'],$password);
    $doctorData['email']=$tag.'-otherdoctor@example.test';
    $doctorData['name']=$tag.' Other doctor';
    [$s]=submit($admin,'admin/add_doctor.php',$doctorData);
    check($s===302,'Second doctor created');
    $otherDoc=sql('SELECT d.* FROM doctors d JOIN users u ON u.id=d.user_id WHERE u.email=?',[$doctorData['email']])->fetch();
    $ids[]=(int)$otherDoc['user_id'];
    $doctor2=client();
    login($doctor2,$doctorData['email'],$password);
    $patients=[];
    foreach([1,2] as $i) {
        $jar=client();
        $email=$tag.'-patient'.$i.'@example.test';
        $data=['name'=>$tag.' Patient '.$i,'email'=>$email,'phone'=>'+92 300 1234567','gender'=>'Other','date_of_birth'=>'2000-01-01','address'=>'Test address','password'=>$password,'confirm_password'=>$password];
        [$s]=submit($jar,'register.php',$data);
        check($s===302,'Patient '.$i.' registers');
        $p=sql('SELECT p.* FROM patients p JOIN users u ON u.id=p.user_id WHERE u.email=?',[$email])->fetch();
        $ids[]=(int)$p['user_id'];
        login($jar,$email,$password);
        $patients[]=[$jar,$p,$data];
    }
    [$patient,$p,$profile]=$patients[0];
    [$patient2,$p2]=$patients[1];
    [$s]=request($patient,'admin/dashboard.php');
    check($s===403,'Patient denied admin access');
    [$s]=request($doctor,'patient/dashboard.php');
    check($s===403,'Doctor denied patient panel');
    $date=date('Y-m-d',strtotime('+2 days'));
    $booking=['department'=>$dep,'doctor'=>$doc['id'],'date'=>$date,'time'=>'09:00','reason'=>'Integration test visit'];
    $bookingPath='patient/book_appointment.php?department='.$dep.'&doctor='.$doc['id'].'&date='.$date;
    [$s,$html]=request($patient,$bookingPath);
    check($s===200&&str_contains($html,'09:00'),'Available scheduled time shown');
    [$s]=submit($patient,$bookingPath,$booking);
    check($s===302,'Patient books appointment');
    $a=(int)sql('SELECT id FROM appointments WHERE patient_id=?',[$p['id']])->fetchColumn();
    check(sql('SELECT status FROM appointments WHERE id=?',[$a])->fetchColumn()==='Pending','Booking begins Pending');
    [$s]=submit($patient2,$bookingPath,$booking);
    check($s===200&&(int)sql('SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND appointment_date=? AND appointment_time=?',[$doc['id'],$date,'09:00'])->fetchColumn()===1,'Duplicate doctor slot blocked');
    $bad=$booking;
    $bad['date']=date('Y-m-d',strtotime('-1 day'));
    [$s,$html]=submit($patient,'patient/book_appointment.php',$bad);
    check($s===200&&str_contains($html,'unavailable'),'Past date rejected');
    $bad=$booking;
    $bad['department']=0;
    [$s,$html]=submit($patient,'patient/book_appointment.php',$bad);
    check($s===200&&str_contains($html,'unavailable'),'Doctor / department mismatch rejected');
    $bad=$booking;
    $bad['time']='09:17';
    [$s,$html]=submit($patient,'patient/book_appointment.php',$bad);
    check($s===200&&str_contains($html,'unavailable'),'Off-schedule time rejected');
    [$s]=request($patient,'patient/my_appointments.php',['id'=>$a,'status'=>'Cancelled','csrf'=>'wrong']);
    check($s===403,'CSRF mismatch rejected');
    [$s]=submit($admin,'admin/appointments.php',['id'=>$a,'status'=>'Approved']);
    check($s===302,'Admin approves appointment');
    [$s,$html]=request($doctor,'doctor/appointments.php');
    check($s===200&&str_contains($html,$tag.' Patient 1'),'Assigned doctor sees patient appointment');
    [$s,$html]=request($doctor2,'doctor/appointments.php');
    check($s===200&&!str_contains($html,$tag.' Patient 1'),'Other doctor cannot see appointment');
    [$s]=request($doctor2,'doctor/patient_details.php?id='.$p['id']);
    check($s===404,'Other doctor cannot view patient profile');
    [$s]=submit($doctor2,'doctor/appointments.php',['id'=>$a,'status'=>'Completed']);
    check($s===200&&sql('SELECT status FROM appointments WHERE id=?',[$a])->fetchColumn()==='Approved','Other doctor cannot modify appointment');
    [$s]=submit($doctor,'doctor/appointments.php',['id'=>$a,'status'=>'Completed']);
    check($s===200&&sql('SELECT status FROM appointments WHERE id=?',[$a])->fetchColumn()==='Approved','Cannot complete a future visit');
    // A past approved fixture lets us exercise actual clinical notes and completion.
    sql('UPDATE appointments SET appointment_date=? WHERE id=?',[date('Y-m-d',strtotime('-1 day')),$a]);
    [$s]=submit($doctor,'doctor/appointments.php?view='.$a,['action'=>'notes','id'=>$a,'diagnosis'=>'Test diagnosis','treatment'=>'Test follow-up']);
    check($s===302&&sql('SELECT diagnosis FROM appointments WHERE id=?',[$a])->fetchColumn()==='Test diagnosis','Doctor saves clinical notes');
    [$s]=submit($doctor,'doctor/appointments.php',['id'=>$a,'status'=>'Completed']);
    check($s===302&&sql('SELECT status FROM appointments WHERE id=?',[$a])->fetchColumn()==='Completed','Doctor completes approved visit');
    $pdf=tempnam(sys_get_temp_dir(),'hms-pdf-');
    $temp[]=$pdf;
    file_put_contents($pdf,"%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 0/Kids[]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
    [$s]=submit($doctor,'doctor/reports.php',['appointment_id'=>$a,'title'=>'Integration report','report'=>new CURLFile($pdf,'application/pdf','test.pdf')]);
    check($s===302,'Doctor uploads PDF');
    $r=sql('SELECT * FROM medical_reports WHERE appointment_id=?',[$a])->fetch();
    check((bool)$r,'Report saved in MySQL');
    [$s,$html]=request($patient,'report.php?id='.$r['id']);
    check($s===200&&str_starts_with($html,'%PDF-'),'Patient views own PDF');
    [$s]=request($patient,'report.php?id='.$r['id'].'&download=1');
    check($s===200,'Patient downloads own report');
    [$s]=request($patient2,'report.php?id='.$r['id']);
    check($s===404,'Other patient denied report');
    [$s]=request($doctor2,'report.php?id='.$r['id']);
    check($s===404,'Other doctor denied report');
    [$s]=request($guest,'uploads/reports/'.$r['filename']);
    check($s===403,'Direct upload URL denied by Apache');
    file_put_contents($pdf,'This is not a PDF');
    [$s,$html]=submit($doctor,'doctor/reports.php',['appointment_id'=>$a,'title'=>'Invalid file','report'=>new CURLFile($pdf,'application/pdf','fake.pdf')]);
    check($s===200&&str_contains($html,'Only valid PDF'),'Fake PDF rejected');
    [$s]=submit($patient,$bookingPath,$booking);
    check($s===302,'Second future appointment created');
    $future=(int)sql('SELECT MAX(id) FROM appointments WHERE patient_id=?',[$p['id']])->fetchColumn();
    [$s]=submit($patient2,'patient/my_appointments.php',['id'=>$future,'status'=>'Cancelled']);
    check($s===200&&sql('SELECT status FROM appointments WHERE id=?',[$future])->fetchColumn()==='Pending','Patient cannot cancel another patient booking');
    [$s]=submit($patient,'patient/my_appointments.php',['id'=>$future,'status'=>'Cancelled']);
    check($s===302,'Patient cancels own future appointment');
    [$s]=submit($patient2,$bookingPath,$booking);
    check($s===302,'Cancelled slot becomes available');
    $profile['address']='Updated address';
    $profile['password']='';
    [$s]=submit($patient,'patient/profile.php',$profile);
    check($s===302&&sql('SELECT address FROM patients WHERE id=?',[$p['id']])->fetchColumn()==='Updated address','Patient profile edits persist');
    [$s]=submit($admin,'admin/departments.php',['id'=>$dep,'action'=>'delete']);
    check($s===200&&(bool)sql('SELECT id FROM departments WHERE id=?',[$dep])->fetchColumn(),'Department with doctors cannot be deleted');
    [$s]=submit($admin,'admin/doctors.php',['id'=>$doc['id']]);
    check($s===302,'Admin deactivates doctor');
    [$s]=request($doctor,'doctor/dashboard.php');
    check($s===302,'Deactivated doctor session loses access');
    foreach(['admin/dashboard.php','admin/doctors.php','admin/add_doctor.php?id='.$doc['id'],'admin/patients.php','admin/patient_details.php?id='.$p['id'],'admin/departments.php','admin/appointments.php','admin/reports.php','admin/messages.php','admin/settings.php'] as $page) {
        [$s]=request($admin,$page);
        check($s===200,'Admin page '.$page);
    }
    foreach(['doctor/dashboard.php','doctor/appointments.php','doctor/patients.php','doctor/reports.php'] as $page) {
        [$s]=request($doctor2,$page);
        check($s===200,'Doctor page '.$page);
    }
    foreach(['patient/dashboard.php','patient/book_appointment.php','patient/my_appointments.php','patient/my_reports.php','patient/profile.php'] as $page) {
        [$s]=request($patient,$page);
        check($s===200,'Patient page '.$page);
    }
    [$s]=submit($guest,'contact.php',['name'=>$tag,'email'=>$tag.'@example.test','message'=>'Test contact message']);
    check($s===302,'Contact message saved');
    // Exercise edits, invalid registration, DB constraints and final status transitions.
    $doctorData['email']=$tag.'-otherdoctor@example.test';
    $doctorData['name']=$tag.' Other doctor updated';
    $doctorData['password']='';
    $doctorData['consultation_fee']='1900';
    [$s]=submit($admin,'admin/add_doctor.php?id='.$otherDoc['id'],$doctorData);
    check($s===302&&(float)sql('SELECT consultation_fee FROM doctors WHERE id=?',[$otherDoc['id']])->fetchColumn()===1900.0,'Doctor edit persists without resetting password');
    $invalid=client();
    [$s,$html]=submit($invalid,'register.php',['name'=>'Invalid','email'=>'not-an-email','password'=>$password,'confirm_password'=>$password]);
    check($s===200&&str_contains($html,'valid email'),'Invalid registration email rejected');
    $booking2=$booking;
    $booking2['doctor']=$otherDoc['id'];
    [$s]=submit($patient2,'patient/book_appointment.php',$booking2);
    check($s===200&&(int)sql('SELECT COUNT(*) FROM appointments WHERE patient_id=? AND appointment_date=? AND occupied=1',[$p2['id'],$date])->fetchColumn()===1,'Patient cannot book two doctors at the same time');
    $conflictRejected=false;
    try {
        sql("INSERT INTO appointments(patient_id,doctor_id,appointment_date,appointment_time,reason) VALUES(?,?,?,?,?)",[$p['id'],$doc['id'],$date,'09:00','Direct conflict']);
    }
    catch(PDOException $ex) {
        $conflictRejected=$ex->getCode()==='23000';
    }
    check($conflictRejected,'Database unique constraint independently rejects conflicting slot');
    $pending=(int)sql("SELECT id FROM appointments WHERE patient_id=? AND status='Pending'",[$p2['id']])->fetchColumn();
    [$s]=submit($admin,'admin/appointments.php',['id'=>$pending,'status'=>'Rejected']);
    check($s===302&&sql('SELECT status FROM appointments WHERE id=?',[$pending])->fetchColumn()==='Rejected','Admin rejects pending appointment');
    $setting=sql('SELECT * FROM settings WHERE id=1')->fetch();
    $settingsData=$setting;
    $settingsData['introduction']=$setting['introduction'].' Integration check.';
    [$s]=submit($admin,'admin/settings.php',$settingsData);
    check($s===302&&sql('SELECT introduction FROM settings WHERE id=1')->fetchColumn()===$settingsData['introduction'],'Hospital settings save');
    submit($admin,'admin/settings.php',$setting);
    [$s]=submit($admin,'admin/departments.php',['name'=>$tag.'-unused','description'=>'Unused test department']);
    $unused=(int)sql('SELECT id FROM departments WHERE name=?',[$tag.'-unused'])->fetchColumn();
    [$s]=submit($admin,'admin/departments.php',['id'=>$unused,'action'=>'delete']);
    check($s===302&&!sql('SELECT id FROM departments WHERE id=?',[$unused])->fetchColumn(),'Unused department deletion works');
    [, $html]=request($patient,'patient/dashboard.php');
    [$s]=request($patient,'logout.php',['csrf'=>token($html)]);
    check($s===302,'Logout works');
    [$s]=request($patient,'patient/dashboard.php');
    check($s===302,'Logged-out session denied');
    echo "SUCCESS: $checks checks passed.\n";
}
catch(Throwable $ex) {
    fwrite(STDERR,$ex->getMessage()."\n");
    $failed=true;
}
finally {
    // Scope all cleanup to the randomized test emails, including partially created rows.
    $userIds=sql('SELECT id FROM users WHERE email LIKE ?',[$tag.'%'])->fetchAll(PDO::FETCH_COLUMN);
    if($userIds) {
        $marks=implode(',',array_fill(0,count($userIds),'?'));
        $appointments=sql("SELECT a.id FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE p.user_id IN ($marks)",$userIds)->fetchAll(PDO::FETCH_COLUMN);
        if($appointments) {
            $am=implode(',',array_fill(0,count($appointments),'?'));
            foreach(sql("SELECT filename FROM medical_reports WHERE appointment_id IN ($am)",$appointments) as $r) {
                $path=__DIR__.'/../uploads/reports/'.basename($r['filename']);
                if(is_file($path))unlink($path);
            }
            sql("DELETE FROM medical_reports WHERE appointment_id IN ($am)",$appointments);
            sql("DELETE FROM appointments WHERE id IN ($am)",$appointments);
        }
        sql("DELETE s FROM doctor_schedules s JOIN doctors d ON d.id=s.doctor_id WHERE d.user_id IN ($marks)",$userIds);
        sql("DELETE FROM doctors WHERE user_id IN ($marks)",$userIds);
        sql("DELETE FROM patients WHERE user_id IN ($marks)",$userIds);
        sql("DELETE FROM users WHERE id IN ($marks)",$userIds);
    }
    if(isset($setting))sql('UPDATE settings SET introduction=? WHERE id=1',[$setting['introduction']]);
    sql('DELETE FROM departments WHERE name IN (?,?)',[$tag,$tag.'-unused']);
    sql('DELETE FROM contact_messages WHERE name=?',[$tag]);
    foreach(array_merge($cookies,$temp) as $f)if(is_file($f))unlink($f);
}
exit(isset($failed)?1:0);
