<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Strict']);
    }
    session_destroy();
    header('Location: /admin.php'); exit;
}
$error = '';
if (empty($_SESSION['admin']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf'] ?? null);
    $hash = (string)(getenv('ADMIN_PASSWORD_HASH') ?: '');
    if ($hash !== '' && password_verify((string)($_POST['password'] ?? ''), $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: /admin.php'); exit;
    }
    $error = 'Incorrect password or admin password is not configured.';
}
if (empty($_SESSION['admin'])):
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lester Admin Login</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap"><section class="panel">
<div class="brand">LESTER <span>ADMIN</span></div><h1>Dashboard login</h1>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Admin password<input type="password" name="password" required autocomplete="current-password"></label><button>Log in</button></form>
<p class="tiny"><a href="/">Visitor page</a></p></section></main></body></html>
<?php exit; endif;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all'])) {
    verify_csrf($_POST['csrf'] ?? null);
    db()->exec('DELETE FROM visitor_submissions');
    header('Location: /admin.php?deleted=1'); exit;
}
try {
    $rows = db()->query('SELECT id, created_at, location_consent, user_agent, timezone, screen, language, location FROM visitor_submissions ORDER BY created_at DESC LIMIT 500')->fetchAll();
} catch (Throwable $ex) {
    error_log('Admin query failed: '.$ex->getMessage());
    http_response_code(500); exit('Database unavailable. Check DATABASE_URL and Neon connectivity.');
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lester Admin</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap wide"><section class="panel">
<div class="top"><div><div class="brand">LESTER <span>ADMIN</span></div><h1>Visitor submissions</h1></div><a class="linkbtn" href="/admin.php?logout=1">Log out</a></div>
<p class="muted"><?=count($rows)?> latest submissions. Stored in your Neon database.</p>
<?php if (isset($_GET['deleted'])): ?><p class="notice">All visitor records deleted.</p><?php endif; ?>
<?php if ($rows): ?><form method="post" onsubmit="return confirm('Permanently delete all visitor records?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><button class="danger" name="delete_all" value="1">Delete all records</button></form><?php endif; ?>
<?php foreach ($rows as $v): $loc = $v['location'] ? json_decode($v['location'], true) : null; ?>
<article class="record"><div class="top"><strong><?=e((string)$v['created_at'])?></strong><span class="pill">Consent: yes</span></div>
<p><b>Browser:</b> <?=e((string)$v['user_agent'])?></p>
<p><b>Timezone:</b> <?=e((string)$v['timezone'])?> · <b>Screen:</b> <?=e((string)$v['screen'])?> · <b>Language:</b> <?=e((string)$v['language'])?></p>
<p><b>Location opted in:</b> <?=$v['location_consent']?'Yes':'No'?></p>
<?php if (is_array($loc)): ?><p><b>Coordinates:</b> <?=e((string)$loc['latitude'])?>, <?=e((string)$loc['longitude'])?> (accuracy <?=e((string)($loc['accuracy_m'] ?? 'unknown'))?> m)</p><?php elseif ($v['location_consent']): ?><p class="muted">Location was selected, but no coordinates were provided by the browser.</p><?php endif; ?>
</article><?php endforeach; ?>
<?php if (!$rows): ?><p class="notice">No submissions yet.</p><?php endif; ?>
</section></main></body></html>
