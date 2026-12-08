<?php
/**
 * QuizWiz Security, Anti-Bot, Rate Limiting & Atomic User Registration Helpers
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
    $entry = [
        'timestamp' => date('c'),
        'ip' => get_client_ip(),
        'form' => $form,
        'reason' => $reason,
        'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
        'meta' => $meta,
    ];
    $line = json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    @file_put_contents($dir . '/bot_attempts.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * File-locked per-IP sliding-window rate limiter.
 * Returns true if request is allowed, false if limit exceeded.
 */
function check_rate_limit(string $scope, int $maxRequests = 5, int $windowSeconds = 60, ?string $ipOverride = null): bool {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $path = $dir . '/rate_limits.json';
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return true; // Fail open if filesystem is temporarily unwritable
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $store = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : [];
    if (!is_array($store)) {
        $store = [];
    }

    $now = time();
    $cutoff = $now - $windowSeconds;
    $ip = $ipOverride ?? get_client_ip();
    $key = hash('sha256', $scope . '|' . $ip);

    // Prune expired buckets across store to keep file small
    foreach ($store as $k => $timestamps) {
        if (!is_array($timestamps)) {
            unset($store[$k]);
            continue;
        }
        $filtered = array_values(array_filter($timestamps, fn($ts) => is_int($ts) && $ts > $cutoff));
        if (empty($filtered)) {
            unset($store[$k]);
        } else {
            $store[$k] = $filtered;
        }
    }

    $hits = $store[$key] ?? [];
    if (count($hits) >= $maxRequests) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    $hits[] = $now;
    $store[$key] = $hits;

    $encoded = json_encode($store);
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
    $secret = defined('TURNSTILE_SECRET_KEY') ? TURNSTILE_SECRET_KEY : '';
    if ($secret === '' || (defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY === '')) {
        // Turnstile is not configured in .env; skip CAPTCHA check (honeypot + rate limit still apply)
        return true;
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

    // Reject single-label TLDs or obviously invalid TLDs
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

/**
 * Optional MySQL PDO connection (when DB_NAME is configured in .env).
 */
function get_quizwiz_db(): ?PDO {
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    $dbName = defined('DB_NAME') ? DB_NAME : '';
    $dbUser = defined('DB_USER') ? DB_USER : '';
    if ($dbName === '' || $dbUser === '') {
        return null;
    }

    $host = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
    $port = defined('DB_PORT') ? DB_PORT : '3306';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $dbUser, $pass, [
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

/**
 * Atomically register a user without SELECT-then-INSERT race conditions.
 * Returns: ['status' => 'created'|'duplicate'|'error', 'verification_token' => string, 'message' => string]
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

    // 1. Primary: MySQL PDO with UNIQUE KEY uniq_users_email (email)
    $pdo = get_quizwiz_db();
    if ($pdo !== null) {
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

    // 2. Fallback: File-locked atomic store when MySQL is not configured (e.g. local testing)
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $storePath = $dir . '/users_store.json';
    $fp = @fopen($storePath, 'c+');
    if ($fp === false || !flock($fp, LOCK_EX)) {
        if ($fp !== false) fclose($fp);
        return [
            'status' => 'error',
            'verification_token' => '',
            'message' => 'Registration store unavailable. Please try again.',
        ];
    }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $users = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : [];
    if (!is_array($users)) {
        $users = [];
    }

    // Unique key lookup inside exclusive file lock (atomic)
    if (isset($users[$email])) {
        flock($fp, LOCK_UN);
        fclose($fp);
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

    $encoded = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded) || !rewind($fp) || !ftruncate($fp, 0) || fwrite($fp, $encoded) !== strlen($encoded) || !fflush($fp)) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return [
            'status' => 'error',
            'verification_token' => '',
            'message' => 'Could not save registration. Please try again.',
        ];
    }

    flock($fp, LOCK_UN);
    fclose($fp);
    return [
        'status' => 'created',
        'verification_token' => $verificationToken,
        'message' => 'Registration created.',
    ];
}
