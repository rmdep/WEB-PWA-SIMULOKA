<?php
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $cfg = require __DIR__ . '/config.php';
  $db = $cfg['db'];
  $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
  $pdo = new PDO($dsn, $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}

function json_out(int $status, array $data): void {
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}

function body(): array {
  $raw = file_get_contents('php://input') ?: '{}';
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function bearer(): string {
  $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
  return preg_match('/Bearer\s+(.+)$/i', $header, $m) ? trim($m[1]) : '';
}

function user_by_token(): ?array {
  $token = bearer();
  if ($token === '') return null;
  $stmt = db()->prepare('SELECT u.* FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token=? AND (s.expires_at IS NULL OR s.expires_at > NOW()) LIMIT 1');
  $stmt->execute([$token]);
  $u = $stmt->fetch();
  return $u ?: null;
}

function require_user(): array {
  $u = user_by_token();
  if (!$u) json_out(401, ['error' => 'Unauthorized']);
  return $u;
}

function require_admin(): array {
  $u = require_user();
  if (($u['role'] ?? '') !== 'admin') json_out(403, ['error' => 'Forbidden']);
  return $u;
}

function clean_user(array $u): array {
  return [
    'id' => (int)$u['id'],
    'name' => $u['name'],
    'email' => $u['email'],
    'role' => $u['role'],
    'status' => $u['status'],
    'createdAt' => $u['created_at'],
    'lastLoginAt' => $u['last_login_at'],
  ];
}

function log_activity(int $userId, string $action, array $meta = []): void {
  $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, meta_json) VALUES (?, ?, ?)');
  $stmt->execute([$userId, $action, $meta ? json_encode($meta) : null]);
}
