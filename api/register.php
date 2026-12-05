<?php
/**
 * Shared User Registration API Endpoint (Website + Mobile App)
 * Enforces: Honeypot, Rate Limiting, Turnstile, Email Normalization,
 * Disposable Domain Blocking, Atomic INSERT (HTTP 409 on duplicate), and Brevo Email.
 */

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input = [];
if (is_string($rawBody) && trim($rawBody) !== '' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
} else {
    $input = $_POST;
}

// 1. Honeypot & velocity check (silent reject for bots)
$honeypot = trim((string)($input['website_url'] ?? ''));
$formTime = (int)($input['form_time'] ?? 0);
if ($honeypot !== '' || ($formTime > 0 && (time() - $formTime) < 2)) {
    log_bot_attempt('api_register', $honeypot !== '' ? 'honeypot_filled' : 'submitted_too_fast', [
        'email' => (string)($input['email'] ?? ''),
    ]);
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'message' => 'Thank you! Your registration has been received.',
    ]);
    exit;
}

// 2. Per-IP Rate Limiting (max 5 requests per minute)
if (!check_rate_limit('register', 5, 60)) {
    log_bot_attempt('api_register', 'rate_limit_exceeded');
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'code' => 'RATE_LIMITED',
        'message' => 'Too many registration attempts. Please wait a minute and try again.',
    ]);
    exit;
}

// 3. Cloudflare Turnstile verification
$turnstileToken = (string)($input['cf-turnstile-response'] ?? ($input['turnstile_token'] ?? ''));
if (!verify_turnstile_token($turnstileToken)) {
    log_bot_attempt('api_register', 'turnstile_failed', [
        'email' => (string)($input['email'] ?? ''),
    ]);
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'code' => 'CAPTCHA_FAILED',
        'message' => 'Security verification failed. Please complete the CAPTCHA and try again.',
    ]);
    exit;
}

// 4. Normalize and validate inputs
$name = trim((string)($input['student_name'] ?? ($input['name'] ?? '')));
$email = normalize_email((string)($input['email'] ?? ''));
$emailConfirmation = normalize_email((string)($input['email_confirmation'] ?? $email));
$phone = trim((string)($input['phone'] ?? ''));
$school = trim((string)($input['school'] ?? ''));
$class = trim((string)($input['student_class'] ?? ($input['class'] ?? '')));
$group = trim((string)($input['competition_group'] ?? ($input['group'] ?? '')));
$password = (string)($input['password'] ?? '');

if ($name === '' || $email === '' || $phone === '' || $school === '' || $class === '' || $group === '') {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'code' => 'MISSING_FIELDS',
        'message' => 'Please fill in all mandatory fields before submitting.',
    ]);
    exit;
}

if (is_disposable_or_fake_email($email)) {
    log_bot_attempt('api_register', 'invalid_or_disposable_email', ['email' => $email]);
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'code' => 'INVALID_EMAIL',
        'message' => 'Please use a valid personal or school email address.',
    ]);
    exit;
}

if ($email !== $emailConfirmation) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'code' => 'EMAIL_MISMATCH',
        'message' => 'The email addresses do not match. Please confirm your email address.',
    ]);
    exit;
}

// 5. Atomic INSERT (UNIQUE constraint on email prevents race conditions)
$passwordHash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null;
$regResult = register_quizwiz_user([
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'school' => $school,
    'class' => $class,
    'group' => $group,
    'password_hash' => $passwordHash,
]);

if ($regResult['status'] === 'duplicate') {
    http_response_code(409);
    echo json_encode([
        'ok' => false,
        'code' => 'EMAIL_EXISTS',
        'message' => 'This email is already registered. Please log in.',
        'login_url' => '/login',
    ]);
    exit;
}

if ($regResult['status'] !== 'created') {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'code' => 'SERVER_ERROR',
        'message' => $regResult['message'],
    ]);
    exit;
}

// 6. Record lead & dispatch emails only after CAPTCHA + atomic INSERT succeed
record_quizwiz_lead('championship_enrollment', [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'school' => $school,
    'class' => $class,
    'group_or_program' => $group,
]);

$safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$safeGroup = htmlspecialchars($group, ENT_QUOTES, 'UTF-8');
$safeSchool = htmlspecialchars($school, ENT_QUOTES, 'UTF-8');
$safePhone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$verifyUrl = SITE_ORIGIN . '/login?verified=1&token=' . urlencode($regResult['verification_token']);

$internalMsg = "<h3 style='color:#1B2559;'>New Student Championship Enrollment</h3>"
    . "<p><strong>Student Name:</strong> {$safeName}</p>"
    . "<p><strong>Class:</strong> " . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . "</p>"
    . "<p><strong>Competition Group:</strong> {$safeGroup}</p>"
    . "<p><strong>School / Institution:</strong> {$safeSchool}</p>"
    . "<p><strong>WhatsApp Phone:</strong> {$safePhone}</p>"
    . "<p><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>"
    . "<p style='font-size:12px;color:#64748B;'>Submitted via quizwiz.co.in on " . date('d M Y, h:i A') . "</p>";

$studentMsg = "<h2 style='color:#1B2559;margin-top:0;'>Verify your email, {$safeName}</h2>"
    . "<p>Thank you for registering for the All India Quiz Championships ({$safeGroup}) from {$safeSchool}.</p>"
    . "<p>Please confirm your email address by opening the link below:</p>"
    . "<p style='margin:20px 0;'><a href='{$verifyUrl}' style='display:inline-block;background:#FF6B00;color:#FFFFFF;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:700;'>Verify Email Address</a></p>"
    . "<p style='font-size:13px;color:#64748B;'>If the button does not work, copy and paste this link: {$verifyUrl}</p>"
    . "<p>Warm regards,<br><strong>QuizWiz Support Team</strong></p>";

$studentText = "Verify your email, {$name}\n\n"
    . "Thank you for registering for the All India Quiz Championships ({$group}) from {$school}.\n\n"
    . "Please confirm your email address by visiting:\n{$verifyUrl}\n\n"
    . "Warm regards,\nQuizWiz Support Team";

$mailResults = send_quizwiz_batch_mail([
    [
        'to' => EMAIL_SUPPORT,
        'subject' => "New Championship Enrollment: {$name} ({$group})",
        'messageHtml' => $internalMsg,
        'fromEmail' => EMAIL_SUPPORT,
        'fromName' => 'QuizWiz Enrollments',
    ],
    [
        'to' => $email,
        'subject' => 'Verify your email',
        'messageHtml' => $studentMsg,
        'messageText' => $studentText,
        'fromEmail' => EMAIL_SUPPORT,
        'fromName' => 'QuizWiz',
    ],
]);

$confirmationSent = !empty($mailResults[1]);
$message = "Thank you, {$safeName}! Your enrollment for {$safeGroup} has been successfully recorded. ";
$message .= $confirmationSent
    ? "Please check {$email} to verify your email."
    : "Your account is saved, but we could not send the verification email right now. Please contact " . EMAIL_SUPPORT . ".";

http_response_code(201);
echo json_encode([
    'ok' => true,
    'code' => 'CREATED',
    'email_sent' => $confirmationSent,
    'message' => $message,
]);
