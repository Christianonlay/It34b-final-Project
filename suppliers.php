
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// ADD SUPPLIER
if (isset($_POST['add_supplier'])) {
    $supplier_name = trim($_POST['supplier_name']);
    $contact_number = trim($_POST['contact_number']);
    $address = trim($_POST['address']);

    if ($supplier_name === '') {
        $error = "Supplier name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO suppliers
                (supplier_name, contact_number, address)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $supplier_name,
                $contact_number,
                $address
            ]);

            $message = "Supplier added successfully!";
        } catch (PDOException $e) {
            $error = "Unable to add supplier: " . $e->getMessage();
        }
    }
}

// UPDATE SUPPLIER
if (isset($_POST['update_supplier'])) {
    $supplier_id = (int) $_POST['supplier_id'];
    $supplier_name = trim($_POST['supplier_name']);
    $contact_number = trim($_POST['contact_number']);
    $address = trim($_POST['address']);

    if ($supplier_name === '') {
        $error = "Supplier name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE suppliers
                SET supplier_name = ?,
                    contact_number = ?,
                    address = ?
                WHERE supplier_id = ?
            ");

            $stmt->execute([
                $supplier_name,
                $contact_number,
                $address,
                $supplier_id
            ]);

            $message = "Supplier updated successfully!";
        } catch (PDOException $e) {
            $error = "Unable to update supplier: " . $e->getMessage();
        }
    }
}

// DELETE SUPPLIER
if (isset($_GET['delete'])) {
    $supplier_id = (int) $_GET['delete'];

    try {
        $stmt = $pdo->prepare("
            DELETE FROM suppliers
            WHERE supplier_id = ?
        ");

        $stmt->execute([$supplier_id]);

        $message = "Supplier deleted successfully!";
    } catch (PDOException $e) {
        $error = "Cannot delete this supplier because it is being used by a product.";
    }
}

// GET SUPPLIER FOR EDIT
$editSupplier = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT * FROM suppliers
        WHERE supplier_id = ?
    ");

    $stmt->execute([(int) $_GET['edit']]);
    $editSupplier = $stmt->fetch();
}

// SEARCH SUPPLIERS
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT suppliers.*,
           COUNT(products.product_id) AS total_products
    FROM suppliers
    LEFT JOIN products
        ON suppliers.supplier_id = products.supplier_id
    WHERE suppliers.supplier_name LIKE ?
    GROUP BY suppliers.supplier_id
    ORDER BY suppliers.supplier_id DESC
");

$stmt->execute(["%$search%"]);
$suppliers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Suppliers | ChickenCare</title>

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
                <a href="suppliers.php" class="nav-link active mb-2">🚚 Suppliers</a>
                <a href="sales.php" class="nav-link text-white mb-2">🛒 Sales / Transaction</a>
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
                <h2 class="fw-bold">Supplier Management</h2>
                <p class="text-muted">
                    Manage your chicken vitamins suppliers.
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

            <!-- SUPPLIER FORM -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">
                        <?= $editSupplier ? 'Edit Supplier' : 'Add New Supplier' ?>
                    </h5>

                    <form method="POST">

                        <?php if ($editSupplier): ?>
                            <input type="hidden" name="supplier_id"
                                value="<?= $editSupplier['supplier_id'] ?>">
                        <?php endif; ?>

                        <div class="row g-3">

                            <div class="col-md-4">
                                <label class="form-label">Supplier Name</label>

                                <input type="text"
                                    name="supplier_name"
                                    class="form-control"
                                    placeholder="Enter supplier name"
                                    value="<?= htmlspecialchars($editSupplier['supplier_name'] ?? '') ?>"
                                    required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Contact Number</label>

                                <input type="text"
                                    name="contact_number"
                                    class="form-control"
                                    placeholder="Enter contact number"
                                    value="<?= htmlspecialchars($editSupplier['contact_number'] ?? '') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Address</label>

                                <input type="text"
                                    name="address"
                                    class="form-control"
                                    placeholder="Enter supplier address"
                                    value="<?= htmlspecialchars($editSupplier['address'] ?? '') ?>">
                            </div>

                            <div class="col-12">

                                <?php if ($editSupplier): ?>

                                    <button type="submit"
                                        name="update_supplier"
                                        class="btn btn-primary">
                                        Update Supplier
                                    </button>

                                    <a href="suppliers.php"
                                        class="btn btn-secondary">
                                        Cancel
                                    </a>

                                <?php else: ?>

                                    <button type="submit"
                                        name="add_supplier"
                                        class="btn btn-primary">
                                        Add Supplier
                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </form>

                </div>
            </div>

            <!-- SEARCH -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <form method="GET" class="d-flex gap-2">

                        <input type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search supplier..."
                            value="<?= htmlspecialchars($search) ?>">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>

                        <a href="suppliers.php" class="btn btn-secondary">
                            Reset
                        </a>

                    </form>

                </div>
            </div>

            <!-- SUPPLIER TABLE -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Supplier List</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Supplier Name</th>
                                    <th>Contact Number</th>
                                    <th>Address</th>
                                    <th>Total Products</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($suppliers): ?>

                                    <?php foreach ($suppliers as $supplier): ?>

                                        <tr>

                                            <td>
                                                <?= $supplier['supplier_id'] ?>
                                            </td>

                                            <td class="fw-semibold">
                                                <?= htmlspecialchars($supplier['supplier_name']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($supplier['contact_number'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($supplier['address'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-primary">
                                                    <?= $supplier['total_products'] ?> Products
                                                </span>
                                            </td>

                                            <td>

                                                <a href="suppliers.php?edit=<?= $supplier['supplier_id'] ?>"
                                                    class="btn btn-sm btn-warning">
                                                    Edit
                                                </a>

                                                <a href="suppliers.php?delete=<?= $supplier['supplier_id'] ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this supplier?')">
                                                    Delete
                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            No suppliers found.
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
