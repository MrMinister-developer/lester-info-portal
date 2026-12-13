<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
require_method('POST');
verify_csrf($_POST['csrf'] ?? null);
if (($_POST['consent'] ?? '') !== 'yes') json_response(['ok'=>false,'error'=>'Consent is required.'], 400);

$locationConsent = ($_POST['location_consent'] ?? 'no') === 'yes';
$ua = substr((string)($_POST['user_agent'] ?? ''), 0, 500);
$timezone = substr((string)($_POST['timezone'] ?? ''), 0, 100);
$screen = substr((string)($_POST['screen'] ?? ''), 0, 50);
$language = substr((string)($_POST['language'] ?? ''), 0, 50);
$location = null;
if ($locationConsent) {
    $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $lon = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $accuracy = filter_var($_POST['accuracy'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($lat !== false && $lon !== false && $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180) {
        $location = ['latitude'=>$lat, 'longitude'=>$lon, 'accuracy_m'=>($accuracy !== false ? $accuracy : null)];
    }
}
try {
    $stmt = db()->prepare('INSERT INTO visitor_submissions (consent, location_consent, user_agent, timezone, screen, language, location) VALUES (TRUE, :lc, :ua, :tz, :screen, :lang, CAST(:location AS jsonb))');
    $stmt->execute([
        ':lc'=>$locationConsent, ':ua'=>$ua, ':tz'=>$timezone, ':screen'=>$screen,
        ':lang'=>$language, ':location'=>$location === null ? null : json_encode($location, JSON_THROW_ON_ERROR)
    ]);
    json_response(['ok'=>true,'message'=>'Thank you. Your selected details have been shared.']);
} catch (Throwable $ex) {
    error_log('Submission save failed: '.$ex->getMessage());
    json_response(['ok'=>false,'error'=>'Could not save your submission. Please try again later.'], 500);
}
