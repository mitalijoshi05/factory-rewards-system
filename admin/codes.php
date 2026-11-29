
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
$messageType = 'error';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch generated codes once after redirect
$generatedCodes = $_SESSION['generated_codes'] ?? [];
unset($_SESSION['generated_codes']);

try {
    $stmt = $pdo->query(
        "SELECT id, product_name, sku, points_per_box
         FROM products
         WHERE status = 'active'
         ORDER BY product_name ASC"
    );

    $products = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Unable to load products.');
}

// Generate product codes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    // Verify CSRF token safely
    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $message = 'Invalid request. Please refresh the page.';

    } else {

        $productId = filter_var(
            $_POST['product_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (
            !$productId ||
            !$quantity ||
            $quantity < 1 ||
            $quantity > 500
        ) {

            $message = 'Please select a product and enter quantity between 1 and 500.';

        } else {

            try {

                // Verify selected product is active
                $stmt = $pdo->prepare(
                    "SELECT id, product_name, points_per_box
                     FROM products
                     WHERE id = ? AND status = 'active'
                     LIMIT 1"
                );

                $stmt->execute([$productId]);
                $product = $stmt->fetch();

                if (!$product) {

                    $message = 'Selected product is not available.';

                } else {

                    $pdo->beginTransaction();

                    $insert = $pdo->prepare(
                        "INSERT INTO product_codes
                         (product_id, code_hash, code_hint)
                         VALUES (?, ?, ?)"
                    );

                    $newCodes = [];

                    for ($i = 0; $i < $quantity; $i++) {

                        $saved = false;

                        // Retry if a duplicate code occurs
                        for ($attempt = 0; $attempt < 3; $attempt++) {

                            $rawCode = 'FR-' . strtoupper(
                                bin2hex(random_bytes(8))
                            );

                            $codeHash = hash(
                                'sha256',
                                strtoupper(trim($rawCode))
                            );

                            $codeHint = substr($rawCode, -4);

                            try {

                                $insert->execute([
                                    $productId,
                                    $codeHash,
                                    $codeHint
                                ]);

                                $saved = true;
                                break;

                            } catch (PDOException $e) {

                                if ($e->getCode() !== '23000') {
                                    throw $e;
                                }
                            }
                        }

                        if (!$saved) {
                            throw new Exception(
                                'Unable to generate a unique code. Please try again.'
                            );
                        }

                        $newCodes[] = $rawCode;
                    }

                    // Save all generated codes together
                    $pdo->commit();

                    // Store raw codes temporarily for one-time display
                    $_SESSION['generated_codes'] = [
                        'product_name' => $product['product_name'],
                        'points' => $product['points_per_box'],
                        'codes' => $newCodes
                    ];

                    // Refresh CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    // Prevent form resubmission
                    header('Location: codes.php?generated=1');
                    exit;
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());

                $message = 'Something went wrong while generating codes. Please try again.';
            }
        }
    }

    // Refresh token after POST attempt
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Codes | Factory Rewards</title>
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
            <a href="dashboard.php" class="nav-item">▦ Dashboard</a>
            <a href="customers.php" class="nav-item">♙ Customers</a>
            <a href="products.php" class="nav-item">▣ Products</a>
            <a href="codes.php" class="nav-item active">⌕ Product Codes</a>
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
                <h2>Product Code Generator</h2>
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
                <p class="welcome-label">SECURE CODE MANAGEMENT</p>
                <h1>Generate Product Codes ✨</h1>
                <p>Create unique codes for product boxes and reward customers.</p>
            </div>
        </section>

        <section class="content-card" style="padding: 30px; margin-bottom: 25px;">

            <div class="card-heading">
                <div>
                    <h3>Create New Codes</h3>
                    <p>Select a product and specify how many codes you need.</p>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <p style="color:#d93025; margin:15px 0;">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="codes.php" style="max-width:500px;">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                >

                <div class="input-group">
                    <label>Select Product</label>

                    <select name="product_id" required>
                        <option value="">Choose a product</option>

                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo (int)$product['id']; ?>">
                                <?php echo htmlspecialchars($product['product_name']); ?>
                                (<?php echo htmlspecialchars($product['sku']); ?>)
                                - <?php echo (int)$product['points_per_box']; ?> points
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="input-group">
                    <label>Number of Codes</label>

                    <input
                        type="number"
                        name="quantity"
                        min="1"
                        max="500"
                        placeholder="Enter quantity (1–500)"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Generate Secure Codes →
                </button>

            </form>

            <?php if (empty($products)): ?>
                <p style="margin-top:15px; color:#d93025;">
                    No active products found. Please add an active product first.
                </p>
            <?php endif; ?>

        </section>

        <?php if (!empty($generatedCodes['codes'])): ?>

            <section class="content-card" style="padding:30px; margin-bottom:25px;">

                <div class="card-heading">
                    <div>
                        <h3>Generated Successfully! ✓</h3>
                        <p>
                            Product:
                            <strong><?php echo htmlspecialchars($generatedCodes['product_name']); ?></strong>
                        </p>
                        <p>
                            Points per box:
                            <?php echo (int)$generatedCodes['points']; ?>
                        </p>
                        <p>
                            Total codes:
                            <?php echo count($generatedCodes['codes']); ?>
                        </p>
                    </div>
                </div>

                <p style="margin:15px 0; color:#b45309;">
                    Important: Copy or print these codes now.
                    They will not be displayed again after leaving this page.
                </p>

                <textarea
                    id="generatedCodes"
                    readonly
                    rows="10"
                    style="width:100%; padding:15px; border:1px solid #ddd; border-radius:8px;"
                ><?php
                    echo htmlspecialchars(implode("\n", $generatedCodes['codes']));
                ?></textarea>

                <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:15px;">

                    <button
                        type="button"
                        class="auth-button"
                        onclick="copyCodes()"
                    >
                        Copy All Codes
                    </button>

                    <button
                        type="button"
                        class="auth-button"
                        onclick="window.print()"
                    >
                        Print Codes
                    </button>

                </div>

            </section>

        <?php endif; ?>

        <footer class="dashboard-footer">
            © 2026 Factory Rewards. Admin Control Panel.
        </footer>

    </main>

</div>

<script>
function copyCodes() {

    const textarea = document.getElementById('generatedCodes');

    textarea.select();
    textarea.setSelectionRange(0, 99999);

    navigator.clipboard.writeText(textarea.value)
        .then(function () {
            alert('All product codes copied successfully!');
        })
        .catch(function () {
            alert('Please select and copy the codes manually.');
        });
}
</script>

</body>
</html>
