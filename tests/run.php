<?php
/**
 * QuizWiz Automated Security, Registration & Auth Test Suite
 * Usage: php tests/run.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

putenv('APP_ENV=local');
$_ENV['APP_ENV'] = 'local';
$_SERVER['REMOTE_ADDR'] = '127.0.0.99';

// Force local JSON fallback during unit test run
putenv('DB_NAME=');
$_ENV['DB_NAME'] = '';

require __DIR__ . '/../includes/config.php';

$failures = 0;
$assert = function(bool $cond, string $label) use (&$failures) {
    echo ($cond ? "[PASS] " : "[FAIL] ") . $label . "\n";
    if (!$cond) $failures++;
};

$dataDir = __DIR__ . '/../data';
$backupFiles = ['users_store.json', 'leads.csv', 'bot_attempts.log'];
$backups = [];
foreach ($backupFiles as $f) {
    $p = $dataDir . '/' . $f;
    if (file_exists($p)) {
        $backups[$p] = file_get_contents($p);
    }
}

try {
    // 1. Email normalization
    $assert(normalize_email("  Aarav.Sharma@Gmail.COM \n") === 'aarav.sharma@gmail.com', 'normalize_email trims and lowercases');

    // 2. Spam URL & disposable email checks
    $assert(contains_spam_url('Join https://t.me/spamgroup') === true, 'contains_spam_url detects t.me');
    $assert(contains_spam_url('Visit http://example.com') === true, 'contains_spam_url detects http://');
    $assert(contains_spam_url('Need syllabus for Class 8 please.') === false, 'contains_spam_url allows clean text');
    $assert(is_disposable_or_fake_email('bot@mailinator.com') === true, 'blocks disposable domain mailinator.com');
    $assert(is_disposable_or_fake_email('parent@gmail.com') === false, 'allows valid gmail.com');

    // 3. Per-IP sharded rate limiter
    $scope = 'test_scope_' . bin2hex(random_bytes(4));
    $assert(check_rate_limit($scope, 3, 60, '10.0.0.2') === true, 'rate limit hit 1 allowed');
    $assert(check_rate_limit($scope, 3, 60, '10.0.0.2') === true, 'rate limit hit 2 allowed');
    $assert(check_rate_limit($scope, 3, 60, '10.0.0.2') === true, 'rate limit hit 3 allowed');
    $assert(check_rate_limit($scope, 3, 60, '10.0.0.2') === false, 'rate limit hit 4 blocked');

    // 4. Honeypot silent vs <2s explicit error
    $honeypotGuard = guard_public_form('test_guard', ['website_url' => 'http://spam.com', 'form_time' => time() - 10]);
    $assert(($honeypotGuard['status'] ?? '') === 'bot_silent', 'filled honeypot silently rejected');

    $fastGuard = guard_public_form('test_guard', ['website_url' => '', 'form_time' => time()]);
    $assert(($fastGuard['status'] ?? '') === 'error' && ($fastGuard['code'] ?? '') === 'TOO_FAST', '<2s submit returns explicit TOO_FAST error');

    // 5. Unified registration + DPDP consent + duplicate 409 + auth/reset flow
    $testEmail = 'test.student.' . bin2hex(random_bytes(4)) . '@gmail.com';
    $basePayload = [
        'action' => 'enroll_student',
        'form_time' => time() - 10,
        'student_name' => 'Aarav Test',
        'email' => '  ' . strtoupper($testEmail) . ' ',
        'email_confirmation' => $testEmail,
        'password' => 'Secret123',
        'phone' => '9876543210',
        'school' => 'DPS Ranchi',
        'student_class' => 'Class 8',
        'competition_group' => 'Group B (Class 7 to 12)',
        'dpdp_parental_consent' => '0',
    ];

    $noConsent = process_quizwiz_registration($basePayload, true);
    $assert(($noConsent['http'] ?? 0) === 422 && ($noConsent['code'] ?? '') === 'CONSENT_REQUIRED', 'registration requires DPDP consent server-side');

    $basePayload['dpdp_parental_consent'] = '1';
    $created = process_quizwiz_registration($basePayload, true);
    $assert(($created['http'] ?? 0) === 201 && !empty($created['ok']), 'new registration returns HTTP 201');

    $dup = process_quizwiz_registration($basePayload, true);
    $assert(($dup['http'] ?? 0) === 409 && ($dup['message'] ?? '') === 'This email is already registered. Please log in.', 'duplicate registration returns HTTP 409');

    // 6. Auth & Password Reset
    $authOk = authenticate_quizwiz_user($testEmail, 'Secret123');
    $assert(!empty($authOk['ok']), 'authenticate_quizwiz_user succeeds with correct password');
    $authBad = authenticate_quizwiz_user($testEmail, 'WrongPass');
    $assert(empty($authBad['ok']), 'authenticate_quizwiz_user rejects wrong password');

    $store = json_decode(file_get_contents($dataDir . '/users_store.json'), true);
    $token = $store[$testEmail]['verification_token'] ?? '';
    $assert($token !== '' && verify_user_email_token($token) === true, 'verify_user_email_token marks email verified');
    $assert(verify_user_email_token($token) === false, 'verification token cannot be reused');

    request_quizwiz_password_reset($testEmail);
    $store2 = json_decode(file_get_contents($dataDir . '/users_store.json'), true);
    $resetToken = $store2[$testEmail]['verification_token'] ?? '';
    $assert($resetToken !== '' && complete_quizwiz_password_reset($resetToken, 'NewSecret123') === true, 'password reset updates password');
    $authNew = authenticate_quizwiz_user($testEmail, 'NewSecret123');
    $assert(!empty($authNew['ok']), 'login works with newly reset password');

    // 7. CSV formula injection sanitization
    record_quizwiz_lead('general_inquiry', ['name' => '=HYPERLINK("http://evil")', 'email' => $testEmail]);
    $csvContent = file_get_contents($dataDir . '/leads.csv');
    $assert(strpos($csvContent, "'=HYPERLINK") !== false, 'CSV formula prefix escaped with leading quote');

} finally {
    // Restore original data files and remove temporary rate-limit test bucket
    foreach ($backupFiles as $f) {
        $p = $dataDir . '/' . $f;
        if (isset($backups[$p])) {
            file_put_contents($p, $backups[$p]);
        } else {
            @unlink($p);
        }
    }
    if (isset($scope)) {
        @unlink($dataDir . '/rate_limits/' . hash('sha256', $scope . '|10.0.0.2') . '.json');
        @unlink($dataDir . '/rate_limits/' . hash('sha256', 'register|127.0.0.99') . '.json');
    }
}

exit($failures > 0 ? 1 : 0);
