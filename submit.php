<?php
ini_set('display_errors', 0);
error_reporting(0);

// ============================================================
// CONFIGURATION
// ============================================================
define('TO_EMAIL',        'you@yourdomain.com');
define('FROM_EMAIL',      'noreply@yourdomain.com');
define('EMAIL_SUBJECT',   'New Contact Form Submission');
define('RECAPTCHA_SECRET','6Lf6stYsAAAAAJCxYJELxgWwsfSsPFm9qb-B95jI');
define('RECAPTCHA_MIN_SCORE', 0.5);
define('SUBMISSIONS_FILE', __DIR__ . '/submissions.json');

// ============================================================
// STEP 0: Only allow POST requests
// ============================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

header('Content-Type: application/json');

// ============================================================
// STEP 1: Honeypot check
// ============================================================
$honeypot = isset($_POST['website']) ? trim($_POST['website']) : '';
if (!empty($honeypot)) {
    echo json_encode(['success' => true, 'message' => 'Message received.']);
    exit;
}

// ============================================================
// STEP 2: Validate input
// ============================================================
$name  = isset($_POST['name'])  ? trim(strip_tags($_POST['name']))  : '';
$email = isset($_POST['email']) ? trim(strip_tags($_POST['email'])) : '';

if (empty($name)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Name is required.']);
    exit;
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Valid email is required.']);
    exit;
}

// ============================================================
// STEP 3: reCAPTCHA v3 verification
// ============================================================
$recaptcha_token = isset($_POST['recaptcha_token']) ? trim($_POST['recaptcha_token']) : '';

if (empty($recaptcha_token)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Security token missing.']);
    exit;
}

$verify_url  = 'https://www.google.com/recaptcha/api/siteverify';
$verify_data = http_build_query([
    'secret'   => RECAPTCHA_SECRET,
    'response' => $recaptcha_token,
    'remoteip' => $_SERVER['REMOTE_ADDR'],
]);

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $verify_data,
    ]
]);

$verify_result      = file_get_contents($verify_url, false, $context);
$recaptcha_response = json_decode($verify_result, true);

// Score below 0.5 = likely a bot, reject the submission
if (!$recaptcha_response['success'] || $recaptcha_response['score'] < RECAPTCHA_MIN_SCORE) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security check failed. Please try again.']);
    exit;
}

// ============================================================
// STEP 4: Send email
// ============================================================
$email_body  = "New contact form submission\n";
$email_body .= "===========================\n\n";
$email_body .= "Name:            {$name}\n";
$email_body .= "Email:           {$email}\n";
$email_body .= "Submitted:       " . date('Y-m-d H:i:s') . "\n";
$email_body .= "IP:              " . $_SERVER['REMOTE_ADDR'] . "\n";
$email_body .= "reCAPTCHA score: " . $recaptcha_response['score'] . "\n";

$headers  = "From: " . FROM_EMAIL . "\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$mail_sent = mail(TO_EMAIL, EMAIL_SUBJECT, $email_body, $headers);

// ============================================================
// STEP 5: Save to JSON backup
// ============================================================
$record = [
    'id'            => uniqid('sub_', true),
    'name'          => $name,
    'email'         => $email,
    'submitted_at'  => date('c'),
    'ip'            => $_SERVER['REMOTE_ADDR'],
    'score'         => $recaptcha_response['score'],
    'mail_sent'     => $mail_sent,
];

$submissions = [];
if (file_exists(SUBMISSIONS_FILE)) {
    $raw     = file_get_contents(SUBMISSIONS_FILE);
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $submissions = $decoded;
    }
}

$submissions[] = $record;
file_put_contents(
    SUBMISSIONS_FILE,
    json_encode($submissions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    LOCK_EX
);

// ============================================================
// STEP 6: Return response to Vue
// ============================================================
echo json_encode([
    'success' => true,
    'message' => 'Your message has been sent successfully.',
]);
