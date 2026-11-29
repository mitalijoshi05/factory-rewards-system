
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Customer authentication
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];

$message = '';
$messageType = '';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrfToken, $token)
    ) {
        $message = 'Invalid request. Please refresh the page.';
        $messageType = 'error';

    } else {

        $nameInput = $_POST['name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $phoneInput = $_POST['phone'] ?? '';

        if (
            !is_string($nameInput) ||
            !is_string($emailInput) ||
            !is_string($phoneInput)
        ) {
            $message = 'Invalid profile information.';
            $messageType = 'error';

        } else {

            $name = trim($nameInput);
            $email = strtolower(trim($emailInput));
            $phone = trim($phoneInput);

            if (
                $name === '' ||
                strlen($name) > 150 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 150 ||
                strlen($phone) > 20
            ) {
                $message = 'Please enter valid profile details.';
                $messageType = 'error';

            } else {

                try {

                    // Check whether another customer uses this email
                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM customers
                        WHERE email = ? AND id != ?
                    ");

                    $stmt->execute([$email, $customerId]);

                    if ($stmt->fetch()) {

                        $message = 'This email is already registered.';
                        $messageType = 'error';

                    } else {

                        $stmt = $pdo->prepare("
                            UPDATE customers
                            SET name = ?, email = ?, phone = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $name,
                            $email,
                            $phone,
                            $customerId
                        ]);

                        $_SESSION['customer_name'] = $name;
                        $_SESSION['customer_email'] = $email;

                        $message = 'Profile updated successfully!';
                        $messageType = 'success';
                    }

                } catch (PDOException $e) {

                    error_log($e->getMessage());

                    $message = 'An error occurred while updating your profile.';
                    $messageType = 'error';
                }
            }
        }
    }

    // Refresh CSRF token after POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrfToken = $_SESSION['csrf_token'];
}

// Fetch latest customer details
$stmt = $pdo->prepare("
    SELECT name, email, phone, points_balance, status, created_at
    FROM customers
    WHERE id = ? AND status = 'active'
");

$stmt->execute([$customerId]);
$customerData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customerData) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// Prepare customer profile information
$customer = [
    'name' => $customerData['name'],
    'email' => $customerData['email'],
    'phone' => $customerData['phone'] ?? '',
    'joined' => date('d F Y', strtotime($customerData['created_at'])),
    'points' => (int) $customerData['points_balance'],
    'status' => 'Active Member'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Factory Rewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <aside class="dashboard-sidebar">
        <div class="sidebar-brand">
            <span class="brand-star">✦</span>
            FACTORY REWARDS
        </div>

        <p class="sidebar-label">MENU</p>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">▦ Dashboard</a>
            <a href="scan-code.php" class="nav-item">⌕ Scan Product Code</a>
            <a href="rewards.php" class="nav-item">◇ My Rewards</a>
            <a href="history.php" class="nav-item">↗ Points History</a>
            <a href="profile.php" class="nav-item active">◎ My Profile</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-help">
                <span>✦</span>
                <strong>Need help?</strong>
                <p>We're here to help you.</p>
            </div>
            <a href="../logout.php" class="logout-link">↪ Log Out</a>
        </div>
    </aside>

    <main class="dashboard-main">

        <header class="dashboard-topbar">
            <div>
                <p class="topbar-subtitle">CUSTOMER PORTAL</p>
                <h2>My Profile</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">M</div>
                <div>
                    <strong><?php echo htmlspecialchars($customer["name"], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <p>Rewards Member</p>
                </div>
            </div>
        </header>

        <section class="profile-welcome">
            <p class="welcome-label">ACCOUNT SETTINGS</p>
            <h1>Your profile, your rewards journey.</h1>
            <p>Manage your personal details and account information.</p>
        </section>

        <section class="profile-overview">

            <div class="profile-overview-avatar">M</div>

            <div class="profile-overview-details">
                <h2><?php echo htmlspecialchars($customer["name"], ENT_QUOTES, 'UTF-8'); ?></h2>
                <p><?php echo htmlspecialchars($customer["email"], ENT_QUOTES, 'UTF-8'); ?></p>
                <span>✦ <?php echo htmlspecialchars($customer["status"], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>

            <div class="profile-points">
                <small>REWARD BALANCE</small>
                <strong><?php echo number_format($customer["points"]); ?> pts</strong>
            </div>

        </section>

        <section class="profile-content">

            <div class="profile-form-card">
                <div class="profile-section-heading">
                    <div>
                        <h2>Personal Information</h2>
                        <p>Your registered account details.</p>
                    </div>
                    <span class="profile-section-icon">◎</span>
                </div>

                <form action="profile.php" method="POST" class="profile-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <?php if ($message !== ''): ?>
                        <p role="alert" style="color: <?php echo $messageType === 'success' ? 'green' : 'red'; ?>;">
                            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php endif; ?>

                    <div class="profile-fields">

                        <div class="profile-field">
                            <label>FULL NAME</label>
                            <input
                                type="text"
                                name="name"
                                value="<?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="profile-field">
                            <label>EMAIL ADDRESS</label>
                            <input
                                type="email"
                                name="email"
                                value="<?php echo htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="profile-field">
                            <label>PHONE NUMBER</label>
                            <input
                                type="tel"
                                name="phone"
                                value="<?php echo htmlspecialchars($customer['phone'], ENT_QUOTES, 'UTF-8'); ?>"
                                maxlength="20"
                            >
                        </div>

                        <div class="profile-field">
                            <label>MEMBER SINCE</label>
                            <input
                                type="text"
                                value="<?php echo htmlspecialchars($customer["joined"], ENT_QUOTES, 'UTF-8'); ?>"
                                disabled
                            >
                        </div>

                    </div>

                    <button type="submit" class="profile-save-button">
                        Save Changes →
                    </button>

                </form>
            </div>

            <div class="profile-side-card">

                <div class="profile-section-heading">
                    <div>
                        <h2>Account Security</h2>
                        <p>Keep your account protected.</p>
                    </div>
                    <span class="profile-section-icon">⌑</span>
                </div>

                <div class="security-item">
                    <div>
                        <strong>Password</strong>
                        <p>Update your account password.</p>
                    </div>
                    <span>••••••••</span>
                </div>

                <div class="security-item">
                    <div>
                        <strong>Account Status</strong>
                        <p>Your membership is currently active.</p>
                    </div>
                    <span class="active-status">Active</span>
                </div>

                <div class="security-note">
                    <span>🔒</span>
                    <p>Never share your password or product redemption codes with anyone.</p>
                </div>

            </div>

        </section>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. All rights reserved.
        </footer>

    </main>
</div>

</body>
</html>
