
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// DEFAULT DATE FILTER
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// VALIDATE DATE FORMAT
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

// TOTAL SALES AND TRANSACTIONS
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(total_amount), 0) AS total_sales,
        COUNT(*) AS total_transactions
    FROM sales
    WHERE sale_date >= ?
      AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)
");

$stmt->execute([$startDate, $endDate]);
$summary = $stmt->fetch();

// TOTAL PRODUCTS SOLD
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(sd.quantity), 0)
    FROM sale_details sd
    INNER JOIN sales s ON sd.sale_id = s.sale_id
    WHERE s.sale_date >= ?
      AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)
");

$stmt->execute([$startDate, $endDate]);
$totalProductsSold = $stmt->fetchColumn();

// DAILY SALES
$stmt = $pdo->prepare("
    SELECT
        DATE(sale_date) AS sale_day,
        SUM(total_amount) AS daily_total
    FROM sales
    WHERE sale_date >= ?
      AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY sale_day ASC
");

$stmt->execute([$startDate, $endDate]);
$dailySales = $stmt->fetchAll();

$chartLabels = [];
$chartData = [];

foreach ($dailySales as $row) {
    $chartLabels[] = date('M d', strtotime($row['sale_day']));
    $chartData[] = (float)$row['daily_total'];
}

// BEST SELLING PRODUCTS
$stmt = $pdo->prepare("
    SELECT
        p.product_name,
        SUM(sd.quantity) AS total_quantity,
        SUM(sd.subtotal) AS total_revenue
    FROM sale_details sd
    INNER JOIN sales s ON sd.sale_id = s.sale_id
    INNER JOIN products p ON sd.product_id = p.product_id
    WHERE s.sale_date >= ?
      AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY p.product_id, p.product_name
    ORDER BY total_quantity DESC
    LIMIT 10
");

$stmt->execute([$startDate, $endDate]);
$bestProducts = $stmt->fetchAll();

// TRANSACTION HISTORY
$stmt = $pdo->prepare("
    SELECT
        sales.*,
        users.fullname
    FROM sales
    LEFT JOIN users ON sales.user_id = users.user_id
    WHERE sale_date >= ?
      AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)
    ORDER BY sale_date DESC
");

$stmt->execute([$startDate, $endDate]);
$transactions = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales Reports | ChickenCare</title>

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
                <a href="inventory.php" class="nav-link text-white mb-2">📦 Inventory</a>
                <a href="reports.php" class="nav-link active mb-2">📊 Reports</a>

                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="users.php" class="nav-link text-white mb-2">👥 Users</a>
                <?php endif; ?>

                <hr>
                <a href="logout.php" class="nav-link text-danger">🚪 Logout</a>

            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

                <div>
                    <h2 class="fw-bold">Sales Reports</h2>
                    <p class="text-muted">
                        View sales performance and transaction records.
                    </p>
                </div>

                <button onclick="window.print()" class="btn btn-dark">
                    🖨 Print Report
                </button>

            </div>

            <!-- DATE FILTER -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <form method="GET" class="row g-3 align-items-end">

                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>

                            <input type="date"
                                name="start_date"
                                class="form-control"
                                value="<?= htmlspecialchars($startDate) ?>"
                                required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">End Date</label>

                            <input type="date"
                                name="end_date"
                                class="form-control"
                                value="<?= htmlspecialchars($endDate) ?>"
                                required>
                        </div>

                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                Filter Report
                            </button>

                            <a href="reports.php" class="btn btn-secondary">
                                Reset
                            </a>
                        </div>

                    </form>

                </div>
            </div>

            <!-- SUMMARY CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Sales</h6>

                            <h2 class="fw-bold text-success">
                                ₱<?= number_format((float)$summary['total_sales'], 2) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Transactions</h6>

                            <h2 class="fw-bold text-primary">
                                <?= number_format($summary['total_transactions']) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Products Sold</h6>

                            <h2 class="fw-bold text-warning">
                                <?= number_format($totalProductsSold) ?>
                            </h2>
                        </div>
                    </div>
                </div>

            </div>

            <!-- DAILY SALES CHART -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Daily Sales Overview</h5>

                    <canvas id="salesChart"></canvas>

                </div>
            </div>

            <!-- BEST SELLING PRODUCTS -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Top 10 Best-Selling Products</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Rank</th>
                                    <th>Product Name</th>
                                    <th>Quantity Sold</th>
                                    <th>Total Revenue</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($bestProducts): ?>

                                    <?php foreach ($bestProducts as $index => $product): ?>

                                        <tr>
                                            <td><?= $index + 1 ?></td>

                                            <td class="fw-semibold">
                                                <?= htmlspecialchars($product['product_name']) ?>
                                            </td>

                                            <td>
                                                <?= number_format($product['total_quantity']) ?>
                                            </td>

                                            <td class="text-success fw-semibold">
                                                ₱<?= number_format((float)$product['total_revenue'], 2) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            No product sales found for this date range.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

            <!-- TRANSACTION HISTORY -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Transaction History</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Sale ID</th>
                                    <th>Cashier</th>
                                    <th>Total Amount</th>
                                    <th>Cash Received</th>
                                    <th>Change</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($transactions): ?>

                                    <?php foreach ($transactions as $sale): ?>

                                        <tr>

                                            <td>
                                                #<?= $sale['sale_id'] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($sale['fullname'] ?? 'Unknown') ?>
                                            </td>

                                            <td class="fw-semibold">
                                                ₱<?= number_format((float)$sale['total_amount'], 2) ?>
                                            </td>

                                            <td>
                                                ₱<?= number_format((float)$sale['cash_received'], 2) ?>
                                            </td>

                                            <td class="text-success">
                                                ₱<?= number_format((float)$sale['change_amount'], 2) ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            No transactions found for this date range.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

            <p class="text-muted text-center mt-4">
                ChickenCare Sales Report |
                <?= htmlspecialchars($startDate) ?> to <?= htmlspecialchars($endDate) ?>
            </p>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const labels = <?= json_encode($chartLabels) ?>;
const salesData = <?= json_encode($chartData) ?>;

new Chart(document.getElementById('salesChart'), {
    type: 'line',

    data: {
        labels: labels,

        datasets: [{
            label: 'Daily Sales (₱)',
            data: salesData,
            borderWidth: 3,
            tension: 0.3,
            fill: false
        }]
    },

    options: {
        responsive: true,

        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

</body>
</html>
