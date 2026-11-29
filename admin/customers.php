
<?php
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';

    } else {

        $customerId = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';

        if (!$customerId || !in_array($action, ['block', 'unblock'], true)) {
            $message = 'Invalid customer request.';
            $messageType = 'error';

        } else {
            try {
                $newStatus = $action === 'block' ? 'blocked' : 'active';

                $stmt = $pdo->prepare(
                    "UPDATE customers SET status = ? WHERE id = ?"
                );

                $stmt->execute([$newStatus, $customerId]);

                if ($stmt->rowCount() > 0) {
                    $message = $action === 'block'
                        ? 'Customer blocked successfully.'
                        : 'Customer activated successfully.';
                    $messageType = 'success';
                } else {
                    $check = $pdo->prepare(
                        "SELECT status FROM customers WHERE id = ?"
                    );
                    $check->execute([$customerId]);
                    $currentStatus = $check->fetchColumn();

                    if ($currentStatus === $newStatus) {
                        $message = 'Customer status is already updated.';
                        $messageType = 'success';
                    } else {
                        $message = 'Customer not found.';
                        $messageType = 'error';
                    }
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = 'Unable to update customer status.';
                $messageType = 'error';
            }
        }
    }

    // Refresh CSRF token after every POST request
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$search = trim($_GET['search'] ?? '');

try {

    $sql = "SELECT id, name, email, phone, points_balance, status, created_at
            FROM customers";

    $params = [];

    if ($search !== '') {
        $sql .= " WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?";
        $term = '%' . $search . '%';
        $params = [$term, $term, $term];
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();

    $totalCustomers = (int) $pdo->query(
        "SELECT COUNT(*) FROM customers"
    )->fetchColumn();

    $activeCustomers = (int) $pdo->query(
        "SELECT COUNT(*) FROM customers WHERE status = 'active'"
    )->fetchColumn();

    $blockedCustomers = (int) $pdo->query(
        "SELECT COUNT(*) FROM customers WHERE status = 'blocked'"
    )->fetchColumn();

} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Unable to load customer data. Please check the database.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers | Factory Rewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .customers-heading {
            margin: 30px 0 24px;
        }

        .customers-heading h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .customers-heading p {
            color: #788ba5;
        }

        .customer-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .customer-summary-card,
        .customers-table-card {
            background: #fff;
            border: 1px solid #e9e6e0;
            border-radius: 16px;
            padding: 22px;
        }

        .customer-summary-card p {
            color: #788ba5;
            margin-bottom: 10px;
        }

        .customer-summary-card h2 {
            font-size: 28px;
            color: #111e30;
        }

        .customer-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .customer-search {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 480px;
        }

        .customer-search input {
            flex: 1;
            min-width: 0;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 9px;
            font-size: 14px;
        }

        .customer-search button {
            background: #152337;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 12px 20px;
            cursor: pointer;
        }

        .customer-table-wrap {
            overflow-x: auto;
        }

        .customer-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
        }

        .customer-table th {
            text-align: left;
            padding: 15px 12px;
            color: #71829a;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .6px;
            border-bottom: 1px solid #eee;
        }

        .customer-table td {
            padding: 17px 12px;
            border-bottom: 1px solid #f0efec;
            font-size: 13px;
            color: #26364b;
        }

        .customer-table tr:last-child td {
            border-bottom: none;
        }

        .customer-status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-active {
            background: #e5f5e9;
            color: #258044;
        }

        .status-blocked {
            background: #fdeaea;
            color: #bd4141;
        }

        .customer-action {
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
            font-size: 12px;
            cursor: pointer;
            font-weight: 600;
        }

        .block-button {
            background: #fff0ed;
            color: #c34d3f;
        }

        .unblock-button {
            background: #e5f5e9;
            color: #258044;
        }

        .customer-alert {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 9px;
            font-size: 14px;
        }

        .customer-alert.success {
            background: #e5f5e9;
            color: #258044;
        }

        .customer-alert.error {
            background: #fdeaea;
            color: #bd4141;
        }

        .empty-customers {
            text-align: center;
            padding: 35px;
            color: #788ba5;
        }

        @media(max-width: 700px) {
            .customer-summary {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <aside class="dashboard-sidebar">

        <div class="sidebar-brand">
            <span class="brand-star">✦</span>
            FACTORY REWARDS
        </div>

        <p class="sidebar-label">ADMINISTRATION</p>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">▦ Dashboard</a>
            <a href="customers.php" class="nav-item active">♙ Customers</a>
            <a href="products.php" class="nav-item">▣ Products</a>
            <a href="codes.php" class="nav-item">⌕ Product Codes</a>
            <a href="rewards.php" class="nav-item">◇ Manage Rewards</a>
            <a href="transactions.php" class="nav-item">↗ Transactions</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-help">
                <span>✦</span>
                <strong>Factory Control</strong>
                <p>Manage your loyalty program.</p>
            </div>

            <a href="../logout.php" class="logout-link">↪ Log Out</a>
        </div>

    </aside>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div>
                <p class="topbar-subtitle">FACTORY MANAGEMENT</p>
                <h2>Customer Management</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">A</div>
                <div>
                    <strong><?php echo htmlspecialchars($adminName); ?></strong>
                    <p>System Administrator</p>
                </div>
            </div>

        </header>

        <section class="customers-heading">
            <h1>Registered Customers</h1>
            <p>View and manage customers enrolled in your rewards program.</p>
        </section>

        <?php if ($message !== ''): ?>
            <div class="customer-alert <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <section class="customer-summary">

            <div class="customer-summary-card">
                <p>Total Customers</p>
                <h2><?php echo number_format($totalCustomers); ?></h2>
            </div>

            <div class="customer-summary-card">
                <p>Active Customers</p>
                <h2><?php echo number_format($activeCustomers); ?></h2>
            </div>

            <div class="customer-summary-card">
                <p>Blocked Customers</p>
                <h2><?php echo number_format($blockedCustomers); ?></h2>
            </div>

        </section>

        <section class="customers-table-card">

            <div class="customer-toolbar">

                <div>
                    <h3>Customer Directory</h3>
                    <p style="color:#788ba5; font-size:13px; margin-top:5px;">
                        Registered customer details and reward balances
                    </p>
                </div>

                <form method="GET" action="customers.php" class="customer-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search name, email or phone..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                    <button type="submit">Search</button>

                </form>

            </div>

            <div class="customer-table-wrap">

                <table class="customer-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Points</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($customers) > 0): ?>

                            <?php foreach ($customers as $customer): ?>

                                <tr>

                                    <td>#<?php echo (int)$customer['id']; ?></td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($customer['name']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($customer['email']); ?>
                                        <br>
                                        <span style="color:#788ba5;">
                                            <?php echo htmlspecialchars($customer['phone'] ?? 'Not provided'); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo number_format((int)$customer['points_balance']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="customer-status <?php echo $customer['status'] === 'active' ? 'status-active' : 'status-blocked'; ?>">
                                            <?php echo htmlspecialchars(ucfirst($customer['status'])); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                            echo $customer['created_at']
                                                ? htmlspecialchars(date('d M Y', strtotime($customer['created_at'])))
                                                : '—';
                                        ?>
                                    </td>

                                    <td>

                                        <form method="POST" action="customers.php<?php echo $search !== '' ? '?search=' . urlencode($search) : ''; ?>"
                                              onsubmit="return confirm('Are you sure you want to change this customer status?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                            <input type="hidden" name="customer_id"
                                                   value="<?php echo (int)$customer['id']; ?>">

                                            <?php if ($customer['status'] === 'active'): ?>

                                                <button class="customer-action block-button"
                                                        type="submit" name="action" value="block">
                                                    Block
                                                </button>

                                            <?php else: ?>

                                                <button class="customer-action unblock-button"
                                                        type="submit" name="action" value="unblock">
                                                    Unblock
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty-customers">
                                    No customers found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. Admin Control Panel.
        </footer>

    </main>

</div>

</body>
</html>
