
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// ADD CATEGORY
if (isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);

    if ($category_name === '') {
        $error = "Category name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO categories (category_name)
                VALUES (?)
            ");
            $stmt->execute([$category_name]);

            $message = "Category added successfully!";
        } catch (PDOException $e) {
            $error = "Unable to add category: " . $e->getMessage();
        }
    }
}

// UPDATE CATEGORY
if (isset($_POST['update_category'])) {
    $category_id = (int) $_POST['category_id'];
    $category_name = trim($_POST['category_name']);

    if ($category_name === '') {
        $error = "Category name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE categories
                SET category_name = ?
                WHERE category_id = ?
            ");
            $stmt->execute([$category_name, $category_id]);

            $message = "Category updated successfully!";
        } catch (PDOException $e) {
            $error = "Unable to update category: " . $e->getMessage();
        }
    }
}

// DELETE CATEGORY
if (isset($_GET['delete'])) {
    $category_id = (int) $_GET['delete'];

    try {
        $stmt = $pdo->prepare("
            DELETE FROM categories
            WHERE category_id = ?
        ");
        $stmt->execute([$category_id]);

        $message = "Category deleted successfully!";
    } catch (PDOException $e) {
        $error = "Cannot delete this category because it is being used by a product.";
    }
}

// GET CATEGORY FOR EDIT
$editCategory = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT * FROM categories
        WHERE category_id = ?
    ");
    $stmt->execute([(int) $_GET['edit']]);
    $editCategory = $stmt->fetch();
}

// SEARCH
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT categories.*,
           COUNT(products.product_id) AS total_products
    FROM categories
    LEFT JOIN products
        ON categories.category_id = products.category_id
    WHERE categories.category_name LIKE ?
    GROUP BY categories.category_id
    ORDER BY categories.category_id DESC
");

$stmt->execute(["%$search%"]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories | ChickenCare</title>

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
                <a href="categories.php" class="nav-link active mb-2">📂 Categories</a>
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
                <h2 class="fw-bold">Category Management</h2>
                <p class="text-muted">
                    Organize your chicken vitamins and product categories.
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

            <!-- CATEGORY FORM -->
            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">
                        <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
                    </h5>

                    <form method="POST">

                        <?php if ($editCategory): ?>
                            <input type="hidden" name="category_id"
                                value="<?= $editCategory['category_id'] ?>">
                        <?php endif; ?>

                        <div class="row g-3">

                            <div class="col-md-8">
                                <label class="form-label">Category Name</label>

                                <input type="text"
                                    name="category_name"
                                    class="form-control"
                                    placeholder="Enter category name"
                                    value="<?= htmlspecialchars($editCategory['category_name'] ?? '') ?>"
                                    required>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">

                                <?php if ($editCategory): ?>

                                    <button type="submit"
                                        name="update_category"
                                        class="btn btn-primary me-2">
                                        Update Category
                                    </button>

                                    <a href="categories.php"
                                        class="btn btn-secondary">
                                        Cancel
                                    </a>

                                <?php else: ?>

                                    <button type="submit"
                                        name="add_category"
                                        class="btn btn-primary">
                                        Add Category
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
                            placeholder="Search category..."
                            value="<?= htmlspecialchars($search) ?>">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>

                        <a href="categories.php" class="btn btn-secondary">
                            Reset
                        </a>

                    </form>

                </div>
            </div>

            <!-- CATEGORY TABLE -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Category List</h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Total Products</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($categories): ?>

                                    <?php foreach ($categories as $category): ?>

                                        <tr>

                                            <td>
                                                <?= $category['category_id'] ?>
                                            </td>

                                            <td class="fw-semibold">
                                                <?= htmlspecialchars($category['category_name']) ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-primary">
                                                    <?= $category['total_products'] ?> Products
                                                </span>
                                            </td>

                                            <td>

                                                <a href="categories.php?edit=<?= $category['category_id'] ?>"
                                                    class="btn btn-sm btn-warning">
                                                    Edit
                                                </a>

                                                <a href="categories.php?delete=<?= $category['category_id'] ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this category?')">
                                                    Delete
                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            No categories found.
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
