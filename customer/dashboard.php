
<?php
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: ../login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];

$stmt = $pdo->prepare(
    "SELECT name, points_balance
     FROM customers
     WHERE id = ? AND status = 'active'
     LIMIT 1"
);
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

$customerName = $customer['name'];
$totalPoints = (int) $customer['points_balance'];

$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM product_codes
     WHERE redeemed_by = ? AND status = 'redeemed'"
);
$stmt->execute([$customerId]);
$boxesRedeemed = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM rewards
     WHERE status = 'active'
     AND quantity_available > 0
     AND points_required <= ?"
);

$stmt->execute([$totalPoints]);
$availableRewards = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT transaction_type, points_delta, description, created_at
     FROM points_transactions
     WHERE customer_id = ?
     ORDER BY created_at DESC
     LIMIT 4"
);
$stmt->execute([$customerId]);
$recentTransactions = $stmt->fetchAll();

$activities = [];

foreach ($recentTransactions as $transaction) {
    $points = (int) $transaction['points_delta'];

    $activities[] = [
        $transaction['description'] ?: ucfirst($transaction['transaction_type']),
        ($points >= 0 ? '+' : '') . $points,
        date('d M Y', strtotime($transaction['created_at']))
    ];
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Factory Rewards</title>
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
            <a href="dashboard.php" class="nav-item active">▦ Dashboard</a>
            <a href="scan-code.php" class="nav-item">⌕ Scan Product Code</a>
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
                <h2>My Dashboard</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($customerName, 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo htmlspecialchars($customerName); ?></strong>
                    <p>Rewards Member</p>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <p class="welcome-label">YOUR REWARDS JOURNEY</p>
                <h1>Good morning, <?php echo htmlspecialchars($customerName); ?>! ✨</h1>
                <p>Every purchase brings you closer to something special.</p>
            </div>

            <a href="scan-code.php" class="primary-action">
                + Enter Product Code
            </a>
        </section>

        <section class="stats-grid">

            <div class="stat-card points-card">
                <div class="stat-icon">✦</div>
                <p>Total Reward Points</p>
                <h2><?php echo number_format($totalPoints); ?></h2>
                <span>Points available</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">▣</div>
                <p>Boxes Redeemed</p>
                <h2><?php echo $boxesRedeemed; ?></h2>
                <span>Products verified</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">◇</div>
                <p>Available Rewards</p>
                <h2><?php echo $availableRewards; ?></h2>
                <span>Waiting to be claimed</span>
            </div>
        </section>

        <section class="dashboard-content-grid">

            <div class="content-card activity-card">
                <div class="card-heading">
                    <div>
                        <h3>Recent Activity</h3>
                        <p>Your latest rewards transactions</p>
                    </div>
                    <a href="history.php">View all →</a>
                </div>

                <div class="activity-list">
                    <?php foreach ($activities as $activity): ?>
                        <div class="activity-row">
                            <div class="activity-symbol">✦</div>
                            <div class="activity-details">
                                <strong><?php echo htmlspecialchars($activity[0]); ?></strong>
                                <span><?php echo htmlspecialchars($activity[2]); ?></span>
                            </div>
                            <strong class="<?php echo str_starts_with($activity[1], '-') ? 'negative-points' : 'positive-points'; ?>">
                                <?php echo htmlspecialchars($activity[1]); ?> pts
                            </strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="content-card quick-card">
                <h3>Quick Actions</h3>
                <p>Make the most of your purchases.</p>

                <a href="scan-code.php" class="quick-action">
                    <span>⌕</span>
                    <div>
                        <strong>Redeem Product Code</strong>
                        <small>Earn points from your purchase</small>
                    </div>
                    →
                </a>

                <a href="rewards.php" class="quick-action">
                    <span>◇</span>
                    <div>
                        <strong>Explore Rewards</strong>
                        <small>Discover exciting rewards</small>
                    </div>
                    →
                </a>

                <div class="reward-note">
                    <span>✦</span>
                    <div>
                        <strong>Every point counts!</strong>
                        <p>Keep redeeming your product codes to earn more rewards.</p>
                    </div>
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
