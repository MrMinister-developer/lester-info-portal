<?php
declare(strict_types=1);

final class NeonSessionHandler implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $stmt = db()->prepare('SELECT payload FROM portal_sessions WHERE session_id = :id AND expires_at > NOW()');
        $stmt->execute([':id'=>$id]);
        $payload = $stmt->fetchColumn();
        if (!is_string($payload)) return '';
        $decoded = base64_decode($payload, true);
        return $decoded === false ? '' : $decoded;
    }
    public function write(string $id, string $data): bool {
        $stmt = db()->prepare("INSERT INTO portal_sessions (session_id, payload, expires_at) VALUES (:id, :payload, NOW() + INTERVAL '30 minutes') ON CONFLICT (session_id) DO UPDATE SET payload = EXCLUDED.payload, expires_at = EXCLUDED.expires_at");
        return $stmt->execute([':id'=>$id, ':payload'=>base64_encode($data)]);
    }
    public function destroy(string $id): bool {
        $stmt = db()->prepare('DELETE FROM portal_sessions WHERE session_id = :id');
        return $stmt->execute([':id'=>$id]);
    }
    public function gc(int $max_lifetime): int|false {
        $stmt = db()->prepare('DELETE FROM portal_sessions WHERE expires_at < NOW()');
        return $stmt->execute() ? $stmt->rowCount() : false;
    }
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('lester_portal');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Strict']);
session_set_save_handler(new NeonSessionHandler(), true);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function json_response(array $data, int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store'); echo json_encode($data); exit;
}
function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) json_response(['ok'=>false,'error'=>'Method not allowed.'], 405);
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(mixed $token): void {
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) json_response(['ok'=>false,'error'=>'Security token expired. Reload the page.'], 403);
        http_response_code(403); exit('Security token expired. Reload the page.');
    }
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $url = getenv('DATABASE_URL') ?: '';
    if ($url === '') throw new RuntimeException('DATABASE_URL is not configured.');
    $parts = parse_url($url);
    if (!$parts || empty($parts['host']) || empty($parts['path'])) throw new RuntimeException('DATABASE_URL is invalid.');
    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $dbname = ltrim($parts['path'], '/');
    $user = rawurldecode($parts['user'] ?? '');
    $pass = rawurldecode($parts['pass'] ?? '');
    $query = [];
    parse_str($parts['query'] ?? '', $query);
    $sslmode = $query['sslmode'] ?? 'require';
    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_PERSISTENT=>false
    ]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_submissions (
      id BIGSERIAL PRIMARY KEY,
      created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
      consent BOOLEAN NOT NULL CHECK (consent = TRUE),
      location_consent BOOLEAN NOT NULL DEFAULT FALSE,
      user_agent VARCHAR(500) NOT NULL DEFAULT '',
      timezone VARCHAR(100) NOT NULL DEFAULT '',
      screen VARCHAR(50) NOT NULL DEFAULT '',
      language VARCHAR(50) NOT NULL DEFAULT '',
      location JSONB NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS portal_sessions (
      session_id VARCHAR(128) PRIMARY KEY,
      payload TEXT NOT NULL,
      expires_at TIMESTAMPTZ NOT NULL
    )");
    return $pdo;
}
