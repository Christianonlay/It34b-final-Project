
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// ADD PRODUCT
if (isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name']);
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $reorder_level = $_POST['reorder_level'];
    $expiration_date = !empty($_POST['expiration_date']) ? $_POST['expiration_date'] : null;

    if ($product_name === '' || !is_numeric($price) || $price < 0 || !ctype_digit((string)$stock) || !ctype_digit((string)$reorder_level)) {
        $error = "Please enter valid product information.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products
                (category_id, supplier_id, product_name, description, price, stock, reorder_level, expiration_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $category_id,
                $supplier_id,
                $product_name,
                $description,
                $price,
                $stock,
                $reorder_level,
                $expiration_date
            ]);

            $message = "Product added successfully!";
        } catch (PDOException $e) {
            $error = "Unable to add product: " . $e->getMessage();
        }
    }
}

// UPDATE PRODUCT
if (isset($_POST['update_product'])) {
    $product_id = $_POST['product_id'];
    $product_name = trim($_POST['product_name']);
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $reorder_level = $_POST['reorder_level'];
    $expiration_date = !empty($_POST['expiration_date']) ? $_POST['expiration_date'] : null;

    if ($product_name === '' || !is_numeric($price) || $price < 0 || !ctype_digit((string)$stock) || !ctype_digit((string)$reorder_level)) {
        $error = "Please enter valid product information.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE products SET
                    category_id = ?,
                    supplier_id = ?,
                    product_name = ?,
                    description = ?,
                    price = ?,
                    stock = ?,
                    reorder_level = ?,
                    expiration_date = ?
                WHERE product_id = ?
            ");

            $stmt->execute([
                $category_id,
                $supplier_id,
                $product_name,
                $description,
                $price,
                $stock,
                $reorder_level,
                $expiration_date,
                $product_id
            ]);

            $message = "Product updated successfully!";
        } catch (PDOException $e) {
            $error = "Unable to update product: " . $e->getMessage();
        }
    }
}

// DELETE PRODUCT
if (isset($_GET['delete'])) {
    $product_id = (int) $_GET['delete'];

    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$product_id]);

        $message = "Product deleted successfully!";
    } catch (PDOException $e) {
        $error = "Cannot delete this product because it may already have transaction records.";
    }
}

// GET PRODUCT FOR EDIT
$editProduct = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editProduct = $stmt->fetch();
}

// CATEGORIES
$categories = $pdo->query("
    SELECT * FROM categories ORDER BY category_name ASC
")->fetchAll();

// SUPPLIERS
$suppliers = $pdo->query("
    SELECT * FROM suppliers ORDER BY supplier_name ASC
")->fetchAll();

// SEARCH PRODUCTS
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT products.*, categories.category_name, suppliers.supplier_name
    FROM products
    LEFT JOIN categories ON products.category_id = categories.category_id
    LEFT JOIN suppliers ON products.supplier_id = suppliers.supplier_id
    WHERE products.product_name LIKE ?
    ORDER BY products.product_id DESC
");

$stmt->execute(["%$search%"]);
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | ChickenCare</title>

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
                <a href="products.php" class="nav-link active mb-2">💊 Products</a>
                <a href="categories.php" class="nav-link text-white mb-2">📂 Categories</a>
                <a href="suppliers.php" class="nav-link text-white mb-2">🚚 Suppliers</a>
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
                <h2 class="fw-bold">Product Management</h2>
                <p class="text-muted">Manage your chicken vitamins and products.</p>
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

            <!-- PRODUCT FORM -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">

                    <h5 class="fw-bold mb-3">
                        <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
                    </h5>

                    <form method="POST">

                        <?php if ($editProduct): ?>
                            <input type="hidden" name="product_id" value="<?= $editProduct['product_id'] ?>">
                        <?php endif; ?>

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Product Name</label>
                                <input type="text" name="product_name" class="form-control"
                                    value="<?= htmlspecialchars($editProduct['product_name'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['category_id'] ?>"
                                            <?= isset($editProduct['category_id']) && $editProduct['category_id'] == $category['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Supplier</label>
                                <select name="supplier_id" class="form-select">
                                    <option value="">Select Supplier</option>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <option value="<?= $supplier['supplier_id'] ?>"
                                            <?= isset($editProduct['supplier_id']) && $editProduct['supplier_id'] == $supplier['supplier_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($supplier['supplier_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Price (₱)</label>
                                <input type="number" name="price" class="form-control"
                                    min="0" step="0.01"
                                    value="<?= htmlspecialchars((string)($editProduct['price'] ?? '')) ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Stock</label>
                                <input type="number" name="stock" class="form-control"
                                    min="0"
                                    value="<?= htmlspecialchars((string)($editProduct['stock'] ?? '0')) ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Reorder Level</label>
                                <input type="number" name="reorder_level" class="form-control"
                                    min="0"
                                    value="<?= htmlspecialchars((string)($editProduct['reorder_level'] ?? '10')) ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Expiration Date</label>
                                <input type="date" name="expiration_date" class="form-control"
                                    value="<?= htmlspecialchars($editProduct['expiration_date'] ?? '') ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
                            </div>

                            <div class="col-12">
                                <?php if ($editProduct): ?>
                                    <button type="submit" name="update_product" class="btn btn-primary">
                                        Update Product
                                    </button>
                                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                                <?php else: ?>
                                    <button type="submit" name="add_product" class="btn btn-primary">
                                        Add Product
                                    </button>
                                <?php endif; ?>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- PRODUCT SEARCH -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control"
                            placeholder="Search product name..."
                            value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="products.php" class="btn btn-secondary">Reset</a>
                    </form>
                </div>
            </div>

            <!-- PRODUCT TABLE -->
            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <h5 class="fw-bold mb-3">Product List</h5>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Supplier</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Expiration</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if ($products): ?>

                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><?= $product['product_id'] ?></td>

                                            <td class="fw-semibold">
                                                <?= htmlspecialchars($product['product_name']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($product['category_name'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($product['supplier_name'] ?? 'N/A') ?>
                                            </td>

                                            <td class="text-success fw-bold">
                                                ₱<?= number_format($product['price'], 2) ?>
                                            </td>

                                            <td>
                                                <?php if ($product['stock'] <= $product['reorder_level']): ?>
                                                    <span class="badge bg-danger">
                                                        <?= $product['stock'] ?> Low
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <?= $product['stock'] ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($product['expiration_date'] ?? 'N/A') ?>
                                            </td>

                                            <td>
                                                <a href="products.php?edit=<?= $product['product_id'] ?>"
                                                    class="btn btn-sm btn-warning">Edit</a>

                                                <a href="products.php?delete=<?= $product['product_id'] ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this product?')">
                                                    Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            No products found.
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
