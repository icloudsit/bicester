<?php
declare(strict_types=1);
ini_set('display_errors', '0');

function respond(int $status, string $title, string $message, string $event = ''): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com; style-src 'self'; img-src 'self' data: https://*.google-analytics.com https://*.googletagmanager.com; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'
        . $title . ' | Bicester Windows and Doors</title><link rel="icon" href="/images/logo.png" type="image/png"><link rel="stylesheet" href="/style.css"><script src="/analytics-config.js" defer></script><script src="/track.js" defer></script></head><body'
        . ($event !== '' ? ' data-event="' . $event . '"' : '') . '><header class="site-header"><div class="wrap header-inner"><a class="brand" href="/"><img class="brand-logo" src="/images/logo.png" alt="Bicester Windows and Doors logo" width="90" height="90"><span>BICESTER<br>WINDOWS &amp; DOORS<small>WINDOWS · DOORS · GLAZING</small></span></a></div></header><main id="main" class="wrap section"><span class="kicker">ENQUIRY</span><h1>'
        . $title . '</h1>' . $message . '<p><a class="btn" href="/contact/">Return to contact</a> <a class="text-link" href="/">Back to the homepage</a></p></main></body></html>';
    exit;
}

function field(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function singleLine(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value));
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

// Honeypot: bots fill the hidden "website" field. Pretend success without sending.
if (field($data, 'website') !== '') {
    respond(200, 'Thank you', '<p>Thank you. Your enquiry has been received.</p>');
}

$values = [
    'name' => field($data, 'name'),
    'email' => field($data, 'email'),
    'phone' => field($data, 'phone'),
    'postcode' => strtoupper(field($data, 'postcode')),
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
    respond(400, 'Enquiry not sent', '<ul>' . $list . '</ul><p>None of your details have been sent. Please go back and check the form, or call <a href="tel:+447348382300">07348 382300</a>.</p>');
}

$reference = 'BWD-' . strtoupper(bin2hex(random_bytes(6)));
$submitted = gmdate('c');
$postcodeLabel = $values['postcode'] !== '' ? $values['postcode'] : 'No postcode';

// Subject format: [Bicester Quote] {Service} - {Postcode} - {Name}
$subjectPlain = '[Bicester Quote] ' . singleLine($values['project']) . ' - ' . singleLine($postcodeLabel) . ' - ' . singleLine($values['name']);
$subjectPlain = function_exists('mb_substr') ? mb_substr($subjectPlain, 0, 180, 'UTF-8') : substr($subjectPlain, 0, 180);
$subject = function_exists('mb_encode_mimeheader')
    ? mb_encode_mimeheader($subjectPlain, 'UTF-8', 'B', "\r\n")
    : $subjectPlain;

$message = "New website enquiry\n\n"
    . "Reference: {$reference}\n"
    . "Submitted: {$submitted}\n\n"
    . "Name: {$values['name']}\n"
    . "Email: {$values['email']}\n"
    . "Phone: {$values['phone']}\n"
    . "Postcode: {$postcodeLabel}\n"
    . "Service: {$values['project']}\n\n"
    . "Message:\n{$values['message']}\n\n"
    . "--\n"
    . "Sent from https://bicesterwindowsanddoors.co.uk/contact/\n";

$to = 'info@bicesterwindowsanddoors.co.uk';
$from = 'info@bicesterwindowsanddoors.co.uk';
$headers = [
    'From: Bicester Windows and Doors <' . $from . '>',
    'Reply-To: ' . singleLine($values['name']) . ' <' . $values['email'] . '>',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Enquiry-Reference: ' . $reference,
];

$sent = @mail($to, $subject, $message, implode("\r\n", $headers), '-f' . $from);
if (!$sent) {
    error_log('Enquiry mail failed: ' . $reference);
    respond(502, 'Enquiry not sent', '<p>Sorry, your enquiry could not be emailed just now. Please call <a href="tel:+447348382300">07348 382300</a>, message us on <a href="https://wa.me/447348382300" rel="noopener noreferrer">WhatsApp</a> or email <a href="mailto:info@bicesterwindowsanddoors.co.uk">info@bicesterwindowsanddoors.co.uk</a>.</p>');
}

respond(200, 'Thank you — your enquiry is on its way', '<p><strong>Reference: <code>' . $reference . '</code></strong></p>'
    . '<p>Thanks ' . htmlspecialchars(singleLine($values['name']), ENT_QUOTES, 'UTF-8') . '. Your enquiry about <strong>' . htmlspecialchars(singleLine($values['project']), ENT_QUOTES, 'UTF-8') . '</strong> has been sent to our Bicester team at info@bicesterwindowsanddoors.co.uk.</p>'
    . '<h2>What happens next</h2><ul><li>We aim to reply within one working day.</li><li>We will arrange a free home survey at a time that suits you.</li><li>You will receive a fixed, itemised written quote with no obligation.</li></ul>'
    . '<p>Need to speak sooner? Call <a href="tel:+447348382300">07348 382300</a> or message us on <a href="https://wa.me/447348382300" rel="noopener noreferrer">WhatsApp</a>.</p>', 'generate_lead');
