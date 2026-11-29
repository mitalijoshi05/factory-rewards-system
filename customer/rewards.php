
<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Customer authentication
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../login.php');
    exit;
}

$customerId = (int) $_SESSION['customer_id'];

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Flash message
$message = $_SESSION['reward_message'] ?? '';
$messageType = $_SESSION['reward_message_type'] ?? '';

unset($_SESSION['reward_message'], $_SESSION['reward_message_type']);

// Handle reward claim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $rewardIdInput = $_POST['reward_id'] ?? '';

    try {

        if (
            !is_string($token) ||
            !hash_equals($csrfToken, $token)
        ) {
            throw new RuntimeException(
                'Invalid request. Please refresh the page.'
            );
        }

        if (
            !is_string($rewardIdInput) ||
            filter_var($rewardIdInput, FILTER_VALIDATE_INT) === false ||
            (int) $rewardIdInput <= 0
        ) {
            throw new RuntimeException('Invalid reward selected.');
        }

        $rewardId = (int) $rewardIdInput;

        $pdo->beginTransaction();

        // Lock customer record
        $stmt = $pdo->prepare("
            SELECT points_balance
            FROM customers
            WHERE id = ?
            AND status = 'active'
            FOR UPDATE
        ");

        $stmt->execute([$customerId]);

        $customerRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$customerRecord) {
            throw new RuntimeException(
                'Customer account is unavailable.'
            );
        }

        $currentPoints = (int) $customerRecord['points_balance'];

        // Lock reward record
        $stmt = $pdo->prepare("
            SELECT
                reward_name,
                points_required,
                quantity_available
            FROM rewards
            WHERE id = ?
            AND status = 'active'
            FOR UPDATE
        ");

        $stmt->execute([$rewardId]);

        $rewardRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rewardRecord) {
            throw new RuntimeException(
                'This reward is no longer available.'
            );
        }

        $pointsRequired = (int) $rewardRecord['points_required'];
        $quantityAvailable = (int) $rewardRecord['quantity_available'];

        if ($pointsRequired <= 0) {
            throw new RuntimeException(
                'Invalid reward points configuration.'
            );
        }

        if ($quantityAvailable <= 0) {
            throw new RuntimeException(
                'This reward is out of stock.'
            );
        }

        if ($currentPoints < $pointsRequired) {
            throw new RuntimeException(
                'You do not have enough points.'
            );
        }

        $newBalance = $currentPoints - $pointsRequired;

        // Deduct customer points
        $stmt = $pdo->prepare("
            UPDATE customers
            SET points_balance = ?
            WHERE id = ?
            AND points_balance >= ?
        ");

        $stmt->execute([
            $newBalance,
            $customerId,
            $pointsRequired
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to update your points balance.'
            );
        }

        // Reduce reward quantity
        $stmt = $pdo->prepare("
            UPDATE rewards
            SET quantity_available = quantity_available - 1
            WHERE id = ?
            AND quantity_available > 0
            AND status = 'active'
        ");

        $stmt->execute([$rewardId]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Reward is no longer available.'
            );
        }

        // Insert redemption request
        $stmt = $pdo->prepare("
            INSERT INTO redemptions
            (
                customer_id,
                reward_id,
                points_spent,
                status
            )
            VALUES (?, ?, ?, 'pending')
        ");

        $stmt->execute([
            $customerId,
            $rewardId,
            $pointsRequired
        ]);

        $redemptionId = (int) $pdo->lastInsertId();

        if ($redemptionId <= 0) {
            throw new RuntimeException(
                'Unable to create redemption request.'
            );
        }

        // Insert points transaction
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
            VALUES (?, ?, 'redeem', ?, ?, ?)
        ");

        $description = 'Reward claimed: ' .
            $rewardRecord['reward_name'];

        $stmt->execute([
            $customerId,
            $redemptionId,
            -$pointsRequired,
            $newBalance,
            $description
        ]);

        // Commit all database changes
        $pdo->commit();

        $_SESSION['reward_message'] =
            'Reward claimed successfully! Your request is pending approval.';

        $_SESSION['reward_message_type'] = 'success';

    } catch (RuntimeException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['reward_message'] = $e->getMessage();
        $_SESSION['reward_message_type'] = 'error';

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Keep detailed error in server log only
        error_log(
            'REWARD CLAIM DATABASE ERROR: ' .
            $e->getMessage()
        );

        // Show a safe message to the customer
        $_SESSION['reward_message'] =
            'Unable to process your reward request right now. Please try again later.';

        $_SESSION['reward_message_type'] = 'error';

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'REWARD CLAIM SYSTEM ERROR: ' .
            $e->getMessage()
        );

        $_SESSION['reward_message'] =
            'An unexpected error occurred. Please try again.';

        $_SESSION['reward_message_type'] = 'error';
    }

    // Rotate CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Prevent form resubmission
    header('Location: rewards.php');
    exit;
}

// Fetch customer details
$stmt = $pdo->prepare("
    SELECT name, points_balance, status
    FROM customers
    WHERE id = ?
    AND status = 'active'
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

// Fetch available rewards
$stmt = $pdo->prepare("
    SELECT
        id,
        reward_name,
        description,
        points_required,
        quantity_available
    FROM rewards
    WHERE status = 'active'
    AND quantity_available > 0
    ORDER BY points_required ASC
");

$stmt->execute();

$rewardRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rewards = [];

foreach ($rewardRecords as $record) {

    $rewards[] = [
        'id' => (int) $record['id'],
        'name' => $record['reward_name'],
        'description' => $record['description'] ?? '',
        'points' => (int) $record['points_required'],
        'category' => 'REWARD',
        'icon' => '🎁',
        'quantity' => (int) $record['quantity_available']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Rewards | Factory Rewards</title>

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

            <a href="dashboard.php" class="nav-item">
                ▦ Dashboard
            </a>

            <a href="scan-code.php" class="nav-item">
                ⌕ Scan Product Code
            </a>

            <a href="rewards.php" class="nav-item active">
                ◇ My Rewards
            </a>

            <a href="history.php" class="nav-item">
                ↗ Points History
            </a>

            <a href="profile.php" class="nav-item">
                ◎ My Profile
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="sidebar-help">
                <span>✦</span>
                <strong>Need help?</strong>
                <p>We're here to help you.</p>
            </div>

            <a href="../logout.php" class="logout-link">
                ↪ Log Out
            </a>

        </div>

    </aside>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <div>
                <p class="topbar-subtitle">CUSTOMER PORTAL</p>
                <h2>My Rewards</h2>
            </div>

            <div class="customer-profile">

                <div class="profile-avatar">M</div>

                <div>
                    <strong>
                        <?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?>
                    </strong>

                    <p>Rewards Member</p>
                </div>

            </div>

        </header>

        <section class="rewards-heading">

            <div>
                <p class="welcome-label">REWARDS COLLECTION</p>

                <h1>Something special awaits you.</h1>

                <p>Use your points to claim exciting rewards.</p>
            </div>

            <div class="points-balance">

                <span>✦</span>

                <div>
                    <small>YOUR POINT BALANCE</small>

                    <strong>
                        <?php echo number_format($totalPoints); ?> pts
                    </strong>
                </div>

            </div>

        </section>

        <section class="reward-banner">

            <div>

                <span>YOUR LOYALTY, OUR APPRECIATION</span>

                <h2>Every purchase brings a new possibility.</h2>

                <p>
                    Keep collecting points and unlock more exclusive rewards.
                </p>

                <a href="scan-code.php">Earn More Points →</a>

            </div>

            <div class="banner-decoration">✦</div>

        </section>

        <section class="rewards-list-heading">

            <div>
                <h2>Explore Rewards</h2>
                <p>Choose a reward that makes you happy.</p>
            </div>

        </section>

        <?php if ($message !== ''): ?>

            <p
                role="alert"
                style="color: <?php echo $messageType === 'success' ? 'green' : 'red'; ?>;"
            >
                <?php
                echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

        <?php endif; ?>

        <section class="rewards-grid">

            <?php if (empty($rewards)): ?>

                <p>
                    No rewards are currently available.
                    Please check back later.
                </p>

            <?php else: ?>

                <?php foreach ($rewards as $reward): ?>

                    <?php
                    $canRedeem = $totalPoints >= $reward['points'];
                    ?>

                    <article class="reward-card">

                        <div class="reward-card-top">

                            <span class="reward-category">
                                <?php
                                echo htmlspecialchars(
                                    $reward['category'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </span>

                            <span class="reward-emoji">
                                <?php
                                echo htmlspecialchars(
                                    $reward['icon'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </span>

                        </div>

                        <h3>
                            <?php
                            echo htmlspecialchars(
                                $reward['name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </h3>

                        <p>
                            <?php
                            echo htmlspecialchars(
                                $reward['description'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </p>

                        <div class="reward-card-bottom">

                            <div>

                                <small>POINTS REQUIRED</small>

                                <strong>
                                    <?php
                                    echo number_format($reward['points']);
                                    ?> pts
                                </strong>

                                <small>
                                    <?php echo $reward['quantity']; ?> available
                                </small>

                            </div>

                            <form action="rewards.php" method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php
                                    echo htmlspecialchars(
                                        $csrfToken,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>"
                                >

                                <input
                                    type="hidden"
                                    name="reward_id"
                                    value="<?php echo $reward['id']; ?>"
                                >

                                <button
                                    type="submit"
                                    class="reward-claim-button"
                                    <?php echo $canRedeem ? '' : 'disabled'; ?>
                                >
                                    <?php
                                    echo $canRedeem
                                        ? 'Claim Reward →'
                                        : 'Not Enough Points';
                                    ?>
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>
