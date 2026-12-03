
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// PROCESS SALE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_sale'])) {

    $productIds = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $cashReceived = $_POST['cash_received'] ?? 0;

    try {
        if (empty($productIds) || count($productIds) !== count($quantities)) {
            throw new Exception("Please select at least one product.");
        }

        if (!is_numeric($cashReceived) || $cashReceived < 0) {
            throw new Exception("Invalid cash received.");
        }

        $pdo->beginTransaction();

        $items = [];
        $totalAmount = 0;

        foreach ($productIds as $index => $productId) {

            $productId = (int) $productId;
            $quantity = filter_var(
                $quantities[$index] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($productId <= 0 || $quantity === false || $quantity <= 0) {
                throw new Exception("Invalid product or quantity.");
            }

            // LOCK PRODUCT STOCK
            $stmt = $pdo->prepare("
                SELECT * FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception("Product not found.");
            }

            if ($product['stock'] < $quantity) {
                throw new Exception(
                    "Insufficient stock for " . $product['product_name']
                );
            }

            $subtotal = $product['price'] * $quantity;
            $totalAmount += $subtotal;

            $items[] = [
                'product_id' => $productId,
                'product_name' => $product['product_name'],
                'quantity' => $quantity,
                'price' => $product['price'],
                'subtotal' => $subtotal
            ];
        }

        if (empty($items)) {
            throw new Exception("Please add products to the transaction.");
        }

        if ((float)$cashReceived < $totalAmount) {
            throw new Exception("Insufficient cash received.");
        }

        $changeAmount = (float)$cashReceived - $totalAmount;

        // SAVE SALES
        $stmt = $pdo->prepare("
            INSERT INTO sales
            (user_id, total_amount, cash_received, change_amount)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $_SESSION['user_id'],
            $totalAmount,
            $cashReceived,
            $changeAmount
        ]);

        $saleId = $pdo->lastInsertId();

        foreach ($items as $item) {

            // SAVE SALE DETAILS
            $stmt = $pdo->prepare("
                INSERT INTO sale_details
                (sale_id, product_id, quantity, price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $saleId,
                $item['product_id'],
                $item['quantity'],
                $item['price'],
                $item['subtotal']
            ]);

            // DEDUCT STOCK
            $stmt = $pdo->prepare("
                UPDATE products
                SET stock = stock - ?
                WHERE product_id = ?
            ");

            $stmt->execute([
                $item['quantity'],
                $item['product_id']
            ]);

            // SAVE STOCK LOG
            $stmt = $pdo->prepare("
                INSERT INTO stock_logs
                (product_id, user_id, stock_type, quantity, remarks)
                VALUES (?, ?, 'OUT', ?, ?)
            ");

            $stmt->execute([
                $item['product_id'],
                $_SESSION['user_id'],
                $item['quantity'],
                "Sale Transaction #$saleId"
            ]);
        }

        $pdo->commit();

        header("Location: sales.php?success=" . $saleId);
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success'])) {
    $message = "Transaction #" . (int)$_GET['success'] . " completed successfully!";
}

// GET PRODUCTS
$products = $pdo->query("
    SELECT product_id, product_name, price, stock
    FROM products
    WHERE stock > 0
    ORDER BY product_name ASC
")->fetchAll();

// RECENT SALES
$recentSales = $pdo->query("
    SELECT sales.*, users.fullname
    FROM sales
    LEFT JOIN users ON sales.user_id = users.user_id
    ORDER BY sales.sale_date DESC
    LIMIT 20
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales | ChickenCare</title>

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
                <a href="sales.php" class="nav-link active mb-2">🛒 Sales / Transaction</a>
                <a href="inventory.php" class="nav-link text-white mb-2">📦 Inventory</a>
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
                <h2 class="fw-bold">Sales / Transaction</h2>
                <p class="text-muted">
                    Process chicken vitamins purchases and manage sales.
                </p>
            </div>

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

            <!-- SALES FORM -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">New Transaction</h5>

                    <form method="POST" id="salesForm">

                        <div id="productRows">

                            <div class="row g-3 mb-3 product-row">

                                <div class="col-md-6">
                                    <label class="form-label">Select Product</label>

                                    <select name="product_id[]" class="form-select product-select" required>
                                        <option value="">Choose Product</option>

                                        <?php foreach ($products as $product): ?>
                                            <option
                                                value="<?= $product['product_id'] ?>"
                                                data-price="<?= $product['price'] ?>"
                                                data-stock="<?= $product['stock'] ?>">

                                                <?= htmlspecialchars($product['product_name']) ?>
                                                - ₱<?= number_format($product['price'], 2) ?>
                                                (Stock: <?= $product['stock'] ?>)

                                            </option>
                                        <?php endforeach; ?>

                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Quantity</label>

                                    <input type="number"
                                        name="quantity[]"
                                        class="form-control quantity-input"
                                        min="1"
                                        value="1"
                                        required>
                                </div>

                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="button"
                                        class="btn btn-danger remove-row w-100"
                                        disabled>
                                        Remove
                                    </button>
                                </div>

                            </div>

                        </div>

                        <button type="button" id="addProduct" class="btn btn-secondary mb-4">
                            + Add Another Product
                        </button>

                        <hr>

                        <!-- TOTAL -->
                        <div class="row g-3">

                            <div class="col-md-4">
                                <label class="form-label">Total Amount</label>

                                <input type="text"
                                    id="totalAmount"
                                    class="form-control fw-bold"
                                    value="₱0.00"
                                    readonly>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Cash Received (₱)</label>

                                <input type="number"
                                    name="cash_received"
                                    id="cashReceived"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Change</label>

                                <input type="text"
                                    id="changeAmount"
                                    class="form-control fw-bold text-success"
                                    value="₱0.00"
                                    readonly>
                            </div>

                        </div>

                        <button type="submit"
                            name="process_sale"
                            class="btn btn-primary btn-lg mt-4">
                            Complete Transaction
                        </button>

                    </form>

                </div>
            </div>

            <!-- RECENT TRANSACTIONS -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Recent Transactions</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Cashier</th>
                                    <th>Total Amount</th>
                                    <th>Cash Received</th>
                                    <th>Change</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($recentSales): ?>

                                    <?php foreach ($recentSales as $sale): ?>

                                        <tr>
                                            <td>#<?= $sale['sale_id'] ?></td>

                                            <td>
                                                <?= htmlspecialchars($sale['fullname'] ?? 'Unknown') ?>
                                            </td>

                                            <td class="text-success fw-bold">
                                                ₱<?= number_format($sale['total_amount'], 2) ?>
                                            </td>

                                            <td>
                                                ₱<?= number_format($sale['cash_received'], 2) ?>
                                            </td>

                                            <td>
                                                ₱<?= number_format($sale['change_amount'], 2) ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            No transactions available yet.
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

<script>
const productRows = document.getElementById('productRows');
const addProductButton = document.getElementById('addProduct');
const cashReceived = document.getElementById('cashReceived');

function calculateTotal() {

    let total = 0;

    document.querySelectorAll('.product-row').forEach(row => {

        const select = row.querySelector('.product-select');
        const quantityInput = row.querySelector('.quantity-input');

        const option = select.options[select.selectedIndex];

        const price = parseFloat(option?.dataset.price || 0);
        const quantity = parseInt(quantityInput.value || 0);

        total += price * quantity;
    });

    document.getElementById('totalAmount').value =
        '₱' + total.toFixed(2);

    const cash = parseFloat(cashReceived.value || 0);

    document.getElementById('changeAmount').value =
        '₱' + Math.max(0, cash - total).toFixed(2);
}

function updateRemoveButtons() {

    const rows = document.querySelectorAll('.product-row');

    rows.forEach(row => {
        row.querySelector('.remove-row').disabled = rows.length === 1;
    });
}

function attachEvents(row) {

    row.querySelector('.product-select')
        .addEventListener('change', calculateTotal);

    row.querySelector('.quantity-input')
        .addEventListener('input', calculateTotal);

    row.querySelector('.remove-row')
        .addEventListener('click', function () {

            row.remove();

            updateRemoveButtons();
            calculateTotal();
        });
}

document.querySelectorAll('.product-row').forEach(attachEvents);

addProductButton.addEventListener('click', function () {

    const firstRow = document.querySelector('.product-row');
    const newRow = firstRow.cloneNode(true);

    newRow.querySelector('.product-select').value = '';
    newRow.querySelector('.quantity-input').value = 1;

    productRows.appendChild(newRow);

    attachEvents(newRow);
    updateRemoveButtons();
    calculateTotal();
});

cashReceived.addEventListener('input', calculateTotal);

document.getElementById('salesForm').addEventListener('submit', function(e) {

    const totalText = document.getElementById('totalAmount').value;
    const total = parseFloat(totalText.replace('₱', '')) || 0;
    const cash = parseFloat(cashReceived.value) || 0;

    if (total <= 0) {
        e.preventDefault();
        alert('Please select at least one product.');
        return;
    }

    if (cash < total) {
        e.preventDefault();
        alert('Cash received is not enough.');
    }
});

updateRemoveButtons();
calculateTotal();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
