

<?php
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

try {

    $stats = [];

    $stmt = $pdo->query("SELECT COUNT(*) FROM customers");
    $stats['customers'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM products WHERE status = 'active'"
    );
    $stats['products'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM product_codes");
    $stats['generated_codes'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM product_codes WHERE status = 'redeemed'"
    );
    $stats['redeemed_codes'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(points_delta), 0)
         FROM points_transactions
         WHERE transaction_type = 'earn'"
    );
    $stats['points_distributed'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT pt.description, c.name, pt.created_at
         FROM points_transactions pt
         LEFT JOIN customers c ON c.id = pt.customer_id
         ORDER BY pt.created_at DESC
         LIMIT 5"
    );

    $activities = [];

    while ($row = $stmt->fetch()) {
        $activities[] = [
            $row['description'] ?: 'Points transaction',
            $row['name'] ?: 'Customer',
            date('d M Y', strtotime($row['created_at']))
        ];
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Unable to load dashboard data. Please check the database.');
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Factory Rewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
            <a href="dashboard.php" class="nav-item active">▦ Dashboard</a>
            <a href="customers.php" class="nav-item">♙ Customers</a>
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
                <h2>Admin Dashboard</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">A</div>
                <div>
                    <strong><?php echo htmlspecialchars($adminName); ?></strong>
                    <p>System Administrator</p>
                </div>
            </div>

        </header>

        <section class="admin-welcome">

            <div>
                <p class="welcome-label">OVERVIEW & ANALYTICS</p>
                <h1>Welcome back, Administrator! ✨</h1>
                <p>Here's what's happening with your rewards program.</p>
            </div>

        </section>

        <section class="admin-stats-grid">

            <div class="stat-card">
                <div class="stat-icon">♙</div>
                <p>Total Customers</p>
                <h2><?php echo number_format($stats["customers"]); ?></h2>
                <span>Registered members</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">▣</div>
                <p>Total Products</p>
                <h2><?php echo number_format($stats["products"]); ?></h2>
                <span>Active product listings</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⌕</div>
                <p>Generated Codes</p>
                <h2><?php echo number_format($stats["generated_codes"]); ?></h2>
                <span>Unique product codes</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✓</div>
                <p>Redeemed Codes</p>
                <h2><?php echo number_format($stats["redeemed_codes"]); ?></h2>
                <span>Successfully verified</span>
            </div>

        </section>

        <section class="admin-points-card">
            <div>
                <p>TOTAL REWARD POINTS DISTRIBUTED</p>
                <h2><?php echo number_format($stats["points_distributed"]); ?></h2>
                <span>Points awarded to customers through the loyalty program</span>
            </div>
            <div class="admin-points-icon">✦</div>
        </section>

        <section class="dashboard-content-grid">

            <div class="content-card activity-card">

                <div class="card-heading">
                    <div>
                        <h3>Recent System Activity</h3>
                        <p>Latest events across your platform</p>
                    </div>
                </div>

                <div class="activity-list">

                    <?php foreach ($activities as $activity): ?>

                        <div class="activity-row">

                            <div class="activity-symbol">✦</div>

                            <div class="activity-details">
                                <strong><?php echo htmlspecialchars($activity[0]); ?></strong>
                                <span><?php echo htmlspecialchars($activity[1]); ?></span>
                            </div>

                            <span class="admin-activity-date">
                                <?php echo htmlspecialchars($activity[2]); ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <div class="content-card admin-quick-card">

                <h3>Quick Management</h3>
                <p>Manage important parts of your program.</p>

                <a href="customers.php" class="quick-action">
                    <span>♙</span>
                    <div>
                        <strong>Manage Customers</strong>
                        <small>View registered customers</small>
                    </div>
                    →
                </a>

                <a href="products.php" class="quick-action">
                    <span>▣</span>
                    <div>
                        <strong>Manage Products</strong>
                        <small>Add and update products</small>
                    </div>
                    →
                </a>

                <a href="codes.php" class="quick-action">
                    <span>⌕</span>
                    <div>
                        <strong>Generate Product Codes</strong>
                        <small>Create unique reward codes</small>
                    </div>
                    →
                </a>

                <a href="rewards.php" class="quick-action">
                    <span>◇</span>
                    <div>
                        <strong>Manage Rewards</strong>
                        <small>Create customer rewards</small>
                    </div>
                    →
                </a>

            </div>

        </section>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. Admin Control Panel.
        </footer>

    </main>

</div>

</body>
</html>
