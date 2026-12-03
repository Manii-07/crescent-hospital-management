<?php
require_once __DIR__.'/../includes/auth.php';
require_role('admin');
$panel=true;
$title='Hospital settings';
if(post()) {
    verify_csrf();
    try {
        $name=input('hospital_name',100);
        $email=email_input();
        $phone=input('phone',30);
        $address=input('address',500);
        $intro=input('introduction',4000);
        $facebook=input('facebook_url',255,false);
        $instagram=input('instagram_url',255,false);
        foreach([$facebook,$instagram] as $link)if($link!==''&&(!filter_var($link,FILTER_VALIDATE_URL)||parse_url($link,PHP_URL_SCHEME)!=='https'))throw new RuntimeException('Social links must be valid HTTPS URLs, or blank.');
        if(!preg_match('/^[+0-9() .-]{7,30}$/',$phone))throw new RuntimeException('Enter a valid phone number.');
        query('UPDATE settings SET hospital_name=?,email=?,phone=?,address=?,introduction=?,facebook_url=?,instagram_url=? WHERE id=1',[$name,$email,$phone,$address,$intro,$facebook,$instagram]);
        flash('Hospital settings updated.');
        redirect('admin/settings.php');
    }
    catch(Throwable $ex) {
        $error=handle_error($ex);
    }
}
$s=settings();
include __DIR__.'/../includes/header.php';
?><form class="panel-card" method="post"><?php csrf_field(); ?><div class="form-grid"><?php foreach(['hospital_name'=>'Hospital name','email'=>'Contact email','phone'=>'Phone','address'=>'Address'] as $key=>$label)field($label,$key,$key==='email'?'email':'text',$_POST[$key]??$s[$key]); ?><div class="full"><?php textarea('Hospital introduction','introduction',$_POST['introduction']??$s['introduction'],4000); ?></div><?php field('Facebook URL (optional)','facebook_url','url',$_POST['facebook_url']??$s['facebook_url'],false);field('Instagram URL (optional)','instagram_url','url',$_POST['instagram_url']??$s['instagram_url'],false); ?></div>
<button>Save settings</button>
</form><?php include __DIR__.'/../includes/footer.php'; ?>
