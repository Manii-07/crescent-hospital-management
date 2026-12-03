<?php
require_once __DIR__ . '/functions.php';
function current_user(): ?array {
    static $loaded=false,$user=null;
    if (!$loaded) {
        $loaded=true;
        $user=isset($_SESSION['user_id']) ? one('SELECT id,name,email,role FROM users WHERE id=? AND active=1', [$_SESSION['user_id']]) : null;
    }
    return $user;
}
function require_role(string $role): array {
    $user=current_user();
    if (!$user) {
        flash('Please sign in to continue.','info');
        redirect('login.php');
    }
    if ($user['role'] !== $role) {
        http_response_code(403);
        exit('Access denied. This area is for ' . e($role) . ' accounts.');
    }
    return $user;
}
function profile_id(string $role): int {
    $user=require_role($role);
    return (int)scalar('SELECT id FROM ' . ($role === 'doctor' ? 'doctors' : 'patients') . ' WHERE user_id=?',[$user['id']]);
}
