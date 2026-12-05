<?php
$current_page = 'login';
$page_title = 'Student Login | QuizWiz';
$page_desc = 'Log in to your QuizWiz student account.';

require_once __DIR__ . '/includes/header.php';

$error_message = '';
$info_message = '';

if (isset($_GET['verified']) && $_GET['verified'] === '1') {
    $info_message = 'Your email verification link was received. You can now log in below.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'student_login') {
    $honeypot = trim((string)($_POST['website_url'] ?? ''));
    $formTime = (int)($_POST['form_time'] ?? 0);
    if ($honeypot !== '' || ($formTime > 0 && (time() - $formTime) < 2)) {
        log_bot_attempt('login', $honeypot !== '' ? 'honeypot_filled' : 'submitted_too_fast');
        $info_message = 'Login request processed.';
    } elseif (!check_rate_limit('login', 5, 60)) {
        log_bot_attempt('login', 'rate_limit_exceeded');
        http_response_code(429);
        $error_message = 'Too many login attempts. Please wait a minute and try again.';
    } elseif (!verify_turnstile_token((string)($_POST['cf-turnstile-response'] ?? ''))) {
        log_bot_attempt('login', 'turnstile_failed');
        $error_message = 'Security verification failed. Please complete the CAPTCHA and try again.';
    } else {
        $email = normalize_email((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            $info_message = 'If your account is active, please check your registered email or WhatsApp for your championship access details.';
        }
    }
}
?>

<section style="background: linear-gradient(135deg, var(--primary) 0%, #10163A 100%); padding: 56px 0; color: #FFFFFF;">
    <div class="container text-center">
        <div class="section-eyebrow" style="background: rgba(255,255,255,0.1); color: #FFA366; border-color: rgba(255,255,255,0.2);">
            Student Portal
        </div>
        <h1 style="color: #FFFFFF; margin-bottom: 12px;">Student Login</h1>
        <p style="color: #CBD5E1; max-width: 560px; margin: 0 auto;">
            Access your QuizWiz All India Quiz Championship registration and practice schedule.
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
            <form action="/login" method="POST" data-lock-submit="true">
                <input type="hidden" name="action" value="student_login">
                <input type="hidden" name="form_time" value="<?php echo time(); ?>">
                <div style="position: absolute; left: -9999px; opacity: 0; height: 0; overflow: hidden;" aria-hidden="true">
                    <label for="login_website_url">Website URL</label>
                    <input type="text" id="login_website_url" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_email">Registered Email <span class="text-orange">*</span></label>
                    <input type="email" id="login_email" name="email" class="form-control" placeholder="student@example.com" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_password">Password</label>
                    <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter your password">
                </div>

                <?php if (TURNSTILE_SITE_KEY !== ''): ?>
                    <div class="form-group">
                        <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars(TURNSTILE_SITE_KEY, ENT_QUOTES, 'UTF-8'); ?>"></div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;" data-loading-text="Please wait...">
                    <i class="fa-solid fa-right-to-bracket"></i> Log In
                </button>
            </form>

            <div style="margin-top: 18px; display: flex; justify-content: space-between; font-size: 0.9rem;">
                <a href="/forgot-password" style="color: var(--primary); font-weight: 600;">Forgot Password?</a>
                <a href="/enroll" style="color: var(--secondary); font-weight: 600;">New Student? Register</a>
            </div>
        </div>
    </div>
</section>

<?php if (TURNSTILE_SITE_KEY !== ''): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
