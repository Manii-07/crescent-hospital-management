<?php
require_once __DIR__.'/includes/auth.php';
if(!post()) {
    http_response_code(405);
    exit('Sign out using the button in your dashboard.');
}
verify_csrf();
$_SESSION=[];
session_destroy();
header('Location: '.url('login.php'));
exit;
