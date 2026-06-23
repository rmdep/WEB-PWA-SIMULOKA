<?php
require __DIR__ . '/helpers.php';

$path = trim((string)($_GET['api'] ?? ''), '/');
$rawPath = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$rawPath = preg_replace('#^backend/?#', '', $rawPath);
$rawPath = preg_replace('#^api/?#', '', $rawPath);
if ($path === '') {
  $path = $rawPath;
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET' && $path === 'health') {
  json_out(200, ['ok' => true]);
}

if ($method === 'POST' && $path === 'auth/register') {
  $b = body();
  $name = trim((string)($b['name'] ?? ''));
  $email = strtolower(trim((string)($b['email'] ?? '')));
  $password = (string)($b['password'] ?? '');
  if ($name === '' || $email === '' || $password === '') json_out(422, ['error' => 'Field wajib diisi']);
  $stmt = db()->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
  $stmt->execute([$email]);
  if ($stmt->fetch()) json_out(409, ['error' => 'Email sudah terdaftar']);
  $stmt = db()->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)');
  $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), 'student']);
  $id = (int)db()->lastInsertId();
  log_activity($id, 'register');
  json_out(201, ['user' => clean_user(db()->query("SELECT * FROM users WHERE id=$id")->fetch())]);
}

if ($method === 'POST' && $path === 'auth/login') {
  $b = body();
  $email = strtolower(trim((string)($b['email'] ?? '')));
  $password = (string)($b['password'] ?? '');
  $stmt = db()->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
  $stmt->execute([$email]);
  $u = $stmt->fetch();
  if (!$u || !password_verify($password, $u['password_hash'])) json_out(401, ['error' => 'Email/password salah']);
  $token = bin2hex(random_bytes(32));
  $days = 14;
  db()->prepare('INSERT INTO sessions (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))')->execute([(int)$u['id'], $token, $days]);
  db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id=?')->execute([(int)$u['id']]);
  log_activity((int)$u['id'], 'login');
  json_out(200, ['token' => $token, 'user' => clean_user($u)]);
}

if ($method === 'POST' && $path === 'auth/logout') {
  $token = bearer();
  if ($token !== '') db()->prepare('DELETE FROM sessions WHERE token=?')->execute([$token]);
  json_out(200, ['ok' => true]);
}

if ($method === 'GET' && $path === 'auth/me') {
  json_out(200, ['user' => clean_user(require_user())]);
}

if ($method === 'GET' && $path === 'dashboard') {
  $u = require_user();
  $stmt = db()->prepare('SELECT * FROM activity_logs WHERE user_id=? ORDER BY id DESC LIMIT 20');
  $stmt->execute([(int)$u['id']]);
  json_out(200, ['user' => clean_user($u), 'activities' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $path === 'activity') {
  $u = require_user();
  $b = body();
  $action = trim((string)($b['action'] ?? ''));
  if ($action === '') json_out(422, ['error' => 'Action wajib']);
  log_activity((int)$u['id'], $action, is_array($b['meta'] ?? null) ? $b['meta'] : []);
  json_out(201, ['ok' => true]);
}

if ($method === 'GET' && $path === 'admin/users') {
  require_admin();
  $users = db()->query('SELECT id, name, email, role, status, created_at, last_login_at FROM users ORDER BY id DESC')->fetchAll();
  json_out(200, ['users' => $users]);
}

if ($method === 'GET' && preg_match('#^admin/users/(\d+)/activities$#', $path, $m)) {
  require_admin();
  $id = (int)$m[1];
  $stmt = db()->prepare('SELECT * FROM activity_logs WHERE user_id=? ORDER BY id DESC');
  $stmt->execute([$id]);
  json_out(200, ['activities' => $stmt->fetchAll()]);
}

json_out(404, ['error' => 'Endpoint not found']);
