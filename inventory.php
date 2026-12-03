
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// STOCK IN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stock_in'])) {

    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = filter_var(
        $_POST['quantity'] ?? null,
        FILTER_VALIDATE_INT
    );
    $remarks = trim($_POST['remarks'] ?? '');

    if ($product_id <= 0 || $quantity === false || $quantity <= 0) {
        $error = "Please select a product and enter a valid quantity.";
    } else {
        try {
            $pdo->beginTransaction();

            // CHECK AND LOCK PRODUCT
            $stmt = $pdo->prepare("
                SELECT product_id, product_name
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception("Product not found.");
            }

            // ADD STOCK
            $stmt = $pdo->prepare("
                UPDATE products
                SET stock = stock + ?
                WHERE product_id = ?
            ");

            $stmt->execute([$quantity, $product_id]);

            // SAVE INVENTORY LOG
            $stmt = $pdo->prepare("
                INSERT INTO stock_logs
                (product_id, user_id, stock_type, quantity, remarks)
                VALUES (?, ?, 'IN', ?, ?)
            ");

            $stmt->execute([
                $product_id,
                $_SESSION['user_id'],
                $quantity,
                $remarks !== '' ? $remarks : 'Stock replenishment'
            ]);

            $pdo->commit();

            header("Location: inventory.php?success=1");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success'])) {
    $message = "Stock added successfully!";
}

// PRODUCT LIST
$products = $pdo->query("
    SELECT product_id, product_name, stock, reorder_level
    FROM products
    ORDER BY product_name ASC
")->fetchAll();

// LOW STOCK PRODUCTS
$lowStockProducts = $pdo->query("
    SELECT *
    FROM products
    WHERE stock <= reorder_level
    ORDER BY stock ASC
")->fetchAll();

// INVENTORY HISTORY
$history = $pdo->query("
    SELECT
        stock_logs.*,
        products.product_name,
        users.fullname
    FROM stock_logs
    LEFT JOIN products
        ON stock_logs.product_id = products.product_id
    LEFT JOIN users
        ON stock_logs.user_id = users.user_id
    ORDER BY stock_logs.created_at DESC
    LIMIT 50
")->fetchAll();

// TOTAL STOCK
$totalStock = $pdo->query("
    SELECT COALESCE(SUM(stock), 0)
    FROM products
")->fetchColumn();

// TOTAL STOCK IN
$totalStockIn = $pdo->query("
    SELECT COALESCE(SUM(quantity), 0)
    FROM stock_logs
    WHERE stock_type = 'IN'
")->fetchColumn();

// TOTAL STOCK OUT
$totalStockOut = $pdo->query("
    SELECT COALESCE(SUM(quantity), 0)
    FROM stock_logs
    WHERE stock_type = 'OUT'
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory | ChickenCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container-fluid">
    <div class="row">

        <!-- SIDEBAR -->
        <div class="col-md-3 col-lg-2 bg-dark text-white min-vh-100 p-3">

            <h4 class="text-center mb-4">🐔 ChickenCare</h4>
            <hr>

            <div class="nav flex-column nav-pills">

                <a href="dashboard.php" class="nav-link text-white mb-2">🏠 Dashboard</a>
                <a href="products.php" class="nav-link text-white mb-2">💊 Products</a>
                <a href="categories.php" class="nav-link text-white mb-2">📂 Categories</a>
                <a href="suppliers.php" class="nav-link text-white mb-2">🚚 Suppliers</a>
                <a href="sales.php" class="nav-link text-white mb-2">🛒 Sales / Transaction</a>
                <a href="inventory.php" class="nav-link active mb-2">📦 Inventory</a>
                <a href="reports.php" class="nav-link text-white mb-2">📊 Reports</a>

                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="users.php" class="nav-link text-white mb-2">👥 Users</a>
                <?php endif; ?>

                <hr>
                <a href="logout.php" class="nav-link text-danger">🚪 Logout</a>

            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">

            <div class="mb-4">
                <h2 class="fw-bold">Inventory Management</h2>
                <p class="text-muted">
                    Monitor product stock and manage stock replenishment.
                </p>
            </div>

            <!-- ALERTS -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- SUMMARY CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Available Stock</h6>
                            <h2 class="fw-bold text-primary">
                                <?= number_format($totalStock) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Stock IN</h6>
                            <h2 class="fw-bold text-success">
                                <?= number_format($totalStockIn) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Stock OUT</h6>
                            <h2 class="fw-bold text-danger">
                                <?= number_format($totalStockOut) ?>
                            </h2>
                        </div>
                    </div>
                </div>

            </div>

            <!-- STOCK IN FORM -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Add Stock (Stock IN)</h5>

                    <form method="POST">

                        <div class="row g-3">

                            <div class="col-md-5">
                                <label class="form-label">Select Product</label>

                                <select name="product_id" class="form-select" required>
                                    <option value="">Choose Product</option>

                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['product_id'] ?>">
                                            <?= htmlspecialchars($product['product_name']) ?>
                                            (Current Stock: <?= $product['stock'] ?>)
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Quantity to Add</label>

                                <input type="number"
                                    name="quantity"
                                    class="form-control"
                                    min="1"
                                    required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Remarks</label>

                                <input type="text"
                                    name="remarks"
                                    class="form-control"
                                    placeholder="Example: New stock delivery">
                            </div>

                            <div class="col-12">
                                <button type="submit"
                                    name="stock_in"
                                    class="btn btn-success">
                                    + Add Stock
                                </button>
                            </div>

                        </div>

                    </form>

                </div>
            </div>

            <!-- LOW STOCK ALERT -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">
                        <span class="text-danger">⚠</span> Low Stock Alert
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Product</th>
                                    <th>Current Stock</th>
                                    <th>Reorder Level</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($lowStockProducts): ?>

                                    <?php foreach ($lowStockProducts as $product): ?>

                                        <tr>
                                            <td class="fw-semibold">
                                                <?= htmlspecialchars($product['product_name']) ?>
                                            </td>

                                            <td>
                                                <?= $product['stock'] ?>
                                            </td>

                                            <td>
                                                <?= $product['reorder_level'] ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-danger">
                                                    Low Stock
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-success">
                                            All products have sufficient stock.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

            <!-- INVENTORY HISTORY -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Inventory History</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Log ID</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>Quantity</th>
                                    <th>User</th>
                                    <th>Remarks</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($history): ?>

                                    <?php foreach ($history as $log): ?>

                                        <tr>

                                            <td>
                                                #<?= $log['log_id'] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['product_name'] ?? 'Unknown') ?>
                                            </td>

                                            <td>
                                                <?php if ($log['stock_type'] === 'IN'): ?>
                                                    <span class="badge bg-success">STOCK IN</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">STOCK OUT</span>
                                                <?php endif; ?>
                                            </td>

                                            <td class="fw-bold">
                                                <?= $log['quantity'] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['fullname'] ?? 'Unknown') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['remarks'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y h:i A', strtotime($log['created_at'])) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            No inventory history available.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
