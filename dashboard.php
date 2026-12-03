<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// TOTAL PRODUCTS
$totalProducts = $pdo->query("
    SELECT COUNT(*) FROM products
")->fetchColumn();

// TOTAL SALES
$totalSales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) FROM sales
")->fetchColumn();

// TOTAL STOCK
$totalStock = $pdo->query("
    SELECT COALESCE(SUM(stock), 0) FROM products
")->fetchColumn();

// LOW STOCK
$lowStock = $pdo->query("
    SELECT COUNT(*) FROM products
    WHERE stock <= reorder_level
")->fetchColumn();

// RECENT TRANSACTIONS
$recentSales = $pdo->query("
    SELECT sales.*, users.fullname
    FROM sales
    LEFT JOIN users ON sales.user_id = users.user_id
    ORDER BY sales.sale_date DESC
    LIMIT 5
")->fetchAll();

// LAST 7 DAYS SALES
$dailySales = $pdo->query("
    SELECT DATE(sale_date) AS day,
           SUM(total_amount) AS total
    FROM sales
    WHERE sale_date >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(sale_date)
    ORDER BY day ASC
")->fetchAll();

$chartLabels = [];
$chartData = [];
$dailyMap = [];

foreach ($dailySales as $sale) {
    $dailyMap[$sale['day']] = $sale['total'];
}

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M d', strtotime($date));
    $chartData[] = (float)($dailyMap[$date] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | ChickenCare</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">

<div class="container-fluid">
    <div class="row">

        <!-- SIDEBAR -->
        <div class="col-md-3 col-lg-2 bg-dark text-white min-vh-100 p-3">

            <h4 class="text-center mb-4">
                🐔 ChickenCare
            </h4>

            <hr>

            <div class="nav flex-column nav-pills">

                <a href="dashboard.php" class="nav-link active text-white mb-2">
                    🏠 Dashboard
                </a>

                <a href="products.php" class="nav-link text-white mb-2">
                    💊 Products
                </a>

                <a href="categories.php" class="nav-link text-white mb-2">
                    📂 Categories
                </a>

                <a href="suppliers.php" class="nav-link text-white mb-2">
                    🚚 Suppliers
                </a>

                <a href="sales.php" class="nav-link text-white mb-2">
                    🛒 Sales / Transaction
                </a>

                <a href="inventory.php" class="nav-link text-white mb-2">
                    📦 Inventory
                </a>

                <a href="reports.php" class="nav-link text-white mb-2">
                    📊 Reports
                </a>

                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="users.php" class="nav-link text-white mb-2">
                        👥 Users
                    </a>
                <?php endif; ?>

                <hr>

                <a href="logout.php" class="nav-link text-danger">
                    🚪 Logout
                </a>

            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">

            <!-- HEADER -->
            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h2 class="fw-bold">Dashboard</h2>
                    <p class="text-muted">
                        Welcome to Chicken Vitamins Management System.
                    </p>
                </div>

                <div class="badge bg-primary fs-6 p-3">
                    Welcome, <?= htmlspecialchars($_SESSION['fullname']) ?>
                </div>

            </div>

            <!-- SUMMARY CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Products</h6>
                            <h2 class="fw-bold text-primary">
                                <?= number_format($totalProducts) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Sales</h6>
                            <h2 class="fw-bold text-success">
                                ₱<?= number_format($totalSales, 2) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Total Stock</h6>
                            <h2 class="fw-bold text-info">
                                <?= number_format($totalStock) ?>
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted">Low Stock Items</h6>
                            <h2 class="fw-bold text-danger">
                                <?= number_format($lowStock) ?>
                            </h2>
                        </div>
                    </div>
                </div>

            </div>

            <!-- CHART AND INVENTORY -->
            <div class="row g-3 mb-4">

                <div class="col-lg-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">

                            <h5 class="fw-bold mb-3">
                                Sales Overview (Last 7 Days)
                            </h5>

                            <div style="height:300px;">
                                <canvas id="salesChart"></canvas>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">

                            <h5 class="fw-bold mb-4">
                                Inventory Summary
                            </h5>

                            <p class="text-muted">
                                Total Products:
                                <strong><?= number_format($totalProducts) ?></strong>
                            </p>

                            <p class="text-muted">
                                Available Stock:
                                <strong><?= number_format($totalStock) ?></strong>
                            </p>

                            <p class="text-danger">
                                Low Stock Items:
                                <strong><?= number_format($lowStock) ?></strong>
                            </p>

                        </div>
                    </div>
                </div>

            </div>

            <!-- RECENT TRANSACTIONS -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">
                        Recent Transactions
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Cashier</th>
                                    <th>Total Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($recentSales): ?>

                                    <?php foreach ($recentSales as $sale): ?>

                                        <tr>
                                            <td>
                                                #<?= $sale['sale_id'] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($sale['fullname'] ?? 'Unknown') ?>
                                            </td>

                                            <td class="text-success fw-bold">
                                                ₱<?= number_format($sale['total_amount'], 2) ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y', strtotime($sale['sale_date'])) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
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

<!-- CHART SCRIPT -->
<script>
const ctx = document.getElementById('salesChart');

new Chart(ctx, {
    type: 'line',

    data: {
        labels: <?= json_encode($chartLabels) ?>,

        datasets: [{
            label: 'Daily Sales',
            data: <?= json_encode($chartData) ?>,
            borderColor: '#3478c5',
            backgroundColor: 'rgba(52,120,197,0.12)',
            fill: true,
            tension: 0.4,
            borderWidth: 3
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
