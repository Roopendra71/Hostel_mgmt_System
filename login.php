<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$message = ['type' => 'info', 'text' => 'Login as a student, owner, or admin using your registered account.'];
$mode = $_GET['mode'] ?? 'login';
$redirectTarget = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), 'profile.php');
$allowedModes = ['login', 'forgot', 'reset'];

if (($_GET['verified'] ?? '') === '1') {
    $message = ['type' => 'success', 'text' => 'Email verified successfully. You can now login.'];
}

if (!in_array($mode, $allowedModes, true)) {
    $mode = 'login';
}

$formEmail = strtolower(trim((string) ($_POST['email'] ?? ($_SESSION['password_reset_email'] ?? ''))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($mode === 'login') {
        $email = $formEmail;
        $password = $_POST['password'] ?? '';

        $stmt = db()->prepare('SELECT id, password_hash, role, email_verified_at FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $message = ['type' => 'error', 'text' => 'Invalid email or password.'];
        } elseif (empty($user['email_verified_at'])) {
            $message = ['type' => 'error', 'text' => 'Please verify your email with the OTP before login.'];
        } else {
            $_SESSION['user_id'] = (int) $user['id'];
            if ($user['role'] === 'owner') {
                redirect('owner-dashboard.php');
            }

            if ($user['role'] === 'admin') {
                redirect('admin-dashboard.php');
            }

            redirect($redirectTarget);
        }
    } elseif ($mode === 'forgot') {
        if ($formEmail === '') {
            $message = ['type' => 'error', 'text' => 'Enter your email address to receive an OTP.'];
        } else {
            $message = send_password_reset_otp($formEmail);

            if ($message['type'] === 'success') {
                $mode = 'reset';
            }
        }
    } elseif ($mode === 'reset') {
        $otp = $_POST['otp'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($formEmail === '' || $newPassword === '' || $confirmPassword === '') {
            $message = ['type' => 'error', 'text' => 'Fill in your email, OTP, and new password.'];
        } elseif ($newPassword !== $confirmPassword) {
            $message = ['type' => 'error', 'text' => 'New password and confirm password must match.'];
        } elseif (strlen($newPassword) < 6) {
            $message = ['type' => 'error', 'text' => 'Use a password with at least 6 characters.'];
        } else {
            $message = reset_password_with_otp($formEmail, $otp, $newPassword);

            if ($message['type'] === 'success') {
                $mode = 'login';
            }
        }
    }
}

render_header('Login', 'page-login');
?>
    <main id="main-content" class="content">
        <section class="auth-shell">
            <div class="auth-panel">
                <p class="eyebrow">Member Access</p>
                <h1 class="section-heading auth-heading"><span class="auth-heading-icon" aria-hidden="true">&#10022;</span>Login to StayNest</h1>
                <p class="section-copy">Access saved hostel searches, booking details, and your profile activity from one dashboard.</p>
                <div class="login-hostel-scene" aria-hidden="true">
                    <div class="scene-stars"></div>
                    <div class="scene-shooting-star shooting-star-one"></div>
                    <div class="scene-shooting-star shooting-star-two"></div>
                    <div class="scene-moon"></div>
                    <div class="scene-hostel">
                        <div class="scene-roof"></div>
                        <div class="scene-sign">StayNest</div>
                        <div class="scene-windows">
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                        <div class="scene-door"></div>
                    </div>
                    <div class="scene-ground"></div>
                </div>
                <div class="auth-points">
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#9826;</span>Track shortlisted hostels</div>
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#9889;</span>Manage booking updates faster</div>
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#8635;</span>Return to your recent searches instantly</div>
                </div>
            </div>
            <div class="auth-card">
                <p class="auth-message <?= h($message['type']) ?>"><?= h($message['text']) ?></p>
                <?php if ($mode === 'forgot'): ?>
                    <form class="auth-form" method="post" action="login.php?mode=forgot">
                        <input type="hidden" name="redirect" value="<?= h($redirectTarget) ?>">
                        <div class="form-row">
                            <label class="form-label" for="forgotEmail">Email Address</label>
                            <input class="form-input" id="forgotEmail" name="email" type="email" value="<?= h($formEmail) ?>" required>
                        </div>
                        <div class="card-actions">
                            <button class="action-btn" type="submit">Send OTP</button>
                            <a class="action-btn secondary" href="login.php"><span class="inline-link-icon" aria-hidden="true">&#8592;</span>Back to Login</a>
                        </div>
                        <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#9993;</span>We will send a 6-digit OTP to your registered email.</p>
                    </form>
                <?php elseif ($mode === 'reset'): ?>
                    <form class="auth-form" method="post" action="login.php?mode=reset">
                        <input type="hidden" name="redirect" value="<?= h($redirectTarget) ?>">
                        <div class="form-row">
                            <label class="form-label" for="resetEmail">Email Address</label>
                            <input class="form-input" id="resetEmail" name="email" type="email" value="<?= h($formEmail) ?>" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="resetOtp">OTP</label>
                            <input class="form-input" id="resetOtp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" required>
                        </div>
                        <div class="form-row two-col">
                            <div class="form-row">
                                <label class="form-label" for="newPassword">New Password</label>
                                <input class="form-input" id="newPassword" name="new_password" type="password" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="confirmNewPassword">Confirm Password</label>
                                <input class="form-input" id="confirmNewPassword" name="confirm_password" type="password" required>
                            </div>
                        </div>
                        <div class="card-actions">
                            <button class="action-btn" type="submit">Reset Password</button>
                            <a class="action-btn secondary" href="login.php?mode=forgot"><span class="inline-link-icon" aria-hidden="true">&#8635;</span>Resend OTP</a>
                        </div>
                        <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#10003;</span>Remembered it? <a href="login.php">Return to login</a>.</p>
                    </form>
                <?php else: ?>
                    <form class="auth-form" method="post" action="login.php">
                        <input type="hidden" name="redirect" value="<?= h($redirectTarget) ?>">
                        <div class="form-row">
                            <label class="form-label" for="loginEmail">Email Address</label>
                            <input class="form-input" id="loginEmail" name="email" type="email" value="<?= h($formEmail) ?>" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="loginPassword">Password</label>
                            <input class="form-input" id="loginPassword" name="password" type="password" required>
                        </div>
                        <div class="card-actions">
                            <button class="action-btn" type="submit">Login</button>
                            <a class="action-btn secondary" href="hostel.php"><span class="inline-link-icon" aria-hidden="true">&#8962;</span>Browse as Guest</a>
                        </div>
                        <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#9993;</span><a href="login.php?mode=forgot">Forgot password?</a></p>
                        <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#10010;</span>New here? <a href="register.php">Create an account</a>.</p>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
<?php render_footer(); ?>
