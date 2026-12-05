<?php
$current_page = 'login';
$page_title = 'Forgot Password | QuizWiz';
$page_desc = 'Reset your QuizWiz student account password.';

require_once __DIR__ . '/includes/header.php';

$error_message = '';
$info_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot_password') {
    $honeypot = trim((string)($_POST['website_url'] ?? ''));
    $formTime = (int)($_POST['form_time'] ?? 0);
    if ($honeypot !== '' || ($formTime > 0 && (time() - $formTime) < 2)) {
        log_bot_attempt('forgot_password', $honeypot !== '' ? 'honeypot_filled' : 'submitted_too_fast');
        $info_message = 'If that email is registered, reset instructions will be sent.';
    } elseif (!check_rate_limit('forgot_password', 3, 60)) {
        log_bot_attempt('forgot_password', 'rate_limit_exceeded');
        http_response_code(429);
        $error_message = 'Too many requests. Please wait a minute and try again.';
    } elseif (!verify_turnstile_token((string)($_POST['cf-turnstile-response'] ?? ''))) {
        log_bot_attempt('forgot_password', 'turnstile_failed');
        $error_message = 'Security verification failed. Please complete the CAPTCHA and try again.';
    } else {
        $email = normalize_email((string)($_POST['email'] ?? ''));
        if (is_disposable_or_fake_email($email)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            $info_message = 'If that email is registered, password reset instructions have been sent.';
        }
    }
}
?>

<section style="background: linear-gradient(135deg, var(--primary) 0%, #10163A 100%); padding: 56px 0; color: #FFFFFF;">
    <div class="container text-center">
        <div class="section-eyebrow" style="background: rgba(255,255,255,0.1); color: #FFA366; border-color: rgba(255,255,255,0.2);">
            Account Recovery
        </div>
        <h1 style="color: #FFFFFF; margin-bottom: 12px;">Forgot Password</h1>
        <p style="color: #CBD5E1; max-width: 560px; margin: 0 auto;">
            Enter your registered email address to receive password reset instructions.
        </p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width: 520px;">
        <?php if ($info_message): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($info_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error" style="margin-bottom: 20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form action="/forgot-password" method="POST" data-lock-submit="true">
                <input type="hidden" name="action" value="forgot_password">
                <input type="hidden" name="form_time" value="<?php echo time(); ?>">
                <div style="position: absolute; left: -9999px; opacity: 0; height: 0; overflow: hidden;" aria-hidden="true">
                    <label for="fp_website_url">Website URL</label>
                    <input type="text" id="fp_website_url" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label class="form-label" for="fp_email">Registered Email <span class="text-orange">*</span></label>
                    <input type="email" id="fp_email" name="email" class="form-control" placeholder="student@example.com" required>
                </div>

                <?php if (TURNSTILE_SITE_KEY !== ''): ?>
                    <div class="form-group">
                        <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars(TURNSTILE_SITE_KEY, ENT_QUOTES, 'UTF-8'); ?>"></div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;" data-loading-text="Please wait...">
                    <i class="fa-solid fa-envelope"></i> Send Reset Link
                </button>
            </form>

            <div style="margin-top: 18px; text-align: center; font-size: 0.9rem;">
                <a href="/login" style="color: var(--primary); font-weight: 600;">Back to Login</a>
            </div>
        </div>
    </div>
</section>

<?php if (TURNSTILE_SITE_KEY !== ''): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
