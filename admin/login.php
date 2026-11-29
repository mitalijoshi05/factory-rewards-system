
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

$error = '';

// Login security settings
$maxAttempts = 5;
$lockoutDuration = 15 * 60;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize login attempt tracking
if (!isset($_SESSION['admin_login_attempts'])) {
    $_SESSION['admin_login_attempts'] = 0;
}

if (!isset($_SESSION['admin_lockout_until'])) {
    $_SESSION['admin_lockout_until'] = 0;
}

// Check whether admin is already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Handle login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid form submission. Please refresh and try again.';

    } else {

        $lockoutUntil = (int) $_SESSION['admin_lockout_until'];

        // Check temporary login lockout
        if ($lockoutUntil > time()) {

            $remainingMinutes = (int) ceil(
                ($lockoutUntil - time()) / 60
            );

            $error = "Too many failed attempts. Please try again after {$remainingMinutes} minute(s).";

        } else {

            // Reset expired lockout
            if ($lockoutUntil !== 0) {
                $_SESSION['admin_login_attempts'] = 0;
                $_SESSION['admin_lockout_until'] = 0;
            }

            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username === '' || $password === '') {

                $error = 'Please enter your username and password.';

            } else {

                try {
                    $stmt = $pdo->prepare(
                        "SELECT id, name, username, email, password
                         FROM admins
                         WHERE username = ? OR email = ?
                         LIMIT 1"
                    );

                    $stmt->execute([$username, $username]);
                    $admin = $stmt->fetch();

                    if (
                        $admin &&
                        password_verify($password, $admin['password'])
                    ) {

                        // Reset login attempts
                        unset(
                            $_SESSION['admin_login_attempts'],
                            $_SESSION['admin_lockout_until']
                        );

                        // Regenerate session ID after login
                        session_regenerate_id(true);

                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_name'] = $admin['name'];
                        $_SESSION['admin_username'] = $admin['username'];

                        // Generate fresh CSRF token
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        header('Location: dashboard.php');
                        exit;

                    } else {

                        // Record failed login attempt
                        $_SESSION['admin_login_attempts']++;

                        if (
                            $_SESSION['admin_login_attempts'] >= $maxAttempts
                        ) {

                            $_SESSION['admin_lockout_until'] =
                                time() + $lockoutDuration;

                            $error = 'Too many failed attempts. Login is temporarily locked for 15 minutes.';

                        } else {

                            $remainingAttempts =
                                $maxAttempts - $_SESSION['admin_login_attempts'];

                            $error = "Invalid username or password. {$remainingAttempts} attempt(s) remaining.";
                        }
                    }

                } catch (PDOException $e) {

                    error_log($e->getMessage());

                    $error = 'Something went wrong. Please try again.';
                }
            }
        }
    }

    // Rotate CSRF token after POST attempt
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Factory Rewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-container">

    <div class="auth-brand">
        <div class="brand-logo">
            <span>✦</span> FACTORY REWARDS
        </div>

        <div class="brand-content">
            <span class="eyebrow">ADMINISTRATION PORTAL</span>
            <h1>Manage your loyalty program with confidence.</h1>
            <p>Monitor customers, products, reward points and product codes from one place.</p>

            <div class="brand-features">
                <div>✦ Manage customers</div>
                <div>✦ Generate secure product codes</div>
                <div>✦ Monitor reward transactions</div>
            </div>
        </div>

        <div class="brand-footer">
            © 2026 Factory Rewards. All rights reserved.
        </div>
    </div>

    <div class="auth-form-section">

        <div class="form-top">
            <span>ADMIN ACCESS</span>
            <a href="../login.php">Customer Login ↗</a>
        </div>

        <div class="login-form-wrapper">

            <div class="form-icon">✦</div>

            <h2>Admin Sign In</h2>
            <p class="form-description">
                Enter your administrator credentials.
            </p>

            <?php if ($error !== ''): ?>
                <p style="color:#d93025; margin-bottom:15px;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                >

                <div class="input-group">
                    <label>Username or Email</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="Enter username or email"
                        required
                    >
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="Enter admin password"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Sign In <span>→</span>
                </button>

            </form>

        </div>
    </div>
</div>

</body>
</html>
