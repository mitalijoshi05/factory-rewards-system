
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Flash message
$message = $_SESSION['redemption_message'] ?? '';
$messageType = $_SESSION['redemption_message_type'] ?? '';
unset($_SESSION['redemption_message'], $_SESSION['redemption_message_type']);

// Search and filter
$searchInput = $_GET['search'] ?? '';
$statusInput = $_GET['status'] ?? '';

$search = is_string($searchInput) ? trim($searchInput) : '';
$status = is_string($statusInput) ? trim($statusInput) : '';

if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

$allowedStatuses = ['pending', 'approved', 'rejected', 'fulfilled', 'cancelled'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// Handle approve / reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $redemptionId = filter_var(
        $_POST['redemption_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $action = $_POST['action'] ?? '';

    try {

        if (
            !is_string($token) ||
            !hash_equals($csrfToken, $token)
        ) {
            throw new RuntimeException('Invalid request. Please refresh the page.');
        }

        if (
            $redemptionId === false ||
            $redemptionId === null ||
            $redemptionId <= 0
        ) {
            throw new RuntimeException('Invalid redemption request.');
        }

        if (!in_array($action, ['approve', 'reject'], true)) {
            throw new RuntimeException('Invalid action.');
        }

        $pdo->beginTransaction();

        // Lock redemption record
        $stmt = $pdo->prepare("
            SELECT id, customer_id, reward_id, points_spent, status
            FROM redemptions
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$redemptionId]);

        $redemption = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$redemption) {
            throw new RuntimeException('Redemption request not found.');
        }

        if ($redemption['status'] !== 'pending') {
            throw new RuntimeException('This request has already been processed.');
        }

        if ($action === 'approve') {

            $stmt = $pdo->prepare("
                UPDATE redemptions
                SET status = 'approved'
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$redemptionId]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Unable to approve this request.');
            }

            $successMessage = 'Reward request approved successfully.';

        } else {

            // Lock customer record
            $stmt = $pdo->prepare("
                SELECT points_balance
                FROM customers
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->execute([$redemption['customer_id']]);

            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$customer) {
                throw new RuntimeException('Customer record not found.');
            }

            // Lock reward record
            $stmt = $pdo->prepare("
                SELECT reward_name
                FROM rewards
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->execute([$redemption['reward_id']]);

            $reward = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$reward) {
                throw new RuntimeException('Reward record not found.');
            }

            $pointsRefund = (int)$redemption['points_spent'];
            $newBalance = (int)$customer['points_balance'] + $pointsRefund;

            // Refund customer points
            $stmt = $pdo->prepare("
                UPDATE customers
                SET points_balance = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $newBalance,
                $redemption['customer_id']
            ]);

            // Restore reward stock
            $stmt = $pdo->prepare("
                UPDATE rewards
                SET quantity_available = quantity_available + 1
                WHERE id = ?
            ");
            $stmt->execute([$redemption['reward_id']]);

            // Mark request as rejected
            $stmt = $pdo->prepare("
                UPDATE redemptions
                SET status = 'rejected'
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$redemptionId]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Unable to reject this request.');
            }

            // Record refunded points
            $stmt = $pdo->prepare("
                INSERT INTO points_transactions
                (
                    customer_id,
                    redemption_id,
                    transaction_type,
                    points_delta,
                    balance_after,
                    description
                )
                VALUES (?, ?, 'adjustment', ?, ?, ?)
            ");

            $stmt->execute([
                $redemption['customer_id'],
                $redemptionId,
                $pointsRefund,
                $newBalance,
                'Refund for rejected reward: ' . $reward['reward_name']
            ]);

            $successMessage = 'Request rejected. Customer points refunded and reward stock restored.';
        }

        $pdo->commit();

        $_SESSION['redemption_message'] = $successMessage;
        $_SESSION['redemption_message_type'] = 'success';

    } catch (RuntimeException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['redemption_message'] = $e->getMessage();
        $_SESSION['redemption_message_type'] = 'error';

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Redemption management error: ' . $e->getMessage());

        $_SESSION['redemption_message'] = 'A database error occurred. Please try again.';
        $_SESSION['redemption_message_type'] = 'error';
    }

    // Refresh CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header('Location: redemptions.php');
    exit;
}

// Redemption statistics
$totalRequests = (int)$pdo->query("
    SELECT COUNT(*) FROM redemptions
")->fetchColumn();

$pendingRequests = (int)$pdo->query("
    SELECT COUNT(*) FROM redemptions
    WHERE status = 'pending'
")->fetchColumn();

$approvedRequests = (int)$pdo->query("
    SELECT COUNT(*) FROM redemptions
    WHERE status IN ('approved', 'fulfilled')
")->fetchColumn();

$rejectedRequests = (int)$pdo->query("
    SELECT COUNT(*) FROM redemptions
    WHERE status = 'rejected'
")->fetchColumn();

// Fetch redemption requests
$sql = "
    SELECT
        rd.id,
        rd.points_spent,
        rd.status,
        rd.created_at,
        c.name AS customer_name,
        c.email AS customer_email,
        rw.reward_name
    FROM redemptions rd
    LEFT JOIN customers c ON rd.customer_id = c.id
    LEFT JOIN rewards rw ON rd.reward_id = rw.id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            c.name LIKE ?
            OR c.email LIKE ?
            OR rw.reward_name LIKE ?
        )
    ";

    $keyword = '%' . $search . '%';

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($status !== '') {
    $sql .= " AND rd.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY rd.created_at DESC, rd.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$redemptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reward Requests | Factory Rewards</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .redemptions-content {
            padding: 10px 0;
        }

        .redemption-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin: 20px 0 25px;
        }

        .redemption-stat-card {
            background: #ffffff;
            padding: 23px;
            border-radius: 14px;
            border: 1px solid #eee;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .redemption-stat-card h3 {
            color: #7b8491;
            font-size: 14px;
            margin: 0 0 12px;
        }

        .redemption-stat-card p {
            color: #172438;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
        }

        .redemption-section {
            background: #ffffff;
            padding: 28px;
            border-radius: 16px;
            border: 1px solid #eee;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .redemption-section h2 {
            color: #172438;
            font-size: 22px;
            margin: 0 0 20px;
        }

        .redemption-filters {
            display: flex;
            gap: 12px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .redemption-filters input,
        .redemption-filters select {
            padding: 12px 14px;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            background: #fff;
        }

        .redemption-filters input {
            flex: 1;
            min-width: 180px;
        }

        .redemption-filters input:focus,
        .redemption-filters select:focus {
            border-color: #c99443;
        }

        .redemption-btn {
            padding: 9px 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            font-family: inherit;
        }

        .redemption-primary {
            background: #111e30;
            color: #fff;
        }

        .redemption-secondary {
            background: #edf0f3;
            color: #26364b;
        }

        .redemption-approve {
            background: #e1f3e7;
            color: #247444;
        }

        .redemption-reject {
            background: #fde8e7;
            color: #b83232;
        }

        .redemption-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .redemption-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        .redemption-table th {
            background: #f4f6f8;
            color: #505b69;
            font-size: 13px;
            font-weight: 700;
            padding: 15px 12px;
            text-align: left;
        }

        .redemption-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #edf0f2;
            color: #25364b;
            font-size: 14px;
        }

        .redemption-status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff0d8;
            color: #98651b;
        }

        .status-approved,
        .status-fulfilled {
            background: #e1f3e7;
            color: #247444;
        }

        .status-rejected,
        .status-cancelled {
            background: #fde8e7;
            color: #b83232;
        }

        .redemption-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .redemption-actions form {
            margin: 0;
        }

        .redemption-points {
            color: #c0392b;
            font-weight: 700;
        }

        .redemption-subtitle {
            color: #7b8491;
            font-size: 13px;
            margin-top: 4px;
        }

        .empty-redemptions {
            text-align: center !important;
            padding: 35px !important;
            color: #7b8491 !important;
        }

        .redemption-message {
            padding: 14px 18px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .redemption-message.success {
            background: #e1f3e7;
            color: #247444;
        }

        .redemption-message.error {
            background: #fde8e7;
            color: #b83232;
        }

        @media (max-width: 1000px) {
            .redemption-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .redemption-stats {
                grid-template-columns: 1fr;
            }

            .redemption-section {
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

            <a href="transactions.php" class="nav-item">
                ↗ Transactions
            </a>

            <a href="redemptions.php" class="nav-item active">
                🎁 Reward Requests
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
                <h2>Reward Requests</h2>
            </div>

            <div class="customer-profile">

                <div class="profile-avatar">A</div>

                <div>
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                    <p>System Administrator</p>
                </div>

            </div>

        </header>

        <section class="admin-welcome">

            <div>
                <p class="welcome-label">REWARD CLAIM MONITOR</p>

                <h1>Reward Requests ✨</h1>

                <p>
                    Review customer reward claims and manage approval requests.
                </p>
            </div>

        </section>

        <div class="redemptions-content">

            <?php if ($message !== ''): ?>
                <div class="redemption-message <?= htmlspecialchars($messageType) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- STATISTICS -->

            <section class="redemption-stats">

                <div class="redemption-stat-card">
                    <h3>Total Requests</h3>
                    <p><?= number_format($totalRequests) ?></p>
                </div>

                <div class="redemption-stat-card">
                    <h3>Pending Requests</h3>
                    <p><?= number_format($pendingRequests) ?></p>
                </div>

                <div class="redemption-stat-card">
                    <h3>Approved / Fulfilled</h3>
                    <p><?= number_format($approvedRequests) ?></p>
                </div>

                <div class="redemption-stat-card">
                    <h3>Rejected Requests</h3>
                    <p><?= number_format($rejectedRequests) ?></p>
                </div>

            </section>

            <!-- REQUEST TABLE -->

            <section class="redemption-section">

                <h2>All Reward Requests</h2>

                <form method="GET" action="redemptions.php" class="redemption-filters">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search customer, email or reward..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <select name="status">

                        <option value="">All Statuses</option>

                        <?php foreach ($allowedStatuses as $option): ?>
                            <option
                                value="<?= htmlspecialchars($option) ?>"
                                <?= $status === $option ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars(ucfirst($option)) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button type="submit" class="redemption-btn redemption-primary">
                        Apply Filters
                    </button>

                    <a href="redemptions.php" class="redemption-btn redemption-secondary">
                        Reset
                    </a>

                </form>

                <div class="redemption-table-wrapper">

                    <table class="redemption-table">

                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Customer</th>
                                <th>Reward</th>
                                <th>Points Spent</th>
                                <th>Status</th>
                                <th>Request Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($redemptions)): ?>

                                <?php foreach ($redemptions as $redemption): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$redemption['id'] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($redemption['customer_name'] ?? 'Unknown Customer') ?>
                                            </strong>

                                            <p class="redemption-subtitle">
                                                <?= htmlspecialchars($redemption['customer_email'] ?? '') ?>
                                            </p>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($redemption['reward_name'] ?? 'Unavailable Reward') ?>
                                        </td>

                                        <td class="redemption-points">
                                            <?= number_format((int)$redemption['points_spent']) ?>
                                        </td>

                                        <td>
                                            <?php
                                            $statusClass = 'status-' . $redemption['status'];
                                            ?>

                                            <span class="redemption-status <?= htmlspecialchars($statusClass) ?>">
                                                <?= htmlspecialchars($redemption['status']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(date(
                                                'd M Y, h:i A',
                                                strtotime($redemption['created_at'])
                                            )) ?>
                                        </td>

                                        <td>

                                            <?php if ($redemption['status'] === 'pending'): ?>

                                                <div class="redemption-actions">

                                                    <form method="POST" action="redemptions.php"
                                                        onsubmit="return confirm('Are you sure you want to approve this request?');">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= htmlspecialchars($csrfToken) ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="redemption_id"
                                                            value="<?= (int)$redemption['id'] ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="approve"
                                                        >

                                                        <button type="submit"
                                                            class="redemption-btn redemption-approve">
                                                            Approve
                                                        </button>

                                                    </form>

                                                    <form method="POST" action="redemptions.php"
                                                        onsubmit="return confirm('Reject this request and refund the customer points?');">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= htmlspecialchars($csrfToken) ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="redemption_id"
                                                            value="<?= (int)$redemption['id'] ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="reject"
                                                        >

                                                        <button type="submit"
                                                            class="redemption-btn redemption-reject">
                                                            Reject
                                                        </button>

                                                    </form>

                                                </div>

                                            <?php else: ?>

                                                <span class="redemption-subtitle">
                                                    No action available
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="empty-redemptions">
                                        No reward requests found.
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
