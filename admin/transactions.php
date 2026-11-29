
<?php
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// Search and filter
$searchInput = $_GET['search'] ?? '';
$typeInput = $_GET['type'] ?? '';

$search = is_string($searchInput)
    ? trim($searchInput)
    : '';

$type = is_string($typeInput)
    ? trim($typeInput)
    : '';
    // Limit search input length
if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

$allowedTypes = ['earn', 'redeem', 'adjustment'];

if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}

// Transaction statistics
$totalTransactions = (int) $pdo->query("
    SELECT COUNT(*) FROM points_transactions
")->fetchColumn();

$totalEarned = (int) $pdo->query("
    SELECT COALESCE(SUM(points_delta), 0)
    FROM points_transactions
    WHERE transaction_type = 'earn'
")->fetchColumn();

$totalRedeemed = (int) $pdo->query("
    SELECT COALESCE(SUM(ABS(points_delta)), 0)
    FROM points_transactions
    WHERE transaction_type = 'redeem'
")->fetchColumn();

// Fetch transactions
$sql = "
    SELECT
        pt.id,
        pt.transaction_type,
        pt.points_delta,
        pt.balance_after,
        pt.description,
        pt.created_at,
        c.name AS customer_name,
        c.email AS customer_email,
        pc.code_hint,
        rw.reward_name

    FROM points_transactions pt

    LEFT JOIN customers c
        ON pt.customer_id = c.id

    LEFT JOIN product_codes pc
        ON pt.product_code_id = pc.id

    LEFT JOIN redemptions rd
        ON pt.redemption_id = rd.id

    LEFT JOIN rewards rw
        ON rd.reward_id = rw.id

    WHERE 1 = 1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            c.name LIKE ?
            OR c.email LIKE ?
            OR pt.description LIKE ?
            OR rw.reward_name LIKE ?
        )
    ";

    $keyword = "%$search%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($type !== '') {
    $sql .= " AND pt.transaction_type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY pt.created_at DESC, pt.id DESC";


$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transactions | Factory Rewards</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .transactions-content {
            padding: 10px 0;
        }

        .transaction-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin: 20px 0 25px;
        }

        .transaction-stat-card {
            background: #ffffff;
            padding: 23px;
            border-radius: 14px;
            border: 1px solid #eee;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .transaction-stat-card h3 {
            color: #7b8491;
            font-size: 14px;
            margin: 0 0 12px;
        }

        .transaction-stat-card p {
            color: #172438;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
        }

        .transaction-section {
            background: #ffffff;
            padding: 28px;
            border-radius: 16px;
            border: 1px solid #eee;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .transaction-section h2 {
            color: #172438;
            font-size: 22px;
            margin: 0 0 20px;
        }

        .transaction-filters {
            display: flex;
            gap: 12px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .transaction-filters input,
        .transaction-filters select {
            padding: 12px 14px;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            background: #fff;
        }

        .transaction-filters input {
            flex: 1;
            min-width: 180px;
        }

        .transaction-filters input:focus,
        .transaction-filters select:focus {
            border-color: #c99443;
        }

        .transaction-btn {
            padding: 11px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .transaction-primary {
            background: #111e30;
            color: #fff;
        }

        .transaction-secondary {
            background: #edf0f3;
            color: #26364b;
        }

        .transaction-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .transaction-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        .transaction-table th {
            background: #f4f6f8;
            color: #505b69;
            font-size: 13px;
            font-weight: 700;
            padding: 15px 12px;
            text-align: left;
        }

        .transaction-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #edf0f2;
            color: #25364b;
            font-size: 14px;
        }

        .transaction-type {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .type-earn {
            background: #e1f3e7;
            color: #247444;
        }

        .type-redeem {
            background: #fff0d8;
            color: #98651b;
        }

        .type-adjustment {
            background: #e8eafa;
            color: #424d91;
        }

        .points-positive {
            color: #218348;
            font-weight: 700;
        }

        .points-negative {
            color: #c0392b;
            font-weight: 700;
        }

        .empty-transactions {
            text-align: center !important;
            padding: 35px !important;
            color: #7b8491 !important;
        }

        .transaction-subtitle {
            color: #7b8491;
            font-size: 13px;
            margin-top: 4px;
        }

        @media (max-width: 850px) {
            .transaction-stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .transaction-section {
                padding: 18px;
            }
        }

    </style>

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <!-- ORIGINAL ADMIN SIDEBAR -->

    <aside class="dashboard-sidebar">

        <div class="sidebar-brand">
            <span class="brand-star">✦</span>
            FACTORY REWARDS
        </div>

        <p class="sidebar-label">ADMINISTRATION</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-item">
                ▦ Dashboard
            </a>

            <a href="customers.php" class="nav-item">
                ♙ Customers
            </a>

            <a href="products.php" class="nav-item">
                ▣ Products
            </a>

            <a href="codes.php" class="nav-item">
                ⌕ Product Codes
            </a>

            <a href="rewards.php" class="nav-item">
                ◇ Manage Rewards
            </a>

            <a href="transactions.php" class="nav-item active">
                ↗ Transactions
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="sidebar-help">
                <span>✦</span>
                <strong>Factory Control</strong>
                <p>Manage your loyalty program.</p>
            </div>

            <a href="../logout.php" class="logout-link">
                ↪ Log Out
            </a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div>
                <p class="topbar-subtitle">FACTORY MANAGEMENT</p>
                <h2>Transactions</h2>
            </div>

            <div class="customer-profile">

                <div class="profile-avatar">A</div>

                <div>
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                    <p>System Administrator</p>
                </div>

            </div>

        </header>

        <!-- WELCOME SECTION -->

        <section class="admin-welcome">

            <div>

                <p class="welcome-label">POINTS ACTIVITY MONITOR</p>

                <h1>Transaction History ✨</h1>

                <p>
                    Monitor customer points earned, redeemed and adjusted.
                </p>

            </div>

        </section>

        <div class="transactions-content">

            <!-- STATISTICS -->

            <section class="transaction-stats">

                <div class="transaction-stat-card">

                    <h3>Total Transactions</h3>

                    <p><?= number_format($totalTransactions) ?></p>

                </div>

                <div class="transaction-stat-card">

                    <h3>Total Points Earned</h3>

                    <p><?= number_format($totalEarned) ?></p>

                </div>

                <div class="transaction-stat-card">

                    <h3>Total Points Redeemed</h3>

                    <p><?= number_format($totalRedeemed) ?></p>

                </div>

            </section>

            <!-- TRANSACTION TABLE -->

            <section class="transaction-section">

                <h2>All Transactions</h2>

                <form method="GET" action="transactions.php" class="transaction-filters">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search customer, email or description..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <select name="type">

                        <option value="">All Transaction Types</option>

                        <option value="earn" <?= $type === 'earn' ? 'selected' : '' ?>>
                            Earn
                        </option>

                        <option value="redeem" <?= $type === 'redeem' ? 'selected' : '' ?>>
                            Redeem
                        </option>

                        <option value="adjustment" <?= $type === 'adjustment' ? 'selected' : '' ?>>
                            Adjustment
                        </option>

                    </select>

                    <button type="submit" class="transaction-btn transaction-primary">
                        Apply Filters
                    </button>

                    <a href="transactions.php" class="transaction-btn transaction-secondary">
                        Reset
                    </a>

                </form>

                <div class="transaction-table-wrapper">

                    <table class="transaction-table">

                        <thead>

                            <tr>
                                <th>Transaction ID</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Details</th>
                                <th>Points</th>
                                <th>Balance After</th>
                                <th>Date & Time</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($transactions)): ?>

                                <?php foreach ($transactions as $transaction): ?>

                                    <?php
                                    $points = (int)$transaction['points_delta'];

                                    $typeClass = 'type-' . $transaction['transaction_type'];

                                    $pointsClass = $points >= 0
                                        ? 'points-positive'
                                        : 'points-negative';

                                    $details = $transaction['description'] ?? '';

                                    if (!empty($transaction['reward_name'])) {
                                        $details = 'Reward: ' . $transaction['reward_name'];
                                    } elseif (!empty($transaction['code_hint'])) {
                                        $details = 'Product code ending in ' . $transaction['code_hint'];
                                    }

                                    if ($details === '') {
                                        $details = 'Points transaction';
                                    }
                                    ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$transaction['id'] ?>
                                        </td>

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars($transaction['customer_name'] ?? 'Unknown Customer') ?>
                                            </strong>

                                            <p class="transaction-subtitle">
                                                <?= htmlspecialchars($transaction['customer_email'] ?? '') ?>
                                            </p>

                                        </td>

                                        <td>

                                            <span class="transaction-type <?= htmlspecialchars($typeClass) ?>">
                                                <?= htmlspecialchars($transaction['transaction_type']) ?>
                                            </span>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars($details) ?>
                                        </td>

                                        <td class="<?= $pointsClass ?>">
                                            <?= $points > 0 ? '+' : '' ?><?= number_format($points) ?>
                                        </td>

                                        <td>
                                            <?= number_format((int)$transaction['balance_after']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(date('d M Y, h:i A', strtotime($transaction['created_at']))) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7" class="empty-transactions">
                                        No transactions found.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. Admin Control Panel.
        </footer>

    </main>

</div>

</body>
</html>
