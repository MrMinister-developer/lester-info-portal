<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
fwrite(STDOUT, "Admin password (minimum 12 characters): ");
$hidden = DIRECTORY_SEPARATOR !== '\\' && function_exists('shell_exec');
if ($hidden) shell_exec('stty -echo 2>/dev/null');
$password = (string)fgets(STDIN);
if ($hidden) shell_exec('stty echo 2>/dev/null');
fwrite(STDOUT, "\n");
$password = rtrim($password, "\r\n");
if (strlen($password) < 12) { fwrite(STDERR, "Password must be at least 12 characters.\n"); exit(1); }
echo "ADMIN_PASSWORD_HASH=" . password_hash($password, PASSWORD_DEFAULT) . "\n";
