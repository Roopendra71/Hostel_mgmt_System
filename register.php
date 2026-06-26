<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$message = ['type' => 'info', 'text' => 'Choose your role to decide whether you use this site as a student or an owner.'];
$redirectTarget = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), 'profile.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $gender = ($_POST['gender'] ?? '') === 'female' ? 'female' : (($_POST['gender'] ?? '') === 'male' ? 'male' : '');
    $roleInput = trim((string) ($_POST['role'] ?? 'student'));
    $role = in_array($roleInput, ['student', 'owner'], true) ? $roleInput : 'student';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($firstName === '' || $lastName === '' || $email === '' || $phone === '' || $gender === '' || $password === '') {
        $message = ['type' => 'error', 'text' => 'All fields are required.'];
    } elseif ($password !== $confirmPassword) {
        $message = ['type' => 'error', 'text' => 'Password and confirm password must match.'];
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $message = ['type' => 'error', 'text' => 'This email is already registered. Please login instead.'];
        } else {
            $verificationToken = generate_email_verification_token();
            $stmt = db()->prepare('INSERT INTO users (first_name, last_name, email, phone, gender, role, password_hash, email_verification_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$firstName, $lastName, $email, $phone, $gender, $role, password_hash($password, PASSWORD_DEFAULT), $verificationToken]);

            $userId = (int) db()->lastInsertId();
            $otpResult = create_email_verification_otp_for_user([
                'id' => $userId,
                'first_name' => $firstName,
                'email' => $email,
            ]);

            if ($otpResult['success']) {
                redirect('verify.php?email=' . rawurlencode($email) . '&registered=1');
            } else {
                $transport = (string) ($otpResult['transport'] ?? MAIL_TRANSPORT);
                $errorDetail = trim((string) ($otpResult['error'] ?? ''));
                $message = ['type' => 'error', 'text' => match ($transport) {
                    'smtp' => $errorDetail !== ''
                        ? 'Account created, but verification OTP email failed: ' . $errorDetail
                        : 'Account created, but the verification OTP email could not be sent. Check Gmail SMTP settings in config.php.',
                    'mail' => $errorDetail !== ''
                        ? 'Account created, but PHP mail() failed: ' . $errorDetail
                        : 'Account created, but PHP mail() could not send the verification OTP email.',
                    default => $errorDetail !== ''
                        ? 'Account created, but the verification OTP could not be written to storage/mail: ' . $errorDetail
                        : 'Account created, but the verification OTP could not be saved to storage/mail.',
                }];
            }
        }
    }
}

render_header('Register', 'page-register');
?>
    <main id="main-content" class="content">
        <section class="auth-shell">
            <div class="auth-panel">
                <p class="eyebrow">Create Account</p>
                <h1 class="section-heading auth-heading"><span class="auth-heading-icon" aria-hidden="true">&#10022;</span>Register with StayNest</h1>
                <p class="section-copy">Create your account to save hostel searches, compare listings, and manage future bookings in one place.</p>
                <div class="auth-points">
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#127891;</span>Student mode: browse, filter, and view hostel details</div>
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#9873;</span>Owner mode: add and manage hostel listings</div>
                    <div class="auth-point"><span class="auth-point-icon" aria-hidden="true">&#10148;</span>Choose your role now and continue with the right dashboard</div>
                </div>
            </div>
            <div class="auth-card">
                <p class="auth-message <?= h($message['type']) ?>"><?= h($message['text']) ?></p>
                <form class="auth-form" method="post">
                    <input type="hidden" name="redirect" value="<?= h($redirectTarget) ?>">
                    <div class="form-row two-col">
                        <div class="form-row">
                            <label class="form-label" for="firstName">First Name</label>
                            <input class="form-input" id="firstName" name="first_name" type="text" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="lastName">Last Name</label>
                            <input class="form-input" id="lastName" name="last_name" type="text" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="registerEmail">Email Address</label>
                        <input class="form-input" id="registerEmail" name="email" type="email" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="registerPhone">Phone Number</label>
                        <input class="form-input" id="registerPhone" name="phone" type="tel" required>
                    </div>
                    <div class="form-row">
                        <span class="form-label">Gender</span>
                        <div class="radio-group">
                            <label class="radio-option" for="genderMale">
                                <input id="genderMale" name="gender" type="radio" value="male" <?= ($_POST['gender'] ?? '') === 'male' ? 'checked' : '' ?> required>
                                <span>Male</span>
                            </label>
                            <label class="radio-option" for="genderFemale">
                                <input id="genderFemale" name="gender" type="radio" value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'checked' : '' ?> required>
                                <span>Female</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="registerRole">Register As</label>
                        <select class="form-input" id="registerRole" name="role" required>
                            <option value="student" <?= ($_POST['role'] ?? 'student') === 'student' ? 'selected' : '' ?>>Student</option>
                            <option value="owner" <?= ($_POST['role'] ?? '') === 'owner' ? 'selected' : '' ?>>Owner</option>
                        </select>
                    </div>
                    <div class="form-row two-col">
                        <div class="form-row">
                            <label class="form-label" for="registerPassword">Password</label>
                            <input class="form-input" id="registerPassword" name="password" type="password" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="confirmPassword">Confirm Password</label>
                            <input class="form-input" id="confirmPassword" name="confirm_password" type="password" required>
                        </div>
                    </div>
                    <div class="card-actions">
                        <button class="action-btn" type="submit">Register</button>
                        <a class="action-btn secondary" href="login.php"><span class="inline-link-icon" aria-hidden="true">&#10148;</span>Go to Login</a>
                    </div>
                    <p class="auth-helper"><span class="inline-link-icon" aria-hidden="true">&#9786;</span>Already have an account? <a href="login.php">Login here</a>.</p>
                </form>
            </div>
        </section>
    </main>
<?php render_footer(); ?>
