<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lester Info Portal</title><link rel="stylesheet" href="/style.css">
</head><body><main class="wrap"><section class="panel">
<div class="brand">LESTER <span>INFO PORTAL</span></div>
<h1>Share your details</h1>
<p class="muted">You control what you share. Nothing is submitted until you tick the consent box and press the button.</p>
<div class="notice"><h2>What will be shared?</h2>
<ul><li>Browser/device information: browser user-agent, timezone, language and screen dimensions.</li>
<li>Your current location only if you separately opt in and approve your browser's location prompt.</li></ul>
<p><strong>Not collected:</strong> IP address, passwords, contacts, files, camera, microphone, or background location.</p>
</div>
<form id="shareForm">
<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<label class="check"><input type="checkbox" id="agree" required> I have read this notice and agree to share the browser/device details listed above.</label>
<label class="check"><input type="checkbox" id="shareLocation"> I also want to share my current location (optional).</label>
<button type="submit" id="submitBtn">Share selected details</button>
<p id="status" class="muted" role="status" aria-live="polite"></p>
</form>
<p class="tiny">You can close this page without sharing. Location is requested only after you select the optional checkbox and submit.</p>
</section></main><script src="/app.js" defer></script></body></html>
