<?php
/**
 * QuizWiz Global Configuration
 */

// 1. Lightweight .env Loader (keeps sensitive passwords outside version control)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($envKey, $envVal) = explode('=', $line, 2);
            $envKey = trim($envKey);
            $envVal = trim($envVal, " \t\n\r\0\x0B\"'");
            $_ENV[$envKey] = $envVal;
            putenv("{$envKey}={$envVal}");
        }
    }
}

// Site identity
define('SITE_NAME', 'QuizWiz');
define('SITE_TAGLINE', 'All India Online Quiz Championship for School Students');
const SITE_ORIGIN = 'https://quizwiz.co.in';
define('SITE_URL', '/');

// Contact Info (Official)
define('PHONE_DISPLAY', '+91 98015 06511');
define('PHONE_RAW', '+919801506511');
define('WHATSAPP_NUMBER', '919801506511');
define('WHATSAPP_URL', 'https://wa.me/919801506511?text=' . urlencode('Hello QuizWiz! I want to inquire about the All India Quiz Championship.'));

// Application Environment & Database (Loaded from .env)
define('APP_ENV', getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'production'));
define('DB_HOST', getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1'));
define('DB_PORT', getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306'));
define('DB_NAME', getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? ''));
define('DB_USER', getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? ''));
define('DB_PASS', getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));

// Transactional Email Service (Brevo API — Loaded securely from .env)
define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: ($_ENV['BREVO_API_KEY'] ?? ''));
define('EMAIL_FROM', getenv('EMAIL_FROM') ?: ($_ENV['EMAIL_FROM'] ?? 'noreply@quizwiz.co.in'));
define('EMAIL_FROM_NAME', getenv('EMAIL_FROM_NAME') ?: ($_ENV['EMAIL_FROM_NAME'] ?? 'QuizWiz'));

// Cloudflare Turnstile Keys (Loaded securely from .env)
define('TURNSTILE_SITE_KEY', getenv('TURNSTILE_SITE_KEY') ?: ($_ENV['TURNSTILE_SITE_KEY'] ?? ''));
define('TURNSTILE_SECRET_KEY', getenv('TURNSTILE_SECRET_KEY') ?: ($_ENV['TURNSTILE_SECRET_KEY'] ?? ''));

// Active Official Mailboxes
define('EMAIL_CONNECT', getenv('SMTP_USER_CONNECT') ?: ($_ENV['SMTP_USER_CONNECT'] ?? 'connect@quizwiz.co.in'));
define('EMAIL_SUPPORT', getenv('SMTP_USER_SUPPORT') ?: ($_ENV['SMTP_USER_SUPPORT'] ?? 'support@quizwiz.co.in'));
define('EMAIL_CONTACT', EMAIL_SUPPORT);

require_once __DIR__ . '/security.php';

define('ADDRESS_CITY', 'Ranchi, Jharkhand, India');
define('PLAYSTORE_URL', 'https://play.google.com/store/apps/details?id=co.learnol.denlh');

// Optional Analytics & Administration (Loaded from .env)
define('GA_MEASUREMENT_ID', getenv('GA_MEASUREMENT_ID') ?: ($_ENV['GA_MEASUREMENT_ID'] ?? ''));
define('ADMIN_EXPORT_KEY', getenv('ADMIN_EXPORT_KEY') ?: ($_ENV['ADMIN_EXPORT_KEY'] ?? ''));

// Social Links
$social_links = [
    'facebook' => 'https://www.facebook.com/quizwiz.in/',
    'instagram' => 'https://www.instagram.com/quizw.iz?dmpr=MTh0aDdkdXU5bzIwMA%3D%3D',
    'linkedin' => 'https://www.linkedin.com/company/quiz-wiz/',
    'whatsapp' => WHATSAPP_URL
];

// Helper to determine active navigation item
function is_active_page(string $page_name, string $current_page): string {
    return ($page_name === $current_page) ? 'active' : '';
}

// Transactional Email Dispatcher via Brevo REST API (HTML + Plain Text, no PHP mail() fallback)
function send_quizwiz_mail(string $to, string $subject, string $messageHtml, string $replyToEmail = EMAIL_SUPPORT, string $fromName = EMAIL_FROM_NAME, string $messageText = ''): bool {
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (BREVO_API_KEY === '') {
        error_log('QuizWiz email skipped: BREVO_API_KEY is not configured in .env');
        return false;
    }

    $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</title></head>'
        . '<body style="margin:0;padding:24px;background:#F8FAFC;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">'
        . '<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:12px;border:1px solid #E2E8F0;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.05);">'
        . '<div style="background:#1B2559;padding:20px;text-align:center;">'
        . '<img src="https://quizwiz.co.in/assets/images/logo.png" alt="QuizWiz Logo" style="height:36px;width:auto;display:inline-block;">'
        . '</div>'
        . '<div style="padding:28px 24px;line-height:1.6;font-size:15px;">'
        . $messageHtml
        . '</div>'
        . '<div style="background:#F1F5F9;padding:16px 24px;text-align:center;font-size:12px;color:#64748B;border-top:1px solid #E2E8F0;">'
        . 'QuizWiz — All India Quiz Championships<br>Helpline: +91 98015 06511 | Ranchi, Jharkhand, India'
        . '</div>'
        . '</div></body></html>';

    if ($messageText === '') {
        $plain = preg_replace('/<br\s*\/?>/i', "\n", $messageHtml);
        $plain = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", (string)$plain);
        $plain = html_entity_decode(strip_tags((string)$plain), ENT_QUOTES, 'UTF-8');
        $plain = trim((string)preg_replace("/\n{3,}/", "\n\n", $plain));
        $messageText = $plain . "\n\n--\nQuizWiz — All India Quiz Championships\nHelpline: +91 98015 06511 | Ranchi, Jharkhand, India";
    }

    $payload = [
        'sender' => [
            'name' => $fromName !== '' ? $fromName : EMAIL_FROM_NAME,
            'email' => EMAIL_FROM,
        ],
        'to' => [
            ['email' => $to],
        ],
        'subject' => $subject,
        'htmlContent' => $wrappedHtml,
        'textContent' => $messageText,
    ];

    if (filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
        $payload['replyTo'] = ['email' => $replyToEmail];
    }

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($jsonPayload)) {
        return false;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonPayload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . BREVO_API_KEY,
            ],
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }
        error_log("QuizWiz Brevo API error (HTTP {$httpCode}): {$curlErr} {$response}");
        return false;
    }

    error_log('QuizWiz Brevo API error: cURL extension is required.');
    return false;
}

/**
 * Send multiple transactional emails via Brevo REST API.
 */
function send_quizwiz_batch_mail(array $messages): array {
    $results = [];
    foreach ($messages as $idx => $msg) {
        $results[$idx] = send_quizwiz_mail(
            (string)($msg['to'] ?? ''),
            (string)($msg['subject'] ?? ''),
            (string)($msg['messageHtml'] ?? ''),
            (string)($msg['fromEmail'] ?? EMAIL_SUPPORT),
            (string)($msg['fromName'] ?? EMAIL_FROM_NAME),
            (string)($msg['messageText'] ?? '')
        );
    }
    return $results;
}

function claim_quizwiz_form_submission(mixed $formKey, mixed $token): string {
    if (!is_string($formKey) || !is_string($token)
        || !preg_match('/\A[a-z0-9_-]+\z/i', $formKey)
        || !preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        return 'invalid';
    }

    $claimsDir = __DIR__ . '/../data';
    if (!is_dir($claimsDir)) {
        @mkdir($claimsDir, 0755, true);
    }
    $claimsPath = $claimsDir . '/claims.json';
    $claimsFile = @fopen($claimsPath, 'c+');
    if ($claimsFile === false) {
        error_log('QuizWiz could not open the form submission claim store. Failing open to preserve lead.');
        return 'claimed';
    }

    // Serialize claims so concurrent requests using the same token cannot both send mail.
    if (!flock($claimsFile, LOCK_EX)) {
        fclose($claimsFile);
        error_log('QuizWiz could not lock the form submission claim store. Failing open to preserve lead.');
        return 'claimed';
    }

    rewind($claimsFile);
    $contents = stream_get_contents($claimsFile);
    if ($contents === false) {
        flock($claimsFile, LOCK_UN);
        fclose($claimsFile);
        error_log('QuizWiz could not read the form submission claim store. Failing open to preserve lead.');
        return 'claimed';
    }

    $claims = [];
    if (trim($contents) !== '') {
        $decodedClaims = json_decode($contents, true);
        if (!is_array($decodedClaims)) {
            // Reset corrupted JSON rather than failing the student
            $claims = [];
        } else {
            $claims = $decodedClaims;
        }
    }

    $now = time();
    foreach ($claims as $claim => $claimedAt) {
        if (!is_numeric($claimedAt) || (int)$claimedAt < $now - 30 * 24 * 60 * 60) {
            unset($claims[$claim]);
        }
    }

    $claimKey = hash('sha256', $formKey . ':' . $token);
    $result = isset($claims[$claimKey]) ? 'duplicate' : 'claimed';
    if ($result === 'claimed') {
        $claims[$claimKey] = $now;
    }

    $encodedClaims = json_encode($claims);
    $writeSucceeded = is_string($encodedClaims)
        && rewind($claimsFile)
        && ftruncate($claimsFile, 0)
        && fwrite($claimsFile, $encodedClaims) === strlen($encodedClaims)
        && fflush($claimsFile);

    flock($claimsFile, LOCK_UN);
    fclose($claimsFile);

    if (!$writeSucceeded) {
        error_log('QuizWiz could not save the form submission claim. Failing open.');
        return 'claimed';
    }

    return $result;
}

// Secure lightweight lead recorder (guarantees student registrations & inquiries are never lost)
function record_quizwiz_lead(string $type, array $data): void {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/leads.csv';
    $is_new = !file_exists($file);
    $fp = @fopen($file, 'a+');
    if ($fp) {
        flock($fp, LOCK_EX);
        $headers = [
            'timestamp', 'type', 'name', 'email', 'phone',
            'school', 'class', 'group_or_program', 'enrollment_id',
            'message_or_statement', 'past_roles', 'ip'
        ];
        if ($is_new || filesize($file) === 0) {
            fputcsv($fp, $headers);
        } else {
            rewind($fp);
            $firstLine = fgets($fp);
            if ($firstLine && strpos($firstLine, 'detail1') !== false) {
                // If the CSV only contains the legacy header line, replace it cleanly
                $secondLine = fgets($fp);
                if ($secondLine === false || trim($secondLine) === '') {
                    ftruncate($fp, 0);
                    rewind($fp);
                    fputcsv($fp, $headers);
                }
            }
            fseek($fp, 0, SEEK_END);
        }

        $sanitize = function($v) {
            $clean = trim(preg_replace('/\s+/', ' ', (string)($v ?? '')));
            if ($clean !== '' && preg_match('/^[=+\-@\t\r]/', $clean)) {
                $clean = "'" . $clean;
            }
            return $clean;
        };

        $row = [
            date('Y-m-d H:i:s'),
            $type,
            $sanitize($data['name'] ?? ''),
            $sanitize($data['email'] ?? ''),
            $sanitize($data['phone'] ?? ''),
            $sanitize($data['school'] ?? ($data['detail1'] ?? '')),
            $sanitize($data['class'] ?? ''),
            $sanitize($data['group_or_program'] ?? ''),
            $sanitize($data['enrollment_id'] ?? ''),
            $sanitize($data['message_or_statement'] ?? ($data['detail2'] ?? '')),
            $sanitize($data['past_roles'] ?? ''),
            get_client_ip()
        ];
        fputcsv($fp, $row);
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    notify_quizwiz_lead($type, $data);
}

// Instant Telegram & Google Sheets notifications (configured via .env)
function notify_quizwiz_lead(string $type, array $data): void {
    $botToken = getenv('TELEGRAM_BOT_TOKEN') ?: ($_ENV['TELEGRAM_BOT_TOKEN'] ?? '');
    $chatId   = getenv('TELEGRAM_CHAT_ID') ?: ($_ENV['TELEGRAM_CHAT_ID'] ?? '');
    $sheetsUrl = getenv('GOOGLE_SHEETS_WEBHOOK_URL') ?: ($_ENV['GOOGLE_SHEETS_WEBHOOK_URL'] ?? '');

    if ($botToken !== '' && $chatId !== '') {
        $label = match ($type) {
            'championship_enrollment' => 'New Championship Enrollment',
            'campus_ambassador'       => 'New Campus Ambassador Application',
            default                   => 'New Form Submission (' . $type . ')',
        };
        $lines = ["*{$label}*"];
        foreach (['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'school' => 'School', 'class' => 'Class', 'group_or_program' => 'Program', 'enrollment_id' => 'Enrollment ID', 'message_or_statement' => 'Message', 'past_roles' => 'Past Roles'] as $key => $title) {
            $val = trim((string)($data[$key] ?? ''));
            if ($val !== '') {
                $lines[] = "{$title}: {$val}";
            }
        }
        $payload = json_encode(['chat_id' => $chatId, 'text' => implode("\n", $lines), 'parse_mode' => 'Markdown']);
        if ($payload !== false) {
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $payload, 'timeout' => 3, 'ignore_errors' => true]]);
            @file_get_contents("https://api.telegram.org/bot{$botToken}/sendMessage", false, $ctx);
        }
    }

    if ($sheetsUrl !== '') {
        $payload = json_encode(array_merge(['timestamp' => date('Y-m-d H:i:s'), 'type' => $type], $data));
        if ($payload !== false) {
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $payload, 'timeout' => 3, 'ignore_errors' => true]]);
            @file_get_contents($sheetsUrl, false, $ctx);
        }
    }
}
