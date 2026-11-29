
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Check customer login
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];
$customerName = $_SESSION['customer_name'] ?? 'Customer';

$message = '';
$messageType = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle product code redemption
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid form submission. Please try again.';
        $messageType = 'error';

    } else {

        $productCode = strtoupper(trim($_POST['product_code'] ?? ''));

        if ($productCode === '') {
            $message = 'Please enter your product code.';
            $messageType = 'error';

        } else {

            $codeHash = hash('sha256', $productCode);

            try {
                $pdo->beginTransaction();

                // Find and lock the product code
                $stmt = $pdo->prepare(
                    "SELECT pc.id, pc.status, p.points_per_box
                     FROM product_codes pc
                     JOIN products p ON p.id = pc.product_id
                     WHERE pc.code_hash = ?
                     FOR UPDATE"
                );

                $stmt->execute([$codeHash]);
                $code = $stmt->fetch();

                if (!$code) {
                    throw new Exception(
                        'Invalid product code. Please check and try again.'
                    );
                }

                if ($code['status'] !== 'active') {
                    throw new Exception(
                        'This product code has already been used or is disabled.'
                    );
                }

                $points = (int) $code['points_per_box'];

                if ($points <= 0) {
                    throw new Exception(
                        'Points are not configured for this product.'
                    );
                }

                // Mark code as redeemed
                $stmt = $pdo->prepare(
                    "UPDATE product_codes
                     SET status = 'redeemed',
                         redeemed_by = ?,
                         redeemed_at = NOW()
                     WHERE id = ? AND status = 'active'"
                );

                $stmt->execute([$customerId, $code['id']]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception(
                        'This code has already been redeemed.'
                    );
                }

                // Add points to customer account
                $stmt = $pdo->prepare(
                    "UPDATE customers
                     SET points_balance = points_balance + ?
                     WHERE id = ?"
                );

                $stmt->execute([$points, $customerId]);

                // Get updated points balance
                $stmt = $pdo->prepare(
                    "SELECT points_balance
                     FROM customers
                     WHERE id = ?"
                );

                $stmt->execute([$customerId]);
                $newBalance = (int) $stmt->fetchColumn();

                // Record points transaction
                $stmt = $pdo->prepare(
                    "INSERT INTO points_transactions
                     (customer_id, product_code_id, transaction_type,
                      points_delta, balance_after, description)
                     VALUES (?, ?, 'earn', ?, ?, ?)"
                );

                $stmt->execute([
                    $customerId,
                    $code['id'],
                    $points,
                    $newBalance,
                    'Product code redeemed successfully'
                ]);

                $pdo->commit();

                $message = "Success! You earned {$points} points.";
                $messageType = 'success';

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());

                $message = 'Something went wrong. Please try again.';
                $messageType = 'error';

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = $e->getMessage();
                $messageType = 'error';
            }
        }
    }

    // Generate a fresh token after every POST attempt
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redeem Product Code | Factory Rewards</title>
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
            <a href="scan-code.php" class="nav-item active">⌕ Scan Product Code</a>
            <a href="rewards.php" class="nav-item">◇ My Rewards</a>
            <a href="history.php" class="nav-item">↗ Points History</a>
            <a href="profile.php" class="nav-item">◎ My Profile</a>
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
                <h2>Redeem Product Code</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">M</div>
                <div>
                    <strong><?php echo htmlspecialchars($customerName); ?></strong>
                    <p>Rewards Member</p>
                </div>
            </div>
        </header>

        <section class="scan-welcome">
            <p class="welcome-label">EARN REWARDS WITH EVERY PURCHASE</p>
            <h1>Your purchase deserves a reward.</h1>
            <p>Enter the unique code inside your product box and collect reward points.</p>
        </section>

        <section class="redeem-container">

            <div class="redeem-icon">✦</div>

            <h2>Enter Your Product Code</h2>

            <p class="redeem-description">
                Find the unique reward code inside your purchased product packaging.
            </p>

            <?php if ($message !== ''): ?>
                <p class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form action="#" method="POST" class="redeem-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                >

                <label for="product_code">PRODUCT REWARD CODE</label>

                <input
                    type="text"
                    id="product_code"
                    name="product_code"
                    placeholder="Example: FR-XXXX-XXXX"
                    maxlength="30"
                    autocomplete="off"
                    required
                >

                <button type="submit" class="redeem-button">
                    Redeem Code <span>→</span>
                </button>

            </form>

            <div class="redeem-security">
                <span>🔒</span>
                Each product code can only be redeemed once.
            </div>

        </section>

        <section class="how-it-works">
            <h2>How It Works</h2>
            <p>Three simple steps to earn your rewards.</p>

            <div class="steps-grid">

                <div class="step-card">
                    <div class="step-number">01</div>
                    <div class="step-icon">▣</div>
                    <h3>Buy a Product</h3>
                    <p>Purchase an eligible product from an authorised seller.</p>
                </div>

                <div class="step-card">
                    <div class="step-number">02</div>
                    <div class="step-icon">⌕</div>
                    <h3>Find Your Code</h3>
                    <p>Open the packaging and locate your unique reward code.</p>
                </div>

                <div class="step-card">
                    <div class="step-number">03</div>
                    <div class="step-icon">✦</div>
                    <h3>Earn Points</h3>
                    <p>Enter your code and earn points when it is successfully verified.</p>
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
