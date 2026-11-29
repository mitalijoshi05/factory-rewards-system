
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Customer authentication
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];

// Fetch logged-in customer details
$stmt = $pdo->prepare("
    SELECT name, points_balance
    FROM customers
    WHERE id = ? AND status = 'active'
");

$stmt->execute([$customerId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../login.php');
    exit;
}

$customerName = $customer['name'];
$totalPoints = (int) $customer['points_balance'];

// Fetch customer's actual transactions
$stmt = $pdo->prepare("
    SELECT
        id,
        transaction_type,
        points_delta,
        description,
        created_at
    FROM points_transactions
    WHERE customer_id = ?
    ORDER BY created_at DESC, id DESC
");

$stmt->execute([$customerId]);

$transactionRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$transactions = [];

foreach ($transactionRecords as $record) {

    $transactionType = $record['transaction_type'];
    $points = (int) $record['points_delta'];

    if ($transactionType === 'earn') {
        $typeLabel = 'Earned';
        $title = 'Points Earned';
    } elseif ($transactionType === 'redeem') {
        $typeLabel = 'Spent';
        $title = 'Reward Redeemed';
    } else {
        $typeLabel = 'Adjustment';
        $title = 'Points Adjustment';
    }

    $transactions[] = [
        'title' => $title,
        'description' => $record['description'] ?? '',
        'date' => date('d M Y', strtotime($record['created_at'])),
        'type' => $typeLabel,
        'points' => abs($points),
        'status' => 'Completed'
    ];
}

// Calculate actual earned and spent points
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            CASE WHEN transaction_type = 'earn'
            THEN points_delta ELSE 0 END
        ), 0) AS total_earned,

        COALESCE(SUM(
            CASE WHEN transaction_type = 'redeem'
            THEN ABS(points_delta) ELSE 0 END
        ), 0) AS total_spent

    FROM points_transactions
    WHERE customer_id = ?
");

$stmt->execute([$customerId]);

$totals = $stmt->fetch(PDO::FETCH_ASSOC);

$totalEarned = (int) $totals['total_earned'];
$totalSpent = (int) $totals['total_spent'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Points History | Factory Rewards</title>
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
            <a href="history.php" class="nav-item active">↗ Points History</a>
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
                <h2>Points History</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">M</div>
                <div>
                    <strong><?php echo htmlspecialchars($customerName); ?></strong>
                    <p>Rewards Member</p>
                </div>
            </div>
        </header>

        <section class="history-welcome">
            <p class="welcome-label">YOUR REWARDS ACTIVITY</p>
            <h1>Every point has a story.</h1>
            <p>Track the points you have earned and redeemed.</p>
        </section>

        <section class="history-summary">

            <div class="history-summary-card">
                <span class="summary-icon">✦</span>
                <p>Available Balance</p>
                <h2><?php echo number_format($totalPoints); ?></h2>
                <small>Current reward points</small>
            </div>

            <div class="history-summary-card">
                <span class="summary-icon">↗</span>
                <p>Total Points Earned</p>
                <h2><?php echo number_format($totalEarned); ?></h2>
                <small class="earned-label">Points collected</small>
            </div>

            <div class="history-summary-card">
                <span class="summary-icon">↙</span>
                <p>Total Points Spent</p>
                <h2><?php echo number_format($totalSpent); ?></h2>
                <small>Points redeemed</small>
            </div>

        </section>

        <section class="history-table-card">

            <div class="history-table-heading">
                <div>
                    <h2>Transaction History</h2>
                    <p>A complete record of your reward activity.</p>
                </div>
                <span class="transaction-count">
                    <?php echo count($transactions); ?> Transactions
                </span>
            </div>

            <div class="history-table-wrapper">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>TRANSACTION</th>
                            <th>DATE</th>
                            <th>TYPE</th>
                            <th>POINTS</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($transaction["title"]); ?>
                                    </strong>
                                    <small>
                                        <?php echo htmlspecialchars($transaction["description"]); ?>
                                    </small>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($transaction["date"]); ?>
                                </td>

                                <td>
                                    <span class="transaction-type <?php echo strtolower($transaction["type"]); ?>">
                                        <?php echo htmlspecialchars($transaction["type"]); ?>
                                    </span>
                                </td>

                                <td class="<?php echo $transaction["type"] === "Spent" ? "negative-points" : "positive-points"; ?>">
                                    <?php echo $transaction["type"] === "Spent" ? "-" : "+"; ?>
                                    <?php echo number_format($transaction["points"]); ?> pts
                                </td>

                                <td>
                                    <span class="transaction-status">
                                        <?php echo htmlspecialchars($transaction["status"]); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </section>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. All rights reserved.
        </footer>

    </main>
</div>

</body>
</html>
