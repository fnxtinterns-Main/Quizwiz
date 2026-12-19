<?php
$current_page = 'login';
$page_title = 'Forgot Password | QuizWiz';
$page_desc = 'Reset your QuizWiz student account password.';

require_once __DIR__ . '/includes/header.php';

$error_message = '';
$info_message = '';
$reset_token = trim((string)($_GET['token'] ?? ($_POST['reset_token'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete_reset') {
    $guard = guard_public_form('forgot_password', $_POST, 5);
    if ($guard !== null) {
        if ($guard['status'] === 'bot_silent') {
            $info_message = 'Password updated.';
        } else {
            http_response_code($guard['http']);
            $error_message = $guard['message'];
        }
    } else {
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        if (strlen($newPassword) < 6) {
            $error_message = 'Password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $error_message = 'Passwords do not match.';
        } elseif (complete_quizwiz_password_reset($reset_token, $newPassword)) {
            $info_message = 'Your password has been updated. You can now log in.';
            $reset_token = '';
        } else {
            $error_message = 'This reset link is invalid or has expired. Please request a new one.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot_password') {
    $guard = guard_public_form('forgot_password', $_POST, 3);
    if ($guard !== null) {
        if ($guard['status'] === 'bot_silent') {
            $info_message = 'If that email is registered, password reset instructions have been sent.';
        } else {
            http_response_code($guard['http']);
            $error_message = $guard['message'];
        }
    } else {
        $email = normalize_email((string)($_POST['email'] ?? ''));
        if (is_disposable_or_fake_email($email)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            request_quizwiz_password_reset($email);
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
            <div style="background: #ECFDF5; border: 1.5px solid #10B981; color: #065F46; padding: 16px; border-radius: var(--radius-md); margin-bottom: 20px;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($info_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div style="background: #FEF2F2; border: 1.5px solid #EF4444; color: #991B1B; padding: 16px; border-radius: var(--radius-md); margin-bottom: 20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <?php if ($reset_token !== '' && preg_match('/\A[a-f0-9]{64}\z/i', $reset_token)): ?>
                <form action="/forgot-password" method="POST" data-lock-submit="true">
                    <input type="hidden" name="action" value="complete_reset">
                    <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($reset_token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="form_time" value="<?php echo time(); ?>">
                    <div style="position: absolute; left: -9999px; opacity: 0; height: 0; overflow: hidden;" aria-hidden="true">
                        <label for="fp_website_url">Website URL</label>
                        <input type="text" id="fp_website_url" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="new_password">New Password <span class="text-orange">*</span></label>
                        <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" placeholder="At least 6 characters" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password <span class="text-orange">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" placeholder="Re-enter password" required>
                    </div>

                    <?php if (TURNSTILE_SITE_KEY !== ''): ?>
                        <div class="form-group">
                            <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars(TURNSTILE_SITE_KEY, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;" data-loading-text="Please wait...">
                        <i class="fa-solid fa-key"></i> Update Password
                    </button>
                </form>
            <?php else: ?>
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
            <?php endif; ?>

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
