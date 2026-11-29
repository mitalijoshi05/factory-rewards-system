<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $nameInput = $_POST['name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $phoneInput = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            !is_string($nameInput) ||
            !is_string($emailInput) ||
            !is_string($phoneInput) ||
            !is_string($password) ||
            !is_string($confirmPassword)
        ) {
            $error = 'Invalid registration information.';
        } else {
            $name = trim($nameInput);
            $email = strtolower(trim($emailInput));
            $phone = trim($phoneInput);

            if (
                $name === '' ||
                strlen($name) > 100 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 150 ||
                !preg_match('/^[0-9]{10}$/', $phone) ||
                strlen($password) < 8
            ) {
                $error = 'Please enter valid registration details.';
            } elseif ($password !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } else {
                try {
                    $check = $pdo->prepare(
                        'SELECT id FROM customers WHERE email = ? LIMIT 1'
                    );
                    $check->execute([$email]);

                    if ($check->fetch()) {
                        $error = 'This email is already registered.';
                    } else {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        if ($hashedPassword === false) {
                            throw new RuntimeException('Password hashing failed.');
                        }

                        $insert = $pdo->prepare(
                            "INSERT INTO customers
                            (name, email, phone, password, points_balance, status)
                            VALUES (?, ?, ?, ?, 0, 'active')"
                        );
                        $insert->execute([$name, $email, $phone, $hashedPassword]);

                        header('Location: login.php?registered=1');
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('Customer registration database error: ' . $e->getMessage());
                    $error = 'Registration failed. Please try again.';
                } catch (RuntimeException $e) {
                    error_log('Customer registration error: ' . $e->getMessage());
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrfToken = $_SESSION['csrf_token'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Factory Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-container">

    <!-- Branding Section -->
    <div class="auth-brand">
        <div class="brand-logo">
            <span>✦</span> FACTORY REWARDS
        </div>

        <div class="brand-content">
            <span class="eyebrow">JOIN OUR REWARDS PROGRAM</span>
            <h1>Great products deserve great rewards.</h1>
            <p>
                Create your free account and start earning
                exclusive loyalty points with every purchase.
            </p>
            <div class="brand-features">
                <div>✦ Free and easy registration</div>
                <div>✦ Exclusive customer rewards</div>
                <div>✦ Track your points anytime</div>
            </div>
        </div>

        <div class="brand-footer">
            © 2026 Factory Rewards. All rights reserved.
        </div>
    </div>

    <!-- Registration Form -->
    <div class="auth-form-section">
        <div class="form-top">
            <span>GET STARTED</span>
            <a href="login.php">Sign in ↗</a>
        </div>

        <div class="login-form-wrapper">
            <div class="form-icon">✦</div>
            <h2>Create your account</h2>
            <p class="form-description">
                Join today and make every purchase rewarding.
            </p>

            <?php if ($error !== ''): ?>
                <p style="color: #d93025; margin-bottom: 15px;">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>

            <form action="" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                >

                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="name" placeholder="Enter your full name" maxlength="100" required>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="you@example.com" maxlength="150" required>
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="Enter your phone number" pattern="[0-9]{10}" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" minlength="8" required>
                </div>

                <div class="input-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm your password" minlength="8" required>
                </div>

                <button type="submit" class="auth-button">
                    Create Account <span>→</span>
                </button>
            </form>

            <div class="signup-link">
                Already have an account?
                <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
