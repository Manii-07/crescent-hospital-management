<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../config/database.php';
echo "Initial administrator setup\n";
if (db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()) exit("An administrator already exists. No changes made.\n");
echo 'Full name: ';
$name=trim(fgets(STDIN));
echo 'Email: ';
$email=strtolower(trim(fgets(STDIN)));
echo 'Password (10-72 characters; input is visible in this local terminal): ';
$password=trim(fgets(STDIN));
if (!$name || strlen($name)>100 || strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10 || strlen($password)>72) exit("Invalid input. Run setup again.\n");
$stmt=db()->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'admin')");
$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Administrator created. Sign in through login.php.\n";
