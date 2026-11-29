<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';

if (isset($_SESSION['customer_id'])) {
    header('Location: customer/dashboard.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $emailInput = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!is_string($emailInput) || !is_string($password)) {
            $error = 'Invalid login information.';
        } else {
            $email = strtolower(trim($emailInput));

            if ($email === '' || $password === '') {
                $error = 'Please enter your email and password.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email or password.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        'SELECT id, name, email, password, status
                         FROM customers WHERE email = ? LIMIT 1'
                    );
                    $stmt->execute([$email]);
                    $customer = $stmt->fetch();

                    if (
                        $customer &&
                        $customer['status'] === 'active' &&
                        password_verify($password, $customer['password'])
                    ) {
                        session_regenerate_id(true);
                        $_SESSION['customer_id'] = $customer['id'];
                        $_SESSION['customer_name'] = $customer['name'];
                        $_SESSION['customer_email'] = $customer['email'];
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        header('Location: customer/dashboard.php');
                        exit;
                    }

                    $error = 'Invalid email or password.';
                } catch (PDOException $e) {
                    error_log('Customer login database error: ' . $e->getMessage());
                    $error = 'Something went wrong. Please try again.';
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
    <title>Login | Factory Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-container">

    <div class="auth-brand">
        <div class="brand-logo">
            <span>✦</span> FACTORY REWARDS
        </div>

        <div class="brand-content">
            <span class="eyebrow">LOYALTY REWARDS PROGRAM</span>
            <h1>Every purchase brings you closer to something special.</h1>
            <p>
                Collect points with every purchase,
                unlock exclusive rewards and enjoy
                more from the products you love.
            </p>
            <div class="brand-features">
                <div>✦ Earn reward points</div>
                <div>✦ Redeem exciting gifts</div>
                <div>✦ Track your reward journey</div>
            </div>
        </div>

        <div class="brand-footer">
            © 2026 Factory Rewards. All rights reserved.
        </div>
    </div>

    <div class="auth-form-section">
        <div class="form-top">
            <span>WELCOME BACK</span>
            <a href="register.php">Create account ↗</a>
        </div>

        <div class="login-form-wrapper">
            <div class="form-icon">✦</div>
            <h2>Sign in to your account</h2>
            <p class="form-description">
                Enter your details to access your rewards.
            </p>

            <?php if (isset($_GET['registered'])): ?>
                <p style="color: green; margin-bottom: 15px;">
                    Registration successful! Please sign in.
                </p>
            <?php endif; ?>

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
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="you@example.com" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>

                <div class="form-options">
                    <label class="remember">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                    <a href="#">Forgot password?</a>
                </div>

                <button type="submit" class="auth-button">
                    Sign In <span>→</span>
                </button>
            </form>

            <div class="signup-link">
                Don't have an account?
                <a href="register.php">Create Account</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
