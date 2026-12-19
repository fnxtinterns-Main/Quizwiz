<?php
/**
 * QuizWiz Security, Anti-Bot, Rate Limiting, Auth & Atomic Registration Helpers
 */

function normalize_email(string $email): string {
    return strtolower(trim($email));
}

function get_client_ip(): string {
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? ''
    ];
    foreach ($candidates as $raw) {
        if ($raw === '') continue;
        $first = trim(explode(',', $raw)[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return '0.0.0.0';
}

function log_bot_attempt(string $form, string $reason, array $meta = []): void {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $logPath = $dir . '/bot_attempts.log';
    if (file_exists($logPath) && @filesize($logPath) > 5 * 1024 * 1024) {
        @rename($logPath, $dir . '/bot_attempts.log.1');
    }
    $entry = [
        'timestamp' => date('c'),
        'ip' => get_client_ip(),
        'form' => $form,
        'reason' => $reason,
        'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
        'meta' => $meta,
    ];
    $line = json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    @file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Per-IP sharded file-locked sliding-window rate limiter (avoids global lock contention).
 * Returns true if allowed, false if limit exceeded.
 */
function check_rate_limit(string $scope, int $maxRequests = 5, int $windowSeconds = 60, ?string $ipOverride = null): bool {
    $dir = __DIR__ . '/../data/rate_limits';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $ip = $ipOverride ?? get_client_ip();
    $bucket = hash('sha256', $scope . '|' . $ip);
    $path = $dir . '/' . $bucket . '.json';

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return true;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $hits = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : [];
    if (!is_array($hits)) {
        $hits = [];
    }

    $now = time();
    $cutoff = $now - $windowSeconds;
    $hits = array_values(array_filter($hits, fn($ts) => is_int($ts) && $ts > $cutoff));

    if (count($hits) >= $maxRequests) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    $hits[] = $now;
    $encoded = json_encode($hits);
    if (is_string($encoded)) {
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, $encoded);
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

/**
 * Verify Cloudflare Turnstile token server-side.
 */
function verify_turnstile_token(string $token, string $ip = ''): bool {
    $siteKey = defined('TURNSTILE_SITE_KEY') ? TURNSTILE_SITE_KEY : '';
    $secret = defined('TURNSTILE_SECRET_KEY') ? TURNSTILE_SECRET_KEY : '';

    if ($siteKey === '' && $secret === '') {
        if (!defined('APP_ENV') || APP_ENV !== 'local') {
            error_log('QuizWiz Turnstile keys missing in .env; skipping verification until configured.');
        }
        return true;
    }

    if ($secret === '') {
        error_log('QuizWiz TURNSTILE_SECRET_KEY is missing while TURNSTILE_SITE_KEY is set.');
        return false;
    }

    $token = trim($token);
    if ($token === '') {
        return false;
    }

    $payload = http_build_query([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => $ip !== '' ? $ip : get_client_ip(),
    ]);

    if (function_exists('curl_init')) {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 5,
            ],
        ]);
        $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
    }

    if (!is_string($res) || $res === '') {
        return false;
    }
    $decoded = json_decode($res, true);
    return is_array($decoded) && !empty($decoded['success']);
}

/**
 * Shared anti-bot guard for all public forms.
 * Returns null if checks pass, or ['status' => 'bot_silent'|'error', 'http' => int, 'code' => string, 'message' => string].
 */
function guard_public_form(string $formName, array $input, int $maxPerMinute = 5): ?array {
    $emailForLog = normalize_email((string)($input['email'] ?? ''));

    $honeypot = trim((string)($input['website_url'] ?? ''));
    if ($honeypot !== '') {
        log_bot_attempt($formName, 'honeypot_filled', ['email' => $emailForLog]);
        return [
            'status' => 'bot_silent',
            'http' => 200,
            'code' => 'OK',
            'message' => 'Thank you! Your submission has been received.',
        ];
    }

    $formTime = (int)($input['form_time'] ?? 0);
    if ($formTime > 0 && (time() - $formTime) < 2) {
        log_bot_attempt($formName, 'submitted_too_fast', ['email' => $emailForLog]);
        return [
            'status' => 'error',
            'http' => 422,
            'code' => 'TOO_FAST',
            'message' => 'Please wait a couple of seconds and submit again.',
        ];
    }

    if (!check_rate_limit($formName, $maxPerMinute, 60)) {
        log_bot_attempt($formName, 'rate_limit_exceeded', ['email' => $emailForLog]);
        return [
            'status' => 'error',
            'http' => 429,
            'code' => 'RATE_LIMITED',
            'message' => 'Too many requests. Please wait a minute and try again.',
        ];
    }

    $turnstileToken = (string)($input['cf-turnstile-response'] ?? ($input['turnstile_token'] ?? ''));
    if (!verify_turnstile_token($turnstileToken)) {
        log_bot_attempt($formName, 'turnstile_failed', ['email' => $emailForLog]);
        return [
            'status' => 'error',
            'http' => 400,
            'code' => 'CAPTCHA_FAILED',
            'message' => 'Security verification failed. Please complete the CAPTCHA and try again.',
        ];
    }

    return null;
}

/**
 * Reject disposable, temporary, or obviously fake email domains.
 */
function is_disposable_or_fake_email(string $email): bool {
    $email = normalize_email($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return true;
    }
    [$local, $domain] = $parts;

    if ($local === '' || $domain === '' || strpos($domain, '.') === false) {
        return true;
    }

    $blockedDomains = [
        'example.com', 'example.org', 'example.net', 'test.com', 'fake.com',
        'invalid.com', 'localhost', 'mailinator.com', 'guerrillamail.com',
        'guerrillamailblock.com', '10minutemail.com', 'temp-mail.org', 'tempmail.com',
        'tempmailo.com', 'yopmail.com', 'throwawaymail.com', 'trashmail.com',
        'getnada.com', 'dispostable.com', 'sharklasers.com', 'maildrop.cc',
        'mohmal.com', 'emailondeck.com', 'mintemail.com', 'fakemailgenerator.com',
        'spamgourmet.com', 'mytemp.email', 'burnermail.io', 'tempail.com'
    ];
    if (in_array($domain, $blockedDomains, true)) {
        return true;
    }

    $tld = substr($domain, strrpos($domain, '.') + 1);
    if (strlen($tld) < 2 || in_array($tld, ['test', 'invalid', 'local', 'localhost', 'example'], true)) {
        return true;
    }

    return false;
}

/**
 * Detect Telegram links, URL shorteners, or HTTP(S)/www URLs in contact messages.
 */
function contains_spam_url(string $text): bool {
    $patterns = [
        '/\bhttps?:\/\//i',
        '/\bwww\./i',
        '/\bt\.me\b/i',
        '/\btelegram\.(me|org|dog)\b/i',
        '/\b(bit\.ly|tinyurl\.com|t\.co|goo\.gl|rb\.gy|cutt\.ly|is\.gd|shorturl\.at)\b/i',
        '/@[a-z0-9_]{4,}\b.*telegram/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text)) {
            return true;
        }
    }
    return false;
}

function is_mysql_configured(): bool {
    return (defined('DB_NAME') && DB_NAME !== '' && defined('DB_USER') && DB_USER !== '');
}

/**
 * MySQL PDO connection (when DB_NAME is configured in .env).
 */
function get_quizwiz_db(): ?PDO {
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    if (!is_mysql_configured()) {
        return null;
    }

    $host = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
    $port = defined('DB_PORT') ? DB_PORT : '3306';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, DB_USER, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        error_log('QuizWiz DB connection failed: ' . $e->getMessage());
        return null;
    }
}

function with_local_users_store(callable $fn) {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $storePath = $dir . '/users_store.json';
    $fp = @fopen($storePath, 'c+');
    if ($fp === false || !flock($fp, LOCK_EX)) {
        if ($fp !== false) fclose($fp);
        return null;
    }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $users = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : [];
    if (!is_array($users)) {
        $users = [];
    }

    $modified = false;
    $result = $fn($users, $modified);

    if ($modified) {
        $encoded = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (is_string($encoded) && rewind($fp) && ftruncate($fp, 0)) {
            fwrite($fp, $encoded);
            fflush($fp);
        }
    }

    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

/**
 * Atomically register a user without SELECT-then-INSERT race conditions.
 * Never falls back to JSON if DB_NAME is configured (prevents split-brain accounts).
 */
function register_quizwiz_user(array $data): array {
    $email = normalize_email((string)($data['email'] ?? ''));
    $name = trim((string)($data['name'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $school = trim((string)($data['school'] ?? ''));
    $class = trim((string)($data['class'] ?? ''));
    $group = trim((string)($data['group'] ?? ''));
    $passwordHash = $data['password_hash'] ?? null;
    $verificationToken = bin2hex(random_bytes(32));
    $ip = get_client_ip();

    if (is_mysql_configured()) {
        $pdo = get_quizwiz_db();
        if ($pdo === null) {
            return [
                'status' => 'error',
                'verification_token' => '',
                'message' => 'Registration database is temporarily unavailable. Please try again shortly.',
            ];
        }
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, phone, school, student_class, competition_group, verification_token, created_ip)
                 VALUES (:name, :email, :password_hash, :phone, :school, :student_class, :competition_group, :verification_token, :created_ip)'
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password_hash' => $passwordHash,
                ':phone' => $phone,
                ':school' => $school,
                ':student_class' => $class,
                ':competition_group' => $group,
                ':verification_token' => $verificationToken,
                ':created_ip' => $ip,
            ]);
            return [
                'status' => 'created',
                'verification_token' => $verificationToken,
                'message' => 'Registration created.',
            ];
        } catch (PDOException $e) {
            $sqlState = $e->getCode();
            $driverCode = $e->errorInfo[1] ?? null;
            if ($sqlState === '23000' || $driverCode === 1062) {
                return [
                    'status' => 'duplicate',
                    'verification_token' => '',
                    'message' => 'This email is already registered. Please log in.',
                ];
            }
            error_log('QuizWiz register_quizwiz_user DB error: ' . $e->getMessage());
            return [
                'status' => 'error',
                'verification_token' => '',
                'message' => 'Registration could not be completed. Please try again.',
            ];
        }
    }

    // Local-only unconfigured DB fallback (when DB_NAME is empty)
    $res = with_local_users_store(function(array &$users, bool &$modified) use ($email, $name, $passwordHash, $phone, $school, $class, $group, $verificationToken, $ip) {
        if (isset($users[$email])) {
            return [
                'status' => 'duplicate',
                'verification_token' => '',
                'message' => 'This email is already registered. Please log in.',
            ];
        }
        $users[$email] = [
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'phone' => $phone,
            'school' => $school,
            'student_class' => $class,
            'competition_group' => $group,
            'verification_token' => $verificationToken,
            'email_verified_at' => null,
            'created_ip' => $ip,
            'created_at' => date('c'),
        ];
        $modified = true;
        return [
            'status' => 'created',
            'verification_token' => $verificationToken,
            'message' => 'Registration created.',
        ];
    });

    return is_array($res) ? $res : [
        'status' => 'error',
        'verification_token' => '',
        'message' => 'Registration store unavailable. Please try again.',
    ];
}

/**
 * Shared registration workflow used by both /enroll and /api/register.
 */
function process_quizwiz_registration(array $input, bool $requireConsent = true): array {
    $guard = guard_public_form('register', $input, 5);
    if ($guard !== null) {
        return [
            'ok' => ($guard['status'] === 'bot_silent'),
            'http' => $guard['http'],
            'code' => $guard['code'],
            'message' => $guard['message'],
            'silent_bot' => ($guard['status'] === 'bot_silent'),
        ];
    }

    $name = trim((string)($input['student_name'] ?? ($input['name'] ?? '')));
    $email = normalize_email((string)($input['email'] ?? ''));
    $emailConfirmation = normalize_email((string)($input['email_confirmation'] ?? $email));
    $phone = trim((string)($input['phone'] ?? ''));
    $school = trim((string)($input['school'] ?? ''));
    $class = trim((string)($input['student_class'] ?? ($input['class'] ?? '')));
    $group = trim((string)($input['competition_group'] ?? ($input['group'] ?? '')));
    $password = (string)($input['password'] ?? '');
    $consent = (string)($input['dpdp_parental_consent'] ?? '');

    if ($name === '' || $email === '' || $phone === '' || $school === '' || $class === '' || $group === '') {
        return ['ok' => false, 'http' => 422, 'code' => 'MISSING_FIELDS', 'message' => 'Please fill in all mandatory fields before submitting.'];
    }
    if ($requireConsent && $consent !== '1') {
        return ['ok' => false, 'http' => 422, 'code' => 'CONSENT_REQUIRED', 'message' => 'Please confirm the DPDP Act 2023 parental/guardian consent checkbox before submitting.'];
    }
    if (is_disposable_or_fake_email($email)) {
        log_bot_attempt('register', 'invalid_or_disposable_email', ['email' => $email]);
        return ['ok' => false, 'http' => 422, 'code' => 'INVALID_EMAIL', 'message' => 'Please use a valid personal or school email address.'];
    }
    if ($email !== $emailConfirmation) {
        return ['ok' => false, 'http' => 422, 'code' => 'EMAIL_MISMATCH', 'message' => 'The email addresses do not match. Please confirm your email address.'];
    }
    if ($password !== '' && strlen($password) < 6) {
        return ['ok' => false, 'http' => 422, 'code' => 'WEAK_PASSWORD', 'message' => 'Password must be at least 6 characters long.'];
    }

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
        return [
            'ok' => false,
            'http' => 409,
            'code' => 'EMAIL_EXISTS',
            'message' => 'This email is already registered. Please log in.',
            'login_url' => '/login',
        ];
    }
    if ($regResult['status'] !== 'created') {
        return ['ok' => false, 'http' => 500, 'code' => 'SERVER_ERROR', 'message' => $regResult['message']];
    }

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
    $message = "Thank you, {$name}! Your enrollment for {$group} has been successfully recorded. ";
    $message .= $confirmationSent
        ? "Please check {$email} to verify your email."
        : "Your account is saved, but we could not send the verification email right now. Please contact " . EMAIL_SUPPORT . ".";

    return [
        'ok' => true,
        'http' => 201,
        'code' => 'CREATED',
        'email_sent' => $confirmationSent,
        'message' => $message,
    ];
}

function verify_user_email_token(string $token): bool {
    $token = trim($token);
    if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        return false;
    }

    if (is_mysql_configured()) {
        $pdo = get_quizwiz_db();
        if ($pdo === null) return false;
        $stmt = $pdo->prepare('UPDATE users SET email_verified_at = NOW(), verification_token = NULL WHERE verification_token = :token LIMIT 1');
        $stmt->execute([':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    return (bool)with_local_users_store(function(array &$users, bool &$modified) use ($token) {
        foreach ($users as $email => &$u) {
            if (!empty($u['verification_token']) && hash_equals((string)$u['verification_token'], $token)) {
                $u['email_verified_at'] = date('c');
                $u['verification_token'] = null;
                $modified = true;
                return true;
            }
        }
        return false;
    });
}

function authenticate_quizwiz_user(string $email, string $password): array {
    $email = normalize_email($email);
    if ($email === '' || $password === '') {
        return ['ok' => false, 'message' => 'Please enter both your email and password.'];
    }

    $user = null;
    if (is_mysql_configured()) {
        $pdo = get_quizwiz_db();
        if ($pdo === null) {
            return ['ok' => false, 'message' => 'Login service is temporarily unavailable.'];
        }
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, competition_group, email_verified_at FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch() ?: null;
    } else {
        $user = with_local_users_store(function(array &$users) use ($email) {
            return $users[$email] ?? null;
        });
    }

    if (!$user) {
        return ['ok' => false, 'message' => 'Invalid email or password.'];
    }
    if (empty($user['password_hash'])) {
        return ['ok' => false, 'message' => 'No password is set on this account yet. Please use Forgot Password below to set one.'];
    }
    if (!password_verify($password, (string)$user['password_hash'])) {
        return ['ok' => false, 'message' => 'Invalid email or password.'];
    }

    return ['ok' => true, 'user' => $user];
}

function request_quizwiz_password_reset(string $email): void {
    $email = normalize_email($email);
    if (is_disposable_or_fake_email($email)) {
        return;
    }
    $token = bin2hex(random_bytes(32));
    $name = 'Student';
    $found = false;

    if (is_mysql_configured()) {
        $pdo = get_quizwiz_db();
        if ($pdo === null) return;
        $stmt = $pdo->prepare('SELECT name FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        if ($row) {
            $name = (string)$row['name'];
            $upd = $pdo->prepare('UPDATE users SET verification_token = :token WHERE email = :email LIMIT 1');
            $upd->execute([':token' => $token, ':email' => $email]);
            $found = true;
        }
    } else {
        $res = with_local_users_store(function(array &$users, bool &$modified) use ($email, $token) {
            if (!isset($users[$email])) return null;
            $users[$email]['verification_token'] = $token;
            $modified = true;
            return (string)($users[$email]['name'] ?? 'Student');
        });
        if (is_string($res)) {
            $name = $res;
            $found = true;
        }
    }

    if ($found) {
        $resetUrl = SITE_ORIGIN . '/forgot-password?token=' . urlencode($token);
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $html = "<h2 style='color:#1B2559;margin-top:0;'>Reset your password, {$safeName}</h2>"
            . "<p>We received a request to set or reset your QuizWiz account password.</p>"
            . "<p style='margin:20px 0;'><a href='{$resetUrl}' style='display:inline-block;background:#FF6B00;color:#FFFFFF;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:700;'>Set New Password</a></p>"
            . "<p style='font-size:13px;color:#64748B;'>If you did not request this, you can safely ignore this email.</p>";
        $text = "Reset your password, {$name}\n\nOpen this link to set a new password:\n{$resetUrl}\n\nIf you did not request this, ignore this email.";
        send_quizwiz_mail($email, 'Reset your password', $html, EMAIL_SUPPORT, 'QuizWiz', $text);
    }
}

function complete_quizwiz_password_reset(string $token, string $newPassword): bool {
    $token = trim($token);
    if (!preg_match('/\A[a-f0-9]{64}\z/i', $token) || strlen($newPassword) < 6) {
        return false;
    }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);

    if (is_mysql_configured()) {
        $pdo = get_quizwiz_db();
        if ($pdo === null) return false;
        $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash, email_verified_at = COALESCE(email_verified_at, NOW()), verification_token = NULL WHERE verification_token = :token LIMIT 1');
        $stmt->execute([':hash' => $hash, ':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    return (bool)with_local_users_store(function(array &$users, bool &$modified) use ($token, $hash) {
        foreach ($users as $email => &$u) {
            if (!empty($u['verification_token']) && hash_equals((string)$u['verification_token'], $token)) {
                $u['password_hash'] = $hash;
                if (empty($u['email_verified_at'])) {
                    $u['email_verified_at'] = date('c');
                }
                $u['verification_token'] = null;
                $modified = true;
                return true;
            }
        }
        return false;
    });
}
