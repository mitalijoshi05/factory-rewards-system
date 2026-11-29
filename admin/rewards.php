
<?php
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

$message = '';
$messageType = 'success';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
    !is_string($token) ||
    !hash_equals($csrfToken, $token)
) {

        $message = 'Invalid request. Please refresh the page.';
        $messageType = 'error';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            // Add or edit reward
            // Add or edit reward
if ($action === 'add' || $action === 'edit') {

    $rewardName = trim($_POST['reward_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
            

                $pointsRequired = filter_var(
                    $_POST['points_required'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $quantity = filter_var(
                    $_POST['quantity_available'] ?? null,
                    FILTER_VALIDATE_INT
                );

               if (
    $rewardName === '' ||
    strlen($rewardName) > 150 ||
    $pointsRequired === false ||
    $pointsRequired === null ||
    $pointsRequired <= 0 ||
    $pointsRequired > 2147483647 ||
    $quantity === false ||
    $quantity === null ||
    $quantity < 0 ||
    $quantity > 2147483647
)  {

                    $message = 'Please enter valid reward details.';
                    $messageType = 'error';

                } else {

                    if ($action === 'add') {

                        $stmt = $pdo->prepare("
                            INSERT INTO rewards
                            (reward_name, description, points_required, quantity_available, status)
                            VALUES (?, ?, ?, ?, 'active')
                        ");

                        $stmt->execute([
                            $rewardName,
                            $description,
                            $pointsRequired,
                            $quantity
                        ]);

                        $message = 'Reward added successfully!';

                    } else {

                        $rewardId = filter_var(
                            $_POST['reward_id'] ?? null,
                            FILTER_VALIDATE_INT
                        );

                        if (!$rewardId || $rewardId <= 0) {

                            $message = 'Invalid reward selected.';
                            $messageType = 'error';

                        } else {

                            $stmt = $pdo->prepare("
                                UPDATE rewards
                                SET reward_name = ?,
                                    description = ?,
                                    points_required = ?,
                                    quantity_available = ?
                                WHERE id = ?
                            ");

                            $stmt->execute([
                                $rewardName,
                                $description,
                                $pointsRequired,
                                $quantity,
                                $rewardId
                            ]);

                            $message = 'Reward updated successfully!';
                        }
                    }
                }

            } elseif ($action === 'toggle') {

                // Activate / deactivate reward
                $rewardId = filter_var(
                    $_POST['reward_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$rewardId || $rewardId <= 0) {

                    $message = 'Invalid reward selected.';
                    $messageType = 'error';

                } else {

                    $stmt = $pdo->prepare("
                        UPDATE rewards
                        SET status = IF(status = 'active', 'inactive', 'active')
                        WHERE id = ?
                    ");

                    $stmt->execute([$rewardId]);

                    $message = 'Reward status updated successfully!';
                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $message = 'Something went wrong. Please try again.';
            $messageType = 'error';
        }
    }
}
// Refresh CSRF token after every POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Search rewards
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT *
        FROM rewards
        WHERE reward_name LIKE ?
        ORDER BY id DESC
    ");

    $stmt->execute(["%$search%"]);

} else {

    $stmt = $pdo->query("
        SELECT *
        FROM rewards
        ORDER BY id DESC
    ");
}

$rewards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dashboard statistics
$totalRewards = (int) $pdo->query("
    SELECT COUNT(*) FROM rewards
")->fetchColumn();

$activeRewards = (int) $pdo->query("
    SELECT COUNT(*) FROM rewards WHERE status = 'active'
")->fetchColumn();

$inactiveRewards = (int) $pdo->query("
    SELECT COUNT(*) FROM rewards WHERE status = 'inactive'
")->fetchColumn();

// Fetch reward for editing
$editReward = null;

if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $stmt = $pdo->prepare("
            SELECT * FROM rewards WHERE id = ?
        ");

        $stmt->execute([$editId]);

        $editReward = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Rewards | Factory Rewards</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        /* Rewards page styling */

        .rewards-content {
            padding: 10px 0;
        }

        .rewards-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin: 20px 0 25px;
        }

        .reward-stat-card {
            background: #ffffff;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
            border: 1px solid #eee;
        }

        .reward-stat-card h3 {
            color: #7b8491;
            font-size: 14px;
            margin: 0 0 12px;
            font-weight: 600;
        }

        .reward-stat-card p {
            color: #172438;
            font-size: 29px;
            font-weight: 700;
            margin: 0;
        }

        .reward-section {
            background: #ffffff;
            padding: 28px;
            border-radius: 16px;
            margin-bottom: 25px;
            border: 1px solid #eee;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .reward-section h2 {
            color: #172438;
            font-size: 22px;
            margin: 0 0 20px;
        }

        .reward-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .reward-form .full-width {
            grid-column: 1 / -1;
        }

        .reward-form label {
            display: block;
            color: #25364b;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .reward-form input,
        .reward-form textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
            outline: none;
            background: #fff;
        }

        .reward-form input:focus,
        .reward-form textarea:focus {
            border-color: #c99443;
            box-shadow: 0 0 0 3px rgba(201,148,67,0.12);
        }

        .reward-form textarea {
            min-height: 90px;
            resize: vertical;
        }

        .reward-btn {
            padding: 11px 19px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            font-family: inherit;
        }

        .reward-primary {
            background: #111e30;
            color: #ffffff;
        }

        .reward-primary:hover {
            background: #24364c;
        }

        .reward-secondary {
            background: #edf0f3;
            color: #26364b;
        }

        .reward-warning {
            background: #fff0d8;
            color: #98651b;
        }

        .reward-success {
            background: #e1f3e7;
            color: #247444;
        }

        .reward-search {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .reward-search input {
            flex: 1;
            min-width: 0;
            padding: 12px;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            font-size: 14px;
        }

        .reward-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .reward-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .reward-table th {
            background: #f4f6f8;
            color: #505b69;
            font-size: 14px;
            font-weight: 700;
            padding: 15px 12px;
            text-align: left;
        }

        .reward-table td {
            padding: 15px 12px;
            color: #25364b;
            font-size: 14px;
            border-bottom: 1px solid #edf0f2;
        }

        .reward-status {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background: #e1f3e7;
            color: #247444;
        }

        .status-inactive {
            background: #eeeeee;
            color: #666666;
        }

        .reward-message {
            padding: 14px 18px;
            border-radius: 9px;
            margin: 15px 0;
            font-size: 14px;
            font-weight: 500;
        }

        .reward-message.success {
            background: #e1f3e7;
            color: #247444;
        }

        .reward-message.error {
            background: #ffe5e5;
            color: #b42318;
        }

        .reward-actions {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .reward-actions form {
            margin: 0;
        }

        .empty-rewards {
            text-align: center !important;
            padding: 28px !important;
            color: #7b8491 !important;
        }

        @media (max-width: 850px) {

            .rewards-stats {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 600px) {

            .reward-form {
                grid-template-columns: 1fr;
            }

            .reward-form .full-width {
                grid-column: auto;
            }

            .reward-section {
                padding: 18px;
            }

            .reward-search {
                flex-wrap: wrap;
            }

        }

    </style>

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <!-- ORIGINAL PROJECT SIDEBAR -->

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

            <a href="rewards.php" class="nav-item active">
                ◇ Manage Rewards
            </a>

            <a href="transactions.php" class="nav-item">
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

        <!-- TOP BAR -->

        <header class="dashboard-topbar">

            <div>
                <p class="topbar-subtitle">FACTORY MANAGEMENT</p>
                <h2>Manage Rewards</h2>
            </div>

            <div class="customer-profile">

                <div class="profile-avatar">A</div>

                <div>
                    <strong>
                        <?= htmlspecialchars($adminName) ?>
                    </strong>

                    <p>System Administrator</p>
                </div>

            </div>

        </header>

        <!-- WELCOME SECTION -->

        <section class="admin-welcome">

            <div>
                <p class="welcome-label">CUSTOMER LOYALTY PROGRAM</p>

                <h1>Manage Rewards ✨</h1>

                <p>
                    Create and manage rewards for your loyal customers.
                </p>
            </div>

        </section>

        <div class="rewards-content">

            <?php if ($message !== ''): ?>

                <div class="reward-message <?= htmlspecialchars($messageType) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <!-- STATISTICS -->

            <section class="rewards-stats">

                <div class="reward-stat-card">

                    <h3>Total Rewards</h3>

                    <p><?= $totalRewards ?></p>

                </div>

                <div class="reward-stat-card">

                    <h3>Active Rewards</h3>

                    <p><?= $activeRewards ?></p>

                </div>

                <div class="reward-stat-card">

                    <h3>Inactive Rewards</h3>

                    <p><?= $inactiveRewards ?></p>

                </div>

            </section>

            <!-- ADD / EDIT REWARD -->

            <section class="reward-section">

                <h2>
                    <?= $editReward ? 'Edit Reward' : 'Add New Reward' ?>
                </h2>

                <form method="POST" action="rewards.php<?= $editReward ? '?edit=' . (int)$editReward['id'] : '' ?>" class="reward-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editReward ? 'edit' : 'add' ?>"
                    >

                    <?php if ($editReward): ?>

                        <input
                            type="hidden"
                            name="reward_id"
                            value="<?= (int)$editReward['id'] ?>"
                        >

                    <?php endif; ?>

                    <div>

                        <label>Reward Name</label>

                        <input
                            type="text"
                            name="reward_name"
                            maxlength="150"
                            required
                            placeholder="e.g. Gift Voucher"
                            value="<?= htmlspecialchars($editReward['reward_name'] ?? '') ?>"
                        >

                    </div>

                    <div>

                        <label>Points Required</label>

                        <input
                            type="number"
                            name="points_required"
                            min="1"
                            required
                            placeholder="e.g. 100"
                            value="<?= htmlspecialchars((string)($editReward['points_required'] ?? '')) ?>"
                        >

                    </div>

                    <div>

                        <label>Available Quantity</label>

                        <input
                            type="number"
                            name="quantity_available"
                            min="0"
                            required
                            placeholder="e.g. 20"
                            value="<?= htmlspecialchars((string)($editReward['quantity_available'] ?? '0')) ?>"
                        >

                    </div>

                    <div class="full-width">

                        <label>Description</label>

                        <textarea
                            name="description"
                            placeholder="Describe the reward..."
                        ><?= htmlspecialchars($editReward['description'] ?? '') ?></textarea>

                    </div>

                    <div class="full-width reward-actions">

                        <button type="submit" class="reward-btn reward-primary">

                            <?= $editReward ? 'Update Reward' : 'Add Reward' ?>

                        </button>

                        <?php if ($editReward): ?>

                            <a href="rewards.php" class="reward-btn reward-secondary">
                                Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            </section>

            <!-- ALL REWARDS TABLE -->

            <section class="reward-section">

                <h2>All Rewards</h2>

                <form method="GET" action="rewards.php" class="reward-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search reward by name..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <button type="submit" class="reward-btn reward-primary">
                        Search
                    </button>

                    <a href="rewards.php" class="reward-btn reward-secondary">
                        Reset
                    </a>

                </form>

                <div class="reward-table-wrapper">

                    <table class="reward-table">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Reward Name</th>
                                <th>Description</th>
                                <th>Points</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($rewards)): ?>

                                <?php foreach ($rewards as $reward): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$reward['id'] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($reward['reward_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($reward['description'] ?? '') ?>
                                        </td>

                                        <td>
                                            <?= (int)$reward['points_required'] ?>
                                        </td>

                                        <td>
                                            <?= (int)$reward['quantity_available'] ?>
                                        </td>

                                        <td>

                                            <span class="reward-status <?= $reward['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">

                                                <?= ucfirst(htmlspecialchars($reward['status'])) ?>

                                            </span>

                                        </td>

                                        <td>

                                            <div class="reward-actions">

                                                <a
                                                    href="rewards.php?edit=<?= (int)$reward['id'] ?>"
                                                    class="reward-btn reward-warning"
                                                >
                                                    Edit
                                                </a>

                                                <form method="POST" action="rewards.php">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= htmlspecialchars($csrfToken) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="toggle"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="reward_id"
                                                        value="<?= (int)$reward['id'] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="reward-btn <?= $reward['status'] === 'active' ? 'reward-secondary' : 'reward-success' ?>"
                                                    >

                                                        <?= $reward['status'] === 'active' ? 'Deactivate' : 'Activate' ?>

                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7" class="empty-rewards">
                                        No rewards found.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

        <!-- FOOTER -->

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. Admin Control Panel.
        </footer>

    </main>

</div>

</body>
</html>
