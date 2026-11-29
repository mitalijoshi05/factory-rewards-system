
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

$editProduct = null;

/* HANDLE PRODUCT ACTIONS */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            if ($action === 'save') {

                $productId = filter_input(
                    INPUT_POST,
                    'product_id',
                    FILTER_VALIDATE_INT
                );

                $productNameInput = $_POST['product_name'] ?? '';
$skuInput = $_POST['sku'] ?? '';
$descriptionInput = $_POST['description'] ?? '';

if (
    !is_string($productNameInput) ||
    !is_string($skuInput) ||
    !is_string($descriptionInput)
) {
    throw new Exception('Invalid product information.');
}

$productName = trim($productNameInput);
$sku = strtoupper(trim($skuInput));
$description = trim($descriptionInput);
                $points = filter_input(
                    INPUT_POST,
                    'points_per_box',
                    FILTER_VALIDATE_INT
                );

                if (
                    $productName === '' ||
                    $sku === '' ||
                    $points === false ||
                    $points === null ||
                    $points < 1
                ) {
                    throw new Exception(
                        'Enter a valid product name, SKU and points value.'
                    );
                }

                if (strlen($productName) > 150 || strlen($sku) > 50) {
                    throw new Exception('Product name or SKU is too long.');
                }

                if ($productId) {

                    $stmt = $pdo->prepare(
                        "UPDATE products
                         SET product_name = ?,
                             sku = ?,
                             description = ?,
                             points_per_box = ?
                         WHERE id = ?"
                    );

                    $stmt->execute([
                        $productName,
                        $sku,
                        $description,
                        $points,
                        $productId
                    ]);

                    $message = 'Product updated successfully.';

                } else {

                    $stmt = $pdo->prepare(
                        "INSERT INTO products
                         (product_name, sku, description, points_per_box, status)
                         VALUES (?, ?, ?, ?, 'active')"
                    );

                    $stmt->execute([
                        $productName,
                        $sku,
                        $description,
                        $points
                    ]);

                    $message = 'New product added successfully.';
                }

                $messageType = 'success';

            } elseif ($action === 'toggle') {

                $productId = filter_input(
                    INPUT_POST,
                    'product_id',
                    FILTER_VALIDATE_INT
                );

                if (!$productId) {
                    throw new Exception('Invalid product selected.');
                }

                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET status = CASE
                         WHEN status = 'active' THEN 'inactive'
                         ELSE 'active'
                     END
                     WHERE id = ?"
                );

                $stmt->execute([$productId]);

                if ($stmt->rowCount() > 0) {
                    $message = 'Product status updated successfully.';
                    $messageType = 'success';
                } else {
                    throw new Exception('Product not found.');
                }

            } else {
                throw new Exception('Invalid action.');
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $message = 'Unable to save product. Check whether the SKU already exists.';
            $messageType = 'error';

        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

/* LOAD PRODUCT FOR EDITING */

if (isset($_GET['edit'])) {

    $editId = filter_input(
        INPUT_GET,
        'edit',
        FILTER_VALIDATE_INT
    );

    if ($editId) {
        $stmt = $pdo->prepare(
            "SELECT * FROM products WHERE id = ?"
        );

        $stmt->execute([$editId]);
        $editProduct = $stmt->fetch();

        if (!$editProduct) {
            $message = 'Product not found.';
            $messageType = 'error';
        }
    }
}

/* SEARCH AND FETCH PRODUCTS */

$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM products";
$params = [];

if ($search !== '') {
    $sql .= " WHERE product_name LIKE ? OR sku LIKE ?";
    $term = '%' . $search . '%';
    $params = [$term, $term];
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

/* PRODUCT STATISTICS */

$totalProducts = (int) $pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

$activeProducts = (int) $pdo->query(
    "SELECT COUNT(*) FROM products WHERE status = 'active'"
)->fetchColumn();

$inactiveProducts = (int) $pdo->query(
    "SELECT COUNT(*) FROM products WHERE status != 'active'"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Products | Factory Rewards</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .products-heading {
            margin: 30px 0 24px;
        }

        .products-heading h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .products-heading p {
            color: #788ba5;
        }

        .product-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .product-summary-card,
        .product-form-card,
        .product-table-card {
            background: #fff;
            border: 1px solid #e9e6e0;
            border-radius: 16px;
            padding: 22px;
        }

        .product-summary-card p {
            color: #788ba5;
            margin-bottom: 10px;
        }

        .product-summary-card h2 {
            font-size: 28px;
            color: #152337;
        }

        .product-form-card {
            margin-bottom: 25px;
        }

        .product-form-card h3,
        .product-table-card h3 {
            margin-bottom: 8px;
        }

        .product-form-card > p,
        .product-table-card > p {
            color: #788ba5;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .product-form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .product-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .product-field.full-width {
            grid-column: 1 / -1;
        }

        .product-field label {
            font-size: 13px;
            font-weight: 600;
            color: #26364b;
        }

        .product-field input,
        .product-field textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #ddd;
            border-radius: 9px;
            font-size: 14px;
            font-family: inherit;
        }

        .product-field textarea {
            min-height: 85px;
            resize: vertical;
        }

        .product-submit {
            background: #152337;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 13px 22px;
            cursor: pointer;
            font-weight: 600;
        }

        .product-cancel {
            color: #71829a;
            text-decoration: none;
            font-size: 13px;
            margin-left: 12px;
        }

        .product-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .product-search {
            display: flex;
            gap: 9px;
            max-width: 430px;
            width: 100%;
        }

        .product-search input {
            flex: 1;
            min-width: 0;
            padding: 11px 13px;
            border: 1px solid #ddd;
            border-radius: 9px;
        }

        .product-search button {
            background: #152337;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 18px;
            cursor: pointer;
        }

        .product-table-wrap {
            overflow-x: auto;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .product-table th {
            text-align: left;
            padding: 15px 12px;
            color: #71829a;
            font-size: 12px;
            text-transform: uppercase;
            border-bottom: 1px solid #eee;
        }

        .product-table td {
            padding: 17px 12px;
            border-bottom: 1px solid #f0efec;
            font-size: 13px;
            color: #26364b;
        }

        .product-status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .product-active {
            background: #e5f5e9;
            color: #258044;
        }

        .product-inactive {
            background: #fdeaea;
            color: #bd4141;
        }

        .product-action {
            display: inline-block;
            padding: 8px 11px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .edit-product {
            background: #edf2fa;
            color: #315b91;
        }

        .toggle-product {
            background: #fff0ed;
            color: #c34d3f;
        }

        .activate-product {
            background: #e5f5e9;
            color: #258044;
        }

        .product-alert {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 9px;
            font-size: 14px;
        }

        .product-alert.success {
            background: #e5f5e9;
            color: #258044;
        }

        .product-alert.error {
            background: #fdeaea;
            color: #bd4141;
        }

        .empty-products {
            text-align: center;
            padding: 30px;
            color: #788ba5;
        }

        @media(max-width: 700px) {
            .product-summary {
                grid-template-columns: 1fr;
            }

            .product-form-grid {
                grid-template-columns: 1fr;
            }

            .product-field.full-width {
                grid-column: auto;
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
            <a href="customers.php" class="nav-item">♙ Customers</a>
            <a href="products.php" class="nav-item active">▣ Products</a>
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
                <h2>Product Management</h2>
            </div>

            <div class="customer-profile">
                <div class="profile-avatar">A</div>

                <div>
                    <strong><?php echo htmlspecialchars($adminName); ?></strong>
                    <p>System Administrator</p>
                </div>
            </div>

        </header>

        <section class="products-heading">
            <h1>Manage Products</h1>
            <p>Add, update and manage products in your rewards program.</p>
        </section>

        <?php if ($message !== ''): ?>
            <div class="product-alert <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <section class="product-summary">

            <div class="product-summary-card">
                <p>Total Products</p>
                <h2><?php echo number_format($totalProducts); ?></h2>
            </div>

            <div class="product-summary-card">
                <p>Active Products</p>
                <h2><?php echo number_format($activeProducts); ?></h2>
            </div>

            <div class="product-summary-card">
                <p>Inactive Products</p>
                <h2><?php echo number_format($inactiveProducts); ?></h2>
            </div>

        </section>

        <section class="product-form-card">

            <h3>
                <?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?>
            </h3>

            <p>
                Enter product information and reward points per box.
            </p>

            <form method="POST" action="products.php<?php echo $editProduct ? '?edit=' . (int)$editProduct['id'] : ''; ?>">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="product_id"
                       value="<?php echo (int)($editProduct['id'] ?? 0); ?>">

                <div class="product-form-grid">

                    <div class="product-field">
                        <label for="product_name">Product Name</label>

                        <input
                            type="text"
                            id="product_name"
                            name="product_name"
                            maxlength="150"
                            placeholder="Enter product name"
                            value="<?php echo htmlspecialchars($editProduct['product_name'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="product-field">
                        <label for="sku">Product SKU</label>

                        <input
                            type="text"
                            id="sku"
                            name="sku"
                            maxlength="50"
                            placeholder="Example: PRB001"
                            value="<?php echo htmlspecialchars($editProduct['sku'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="product-field">
                        <label for="points_per_box">Points Per Box</label>

                        <input
                            type="number"
                            id="points_per_box"
                            name="points_per_box"
                            min="1"
                            placeholder="Enter reward points"
                            value="<?php echo htmlspecialchars((string)($editProduct['points_per_box'] ?? '')); ?>"
                            required
                        >
                    </div>

                    <div class="product-field full-width">
                        <label for="description">Product Description</label>

                        <textarea
                            id="description"
                            name="description"
                            placeholder="Enter product description"
                        ><?php echo htmlspecialchars($editProduct['description'] ?? ''); ?></textarea>
                    </div>

                </div>

                <div style="margin-top:20px;">

                    <button type="submit" class="product-submit">
                        <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
                    </button>

                    <?php if ($editProduct): ?>
                        <a href="products.php" class="product-cancel">
                            Cancel Editing
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <section class="product-table-card">

            <div class="product-toolbar">

                <div>
                    <h3>Product Directory</h3>
                    <p>All products registered in the system.</p>
                </div>

                <form method="GET" action="products.php" class="product-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search product or SKU..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                    <button type="submit">Search</button>

                </form>

            </div>

            <div class="product-table-wrap">

                <table class="product-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Points / Box</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($products) > 0): ?>

                            <?php foreach ($products as $product): ?>

                                <tr>

                                    <td>#<?php echo (int)$product['id']; ?></td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($product['product_name']); ?>
                                        </strong>
                                        <br>
                                        <span style="color:#788ba5;">
                                            <?php echo htmlspecialchars($product['description'] ?? ''); ?>
                                        </span>
                                    </td>

                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>

                                    <td>
                                        <strong>
                                            <?php echo number_format((int)$product['points_per_box']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="product-status <?php echo $product['status'] === 'active' ? 'product-active' : 'product-inactive'; ?>">
                                            <?php echo htmlspecialchars(ucfirst($product['status'])); ?>
                                        </span>
                                    </td>

                                    <td>

                                        <a
                                            href="products.php?edit=<?php echo (int)$product['id']; ?>"
                                            class="product-action edit-product"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" action="products.php"
                                              style="display:inline;"
                                              onsubmit="return confirm('Are you sure you want to change this product status?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                            <input type="hidden" name="action" value="toggle">

                                            <input type="hidden" name="product_id"
                                                   value="<?php echo (int)$product['id']; ?>">

                                            <button
                                                type="submit"
                                                class="product-action <?php echo $product['status'] === 'active' ? 'toggle-product' : 'activate-product'; ?>"
                                            >
                                                <?php echo $product['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-products">
                                    No products found.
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
