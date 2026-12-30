<?php
// Receives the estimate and contact forms and emails them, with photos attached.
// ---- settings ----
const TO   = 'info@propainterslosangeles.com';
const FROM = 'info@propainterslosangeles.com'; // must be a mailbox on this domain
const MAX_FILES = 8;
const MAX_FILE  = 8 * 1024 * 1024;
const MAX_TOTAL = 18 * 1024 * 1024;
// ------------------
$json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
function finish(bool $ok, string $error = '', int $code = 200): void {
    global $json;
    http_response_code($ok ? 200 : $code);
    if ($json) { header('Content-Type: application/json'); echo json_encode(['ok' => $ok, 'error' => $error]); exit; }
    if ($ok) { header('Location: /thank-you/', true, 303); exit; }
    header('Content-Type: text/plain; charset=utf-8'); echo $error; exit;
}
function field(string $k, int $max = 200): string {
    $v = $_POST[$k] ?? ''; if (!is_string($v)) return '';
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v));
    if ($k !== 'message') $v = preg_replace('/[\r\n]+/', ' ', $v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') finish(false, 'Use the form on our website.', 405);
if (!$_POST) finish(false, 'Those photos are too large together. Remove a few and try again.', 413);
if (field('website') !== '') finish(true); // spam trap: people never see this field

// at most 6 requests per hour from one address
$rl = sys_get_temp_dir() . '/ppla_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
$hits = array_filter(explode(',', (string) @file_get_contents($rl)), fn($t) => (int) $t > time() - 3600);
if (count($hits) >= 6) finish(false, 'Too many requests from this connection. Please call us instead.', 429);

$name = field('name', 100); $phone = field('phone', 40); $email = field('email', 150);
if ($name === '') finish(false, 'Please add your name.', 422);
if (strlen(preg_replace('/\D/', '', $phone)) < 10) finish(false, 'Please add a phone number with area code.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) finish(false, 'Please check your email address.', 422);

$rows = ['Name' => $name, 'Phone' => $phone, 'Email' => $email, 'Service' => field('service'), 'Area' => field('area'),
    'Address or ZIP' => field('address'), 'Property' => field('property'), 'Preferred date' => field('date', 20), 'Time' => field('time', 40),
    'Texts allowed' => field('sms') ? 'Yes' : 'No', 'Message' => field('message', 4000)];
$type = field('form') === 'estimate' ? 'Free estimate request' : 'Website message';
$body = "$type\r\n\r\n";
foreach ($rows as $k => $v) if ($v !== '') $body .= "$k: $v\r\n";

$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/heic' => 'heic', 'image/heif' => 'heif'];
$parts = []; $total = 0; $up = $_FILES['photos'] ?? null;
if ($up && is_array($up['name'])) {
    $fi = new finfo(FILEINFO_MIME_TYPE);
    foreach ($up['name'] as $i => $_n) {
        if ($up['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if (count($parts) >= MAX_FILES) finish(false, 'You can attach up to ' . MAX_FILES . ' photos.', 422);
        if ($up['error'][$i] !== UPLOAD_ERR_OK || $up['size'][$i] > MAX_FILE) finish(false, 'One photo is too large. Each can be up to 8 MB.', 413);
        if (!is_uploaded_file($up['tmp_name'][$i])) continue;
        $mime = $fi->file($up['tmp_name'][$i]);
        if (!isset($allowed[$mime])) finish(false, 'Only photo files can be attached.', 415);
        if (($total += $up['size'][$i]) > MAX_TOTAL) finish(false, 'Those photos are too large together. Remove a few and try again.', 413);
        $parts[] = [$mime, 'photo-' . (count($parts) + 1) . '.' . $allowed[$mime], file_get_contents($up['tmp_name'][$i])];
    }
}
$b = 'b' . bin2hex(random_bytes(12));
$headers = "From: Pro Painters website <" . FROM . ">\r\nReply-To: $email\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$b\"";
$mail = "--$b\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body));
foreach ($parts as [$mime, $fn, $data])
    $mail .= "--$b\r\nContent-Type: $mime; name=\"$fn\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$fn\"\r\n\r\n" . chunk_split(base64_encode($data));
$mail .= "--$b--";
$subject = '=?UTF-8?B?' . base64_encode("$type: $name" . ($rows['Area'] ? ", {$rows['Area']}" : '')) . '?=';
if (!@mail(TO, $subject, $mail, $headers, '-f' . FROM)) finish(false, 'We could not send your request just now.', 500);
$hits[] = time(); @file_put_contents($rl, implode(',', $hits), LOCK_EX);
finish(true);
