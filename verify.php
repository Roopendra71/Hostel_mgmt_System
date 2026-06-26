<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$email = strtolower(trim((string) ($_GET['email'] ?? ($_POST['email'] ?? ($_SESSION['verification_email'] ?? '')))));
$message = ['type' => 'info', 'text' => 'Enter the verification OTP sent during registration to activate your account.'];

if (($_GET['registered'] ?? '') === '1' && $email !== '') {
    $message = ['type' => 'success', 'text' => MAIL_TRANSPORT === 'log'
        ? 'Registration successful. The verification OTP was saved to storage/mail. Open the latest log file, copy the OTP, and enter it below.'
        : 'Registration successful. We sent a verification OTP to your email. Enter it below to activate your account.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend_otp'])) {
        if ($email === '') {
            $message = ['type' => 'error', 'text' => 'Enter your email address first so we know where to resend the verification OTP.'];
        } else {
            $message = send_registration_verification_otp($email);
        }
    } else {
        $otp = trim((string) ($_POST['otp'] ?? ''));

        if ($email === '') {
            $message = ['type' => 'error', 'text' => 'Enter your registered email address.'];
        } else {
            $message = verify_registration_otp($email, $otp);

            if ($message['type'] === 'success') {
                redirect('login.php?verified=1');
            }
        }
    }
}

render_header('Verify Account', 'page-login');
?>
    <main id="main-content" class="content">
        <section class="auth-shell">
            <div class="auth-panel">
                <p class="eyebrow">Account Verification</p>
                <h1 class="section-heading auth-heading">Verify with OTP</h1>
                <p class="section-copy">Students, owners, and admins must enter their 6-digit verification OTP before they can login to StayNest.</p>
            </div>
            <div class="auth-card">
                <p class="auth-message <?= h($message['type']) ?>"><?= h($message['text']) ?></p>
                <form class="auth-form" method="post">
                    <div class="form-row">
                        <label class="form-label" for="verifyEmail">Email Address</label>
                        <input class="form-input" id="verifyEmail" name="email" type="email" value="<?= h($email) ?>" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="verifyOtp">Verification OTP</label>
                        <input class="form-input" id="verifyOtp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" required>
                    </div>
                    <div class="card-actions">
                        <button class="action-btn" type="submit" name="verify_otp" value="1">Verify Account</button>
                        <button class="action-btn secondary" type="submit" name="resend_otp" value="1">Resend OTP</button>
                    </div>
                    <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#10148;</span>Already verified? <a href="login.php">Go to login</a>.</p>
                </form>
            </div>
        </section>
    </main>
<?php render_footer(); ?>
