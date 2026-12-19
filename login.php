<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/config.php';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    unset($_SESSION['quizwiz_user']);
    header('Location: /login');
    exit;
}

$current_page = 'login';
$page_title = 'Student Login | QuizWiz';
$page_desc = 'Log in to your QuizWiz student account.';

$error_message = '';
$info_message = '';

if (!empty($_GET['token'])) {
    if (verify_user_email_token((string)$_GET['token'])) {
        $info_message = 'Your email has been verified! You can now log in below.';
    } else {
        $error_message = 'This verification link is invalid or has already been used.';
    }
} elseif (isset($_GET['verified']) && $_GET['verified'] === '1') {
    $info_message = 'Your email verification link was received. You can now log in below.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'student_login') {
    $guard = guard_public_form('login', $_POST, 5);
    if ($guard !== null) {
        if ($guard['status'] === 'bot_silent') {
            $info_message = $guard['message'];
        } else {
            http_response_code($guard['http']);
            $error_message = $guard['message'];
        }
    } else {
        $email = normalize_email((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            $auth = authenticate_quizwiz_user($email, $password);
            if ($auth['ok']) {
                session_regenerate_id(true);
                $_SESSION['quizwiz_user'] = [
                    'name' => $auth['user']['name'] ?? 'Student',
                    'email' => $auth['user']['email'] ?? $email,
                    'group' => $auth['user']['competition_group'] ?? '',
                ];
                $info_message = 'Welcome back, ' . ($_SESSION['quizwiz_user']['name']) . '! You are now logged in.';
            } else {
                http_response_code(401);
                $error_message = $auth['message'];
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
$loggedInUser = $_SESSION['quizwiz_user'] ?? null;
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
            <?php if ($loggedInUser): ?>
                <div style="text-align: center; padding: 12px 0;">
                    <h3 style="color: var(--primary); margin-bottom: 8px;">Signed in as <?php echo htmlspecialchars($loggedInUser['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($loggedInUser['email'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php if (!empty($loggedInUser['group'])): ?>
                            <br><strong>Track:</strong> <?php echo htmlspecialchars($loggedInUser['group'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php endif; ?>
                    </p>
                    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <a href="/daily-quiz" class="btn btn-primary">Play Daily Quiz</a>
                        <a href="/login?logout=1" class="btn btn-outline-navy">Log Out</a>
                    </div>
                </div>
            <?php else: ?>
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
                        <label class="form-label" for="login_password">Password <span class="text-orange">*</span></label>
                        <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter your password" required>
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
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (TURNSTILE_SITE_KEY !== ''): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
