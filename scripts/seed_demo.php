<?php
if(PHP_SAPI!=='cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../config/database.php';
// Optional fictional records. No real people or medical data are used.
if(db()->query('SELECT COUNT(*) FROM doctors')->fetchColumn())exit("Doctors already exist. Demo seeding skipped.\n");
// --locked seeds public profiles without distributing a shared default password.
$locked=in_array('--locked',$argv,true);
if($locked) {
    $password=bin2hex(random_bytes(24));
}
else {
    echo "Choose a password (10-72 characters) for the three fictional doctor accounts: ";
    $password=trim(fgets(STDIN));
}
if(strlen($password)<10||strlen($password)>72)exit("Password must have 10-72 characters.\n");
$doctors=[['Dr. Ayesha Khan','ayesha@crescent.example','Cardiology','Consultant cardiologist','MBBS, FCPS (Cardiology)','A patient-focused approach to preventive heart health and cardiac consultations.',2500],['Dr. Omar Siddiqui','omar@crescent.example','Neurology','Consultant neurologist','MBBS, FCPS (Neurology)','Focused on clear explanations and individualized neurological care.',3000],['Dr. Sara Ahmed','sara@crescent.example','Pediatrics','Consultant pediatrician','MBBS, FCPS (Pediatrics)','Supporting children and families with thoughtful consultations and follow-up care.',2000]];
try {
    db()->beginTransaction();
    foreach($doctors as [$name,$email,$department,$specialty,$qualification,$bio,$fee]) {
        $q=db()->prepare('SELECT id FROM departments WHERE name=?');
        $q->execute([$department]);
        $dep=$q->fetchColumn();
        if(!$dep)throw new RuntimeException('Import the sample departments first.');
        $q=db()->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'doctor')");
        $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        $uid=db()->lastInsertId();
        $q=db()->prepare('INSERT INTO doctors(user_id,department_id,specialization,qualification,biography,consultation_fee) VALUES(?,?,?,?,?,?)');
        $q->execute([$uid,$dep,$specialty,$qualification,$bio,$fee]);
        $id=db()->lastInsertId();
        foreach(range(1,5) as $day) {
            $q=db()->prepare("INSERT INTO doctor_schedules(doctor_id,weekday,start_time,end_time,slot_minutes) VALUES(?,?,'09:00','17:00',30)");
            $q->execute([$id,$day]);
        }
    }
    db()->commit();
    echo $locked ? "Three fictional profiles created. Assign their passwords through the admin panel before doctor login.\n" : "Three fictional doctors created. Use their .example emails and your chosen password to sign in.\n";
}
catch(Throwable $ex) {
    if(db()->inTransaction())db()->rollBack();
    exit('Seeding failed: '.$ex->getMessage()."\n");
}
