<?php
declare(strict_types=1);
ini_set('display_errors', '0');

function respond(int $status, string $title, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'
        . $title . ' | Bicester Windows and Doors</title><style>body{font:16px/1.6 system-ui,sans-serif;max-width:42rem;margin:8vh auto;padding:0 1.2rem;color:#12203b}a{color:#1743c7}code{background:#eef3fb;padding:.15rem .3rem}</style></head><body><h1>'
        . $title . '</h1>' . $message . '<p><a href="/contact/">Return to contact</a></p></body></html>';
    exit;
}

function field(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, 'Request not accepted', '<p>Use the enquiry form to submit this request.</p>');
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== $host) {
    respond(403, 'Request rejected', '<p>The enquiry was not sent.</p>');
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/x-www-form-urlencoded') !== 0) {
    respond(415, 'Unsupported request', '<p>Use the enquiry form to submit this request.</p>');
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 20000) {
    respond(413, 'Enquiry not sent', '<p>The request is too large.</p>');
}

$body = file_get_contents('php://input', false, null, 0, 20001);
if ($body === false || strlen($body) > 20000) {
    respond(413, 'Enquiry not sent', '<p>The request is too large.</p>');
}

parse_str($body, $data);

if (field($data, 'website') !== '') {
    respond(200, 'Thank you', '<p>Thank you.</p>');
}

$values = [
    'name' => field($data, 'name'),
    'email' => field($data, 'email'),
    'phone' => field($data, 'phone'),
    'postcode' => field($data, 'postcode'),
    'project' => field($data, 'project'),
    'message' => field($data, 'message'),
    'consent' => field($data, 'consent') === 'yes',
];

$errors = [];
if (strlen($values['name']) < 2 || strlen($values['name']) > 100) {
    $errors[] = 'Enter your name (2 to 100 characters).';
}
if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
    $errors[] = 'Enter a valid email address.';
}
if (!preg_match('/^[0-9+()\s-]{5,30}$/', $values['phone'])) {
    $errors[] = 'Enter a valid phone number.';
}
if (strlen($values['postcode']) > 12) {
    $errors[] = 'The postcode is too long.';
}
if (preg_match('/[\r\n]/', $values['name'] . $values['phone'] . $values['postcode'] . $values['project'])) {
    $errors[] = 'Remove line breaks from the name, phone, postcode or project fields.';
}
if ($values['project'] === '' || strlen($values['project']) > 80) {
    $errors[] = 'Choose what you need help with.';
}
if (strlen($values['message']) < 10 || strlen($values['message']) > 2000) {
    $errors[] = 'Enter a message between 10 and 2,000 characters.';
}
if (!$values['consent']) {
    $errors[] = 'Confirm that your details can be used to respond to the enquiry.';
}

if ($errors !== []) {
    $list = '';
    foreach ($errors as $error) {
        $list .= '<li>' . $error . '</li>';
    }
    respond(400, 'Enquiry not sent', '<ul>' . $list . '</ul><p>None of your details have been sent.</p>');
}

$reference = 'BWD-' . strtoupper(bin2hex(random_bytes(6)));
$submitted = gmdate('c');
$subjectText = 'Website enquiry: ' . preg_replace('/[\r\n]+/', ' ', $values['project']) . ' - ' . preg_replace('/[\r\n]+/', ' ', $values['name']);
$subject = function_exists('mb_encode_mimeheader')
    ? mb_encode_mimeheader($subjectText, 'UTF-8', 'B', "\r\n")
    : $subjectText;

$message = "New website enquiry\n\n"
    . "Reference: {$reference}\n"
    . "Submitted: {$submitted}\n\n"
    . "Name: {$values['name']}\n"
    . "Email: {$values['email']}\n"
    . "Phone: {$values['phone']}\n"
    . "Postcode: " . ($values['postcode'] !== '' ? $values['postcode'] : 'Not supplied') . "\n"
    . "Project: {$values['project']}\n\n"
    . "Message:\n{$values['message']}\n";

$to = 'info@bicesterwindowsanddoors.co.uk';
$from = 'info@bicesterwindowsanddoors.co.uk';
$headers = [
    'From: Bicester Windows and Doors <' . $from . '>',
    'Reply-To: ' . $values['email'],
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Enquiry-Reference: ' . $reference,
];

$sent = @mail($to, $subject, $message, implode("\r\n", $headers), '-f' . $from);
if (!$sent) {
    error_log('Enquiry mail failed');
    respond(502, 'Enquiry not sent', '<p>Your enquiry could not be emailed. Please call <a href="tel:+447348382300">07348 382300</a> or email <a href="mailto:info@bicesterwindowsanddoors.co.uk">info@bicesterwindowsanddoors.co.uk</a>.</p>');
}

respond(200, 'Enquiry sent', '<p>Reference: <code>' . $reference . '</code></p><p>Your enquiry has been sent to Bicester Windows and Doors.</p><p>If you do not receive a reply, call <a href="tel:+447348382300">07348 382300</a> or email <a href="mailto:info@bicesterwindowsanddoors.co.uk">info@bicesterwindowsanddoors.co.uk</a>.</p>');
