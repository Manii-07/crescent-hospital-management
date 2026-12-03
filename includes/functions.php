<?php
require_once __DIR__ . '/../config/database.php';
date_default_timezone_set('Asia/Karachi');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
// Resolve the folder automatically, including if this project is renamed.
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') === '' ? '' : preg_replace('~/(admin|doctor|patient|scripts|tests)$~', '', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/')));
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function rows(string $sql, array $params = []): array {
    return query($sql, $params)->fetchAll();
}
function one(string $sql, array $params = []): ?array {
    return query($sql, $params)->fetch() ?: null;
}
function scalar(string $sql, array $params = []) {
    return query($sql, $params)->fetchColumn();
}
function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = [$message, $type];
}
function csrf(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): void {
    echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}
function verify_csrf(): void {
    if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !hash_equals(csrf(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Your form expired. Go back, refresh the page and try again.');
    }
}
function post(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}
function input(string $key, int $max = 255, bool $required = true): string {
    $value = trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
    if (($required && $value === '') || mb_strlen($value) > $max) throw new RuntimeException(ucfirst(str_replace('_', ' ', $key)) . ' is required and must be at most ' . $max . ' characters.');
    return $value;
}
function email_input(): string {
    $v = input('email',190);
    if (!filter_var($v,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
    return strtolower($v);
}
function password_input(bool $required = true): string {
    $v = input('password',72,$required);
    if ($v !== '' && (strlen($v) < 10 || strlen($v)>72)) throw new RuntimeException('Use a password of 10 to 72 bytes (ASCII characters each use one byte).');
    return $v;
}
function valid_date(string $date): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
function patient_fields(): array {
    $phone = input('phone',30);
    $gender = input('gender',10);
    $dob = input('date_of_birth',10);
    $address = input('address',500);
    if (!preg_match('/^[+0-9() .-]{7,30}$/', $phone)) throw new RuntimeException('Enter a valid phone number.');
    if (!in_array($gender,['Female','Male','Other'],true)) throw new RuntimeException('Select a valid gender.');
    if (!valid_date($dob) || $dob > date('Y-m-d') || $dob < '1900-01-01') throw new RuntimeException('Enter a valid date of birth.');
    return [$phone,$gender,$dob,$address];
}
function settings(): array {
    static $data;
    return $data ??= one('SELECT * FROM settings WHERE id=1');
}
function handle_error(Throwable $ex): string {
    if (db()->inTransaction()) db()->rollBack();
    if ($ex instanceof PDOException) {
        error_log($ex->getMessage());
        return $ex->getCode() === '23000' ? 'This record conflicts with existing data. The email, name or appointment slot may already be in use, or this record has dependent records.' : 'The change could not be saved. Please try again.';
    }
    return $ex->getMessage();
}
function field(string $label,string $name,string $type='text',$value='',bool $required=true): void {
    echo '<label>' . e($label) . '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . ($required ? 'required' : '') . ($type === 'password' ? ' minlength="10" maxlength="72" autocomplete="new-password"' : '') . '></label>';
}
function textarea(string $label,string $name,$value='',int $max=1000): void {
    echo '<label>' . e($label) . '<textarea name="' . e($name) . '" maxlength="' . $max . '" required rows="4">' . e($value) . '</textarea></label>';
}
function badge(string $status): string {
    return '<span class="badge ' . strtolower(e($status)) . '">' . e($status) . '</span>';
}
function empty_state(string $message): void {
    echo '<div class="empty">' . e($message) . '</div>';
}
function initials(string $name): string {
    $parts = explode(' ',str_replace('Dr. ', '',$name));
    return mb_substr($parts[0],0,1) . mb_substr(end($parts),0,1);
}
set_exception_handler(function(Throwable $ex) {
    error_log((string)$ex); http_response_code(500); echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Hospital setup</title><body style="font-family:system-ui;padding:4rem"><h1>We could not load this page.</h1><p>Check that MySQL is running and the database has been imported. See README.md for setup instructions.</p></body></html>';
}
);
