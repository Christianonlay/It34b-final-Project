
<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// ADMIN ONLY
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$error = "";

// ADD OR UPDATE USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {

    $user_id = (int)($_POST['user_id'] ?? 0);
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'cashier';

    if ($fullname === '' || $username === '') {
        $error = "Full name and username are required.";
    } elseif (!in_array($role, ['admin', 'cashier'], true)) {
        $error = "Invalid user role.";
    } elseif ($user_id === 0 && $password === '') {
        $error = "Password is required for a new user.";
    } else {
        try {

            if ($user_id > 0) {

                // UPDATE USER
                if ($password !== '') {

                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET fullname = ?,
                            username = ?,
                            password = ?,
                            role = ?
                        WHERE user_id = ?
                    ");

                    $stmt->execute([
                        $fullname,
                        $username,
                        $hashedPassword,
                        $role,
                        $user_id
                    ]);

                } else {

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET fullname = ?,
                            username = ?,
                            role = ?
                        WHERE user_id = ?
                    ");

                    $stmt->execute([
                        $fullname,
                        $username,
                        $role,
                        $user_id
                    ]);
                }

                $message = "User updated successfully!";

            } else {

                // ADD USER
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (fullname, username, password, role)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $fullname,
                    $username,
                    $hashedPassword,
                    $role
                ]);

                $message = "User added successfully!";
            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $error = "Username already exists or this user cannot be updated.";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// DELETE USER
if (isset($_GET['delete'])) {

    $delete_id = (int)$_GET['delete'];

    if ($delete_id === (int)$_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
    } else {
        try {

            $stmt = $pdo->prepare("
                DELETE FROM users
                WHERE user_id = ?
            ");

            $stmt->execute([$delete_id]);

            $message = "User deleted successfully!";

        } catch (PDOException $e) {
            $error = "This user has existing transaction records and cannot be deleted.";
        }
    }
}

// SEARCH USERS
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT user_id, fullname, username, role, created_at
    FROM users
    WHERE fullname LIKE ?
       OR username LIKE ?
    ORDER BY user_id DESC
");

$stmt->execute([
    "%$search%",
    "%$search%"
]);

$users = $stmt->fetchAll();

// EDIT USER
$editUser = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT user_id, fullname, username, role
        FROM users
        WHERE user_id = ?
    ");

    $stmt->execute([$edit_id]);
    $editUser = $stmt->fetch();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | ChickenCare</title>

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
                <a href="reports.php" class="nav-link text-white mb-2">📊 Reports</a>
                <a href="users.php" class="nav-link active mb-2">👥 Users</a>

                <hr>
                <a href="logout.php" class="nav-link text-danger">🚪 Logout</a>

            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">

            <div class="mb-4">
                <h2 class="fw-bold">User Management</h2>
                <p class="text-muted">
                    Manage administrator and cashier accounts.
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

            <div class="row g-4">

                <!-- USER FORM -->
                <div class="col-lg-4">

                    <div class="card shadow-sm border-0">

                        <div class="card-body">

                            <h5 class="fw-bold mb-3">
                                <?= $editUser ? 'Edit User' : 'Add New User' ?>
                            </h5>

                            <form method="POST">

                                <input type="hidden"
                                    name="user_id"
                                    value="<?= htmlspecialchars((string)($editUser['user_id'] ?? 0)) ?>">

                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>

                                    <input type="text"
                                        name="fullname"
                                        class="form-control"
                                        value="<?= htmlspecialchars($editUser['fullname'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Username</label>

                                    <input type="text"
                                        name="username"
                                        class="form-control"
                                        value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Password
                                    </label>

                                    <input type="password"
                                        name="password"
                                        class="form-control"
                                        <?= $editUser ? '' : 'required' ?>>

                                    <?php if ($editUser): ?>
                                        <small class="text-muted">
                                            Leave blank to keep the current password.
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">User Role</label>

                                    <select name="role" class="form-select" required>

                                        <option value="cashier"
                                            <?= ($editUser['role'] ?? 'cashier') === 'cashier' ? 'selected' : '' ?>>
                                            Cashier
                                        </option>

                                        <option value="admin"
                                            <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                                            Admin
                                        </option>

                                    </select>
                                </div>

                                <button type="submit"
                                    name="save_user"
                                    class="btn btn-primary w-100">
                                    <?= $editUser ? 'Update User' : 'Save User' ?>
                                </button>

                                <?php if ($editUser): ?>
                                    <a href="users.php"
                                        class="btn btn-secondary w-100 mt-2">
                                        Cancel
                                    </a>
                                <?php endif; ?>

                            </form>

                        </div>
                    </div>
                </div>

                <!-- USERS TABLE -->
                <div class="col-lg-8">

                    <div class="card shadow-sm border-0">

                        <div class="card-body">

                            <h5 class="fw-bold mb-3">Registered Users</h5>

                            <!-- SEARCH -->
                            <form method="GET" class="input-group mb-3">

                                <input type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search name or username..."
                                    value="<?= htmlspecialchars($search) ?>">

                                <button type="submit" class="btn btn-primary">
                                    Search
                                </button>

                                <a href="users.php" class="btn btn-secondary">
                                    Reset
                                </a>

                            </form>

                            <div class="table-responsive">

                                <table class="table table-hover align-middle">

                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Full Name</th>
                                            <th>Username</th>
                                            <th>Role</th>
                                            <th>Date Created</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php if ($users): ?>

                                            <?php foreach ($users as $user): ?>

                                                <tr>

                                                    <td>
                                                        #<?= $user['user_id'] ?>
                                                    </td>

                                                    <td class="fw-semibold">
                                                        <?= htmlspecialchars($user['fullname']) ?>
                                                    </td>

                                                    <td>
                                                        <?= htmlspecialchars($user['username']) ?>
                                                    </td>

                                                    <td>
                                                        <?php if ($user['role'] === 'admin'): ?>
                                                            <span class="badge bg-primary">Admin</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Cashier</span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <?= date('M d, Y', strtotime($user['created_at'])) ?>
                                                    </td>

                                                    <td>
                                                        <div class="d-flex gap-1">

                                                            <a href="users.php?edit=<?= $user['user_id'] ?>"
                                                                class="btn btn-sm btn-warning">
                                                                Edit
                                                            </a>

                                                            <?php if ((int)$user['user_id'] !== (int)$_SESSION['user_id']): ?>

                                                                <a href="users.php?delete=<?= $user['user_id'] ?>"
                                                                    class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Are you sure you want to delete this user?')">
                                                                    Delete
                                                                </a>

                                                            <?php endif; ?>

                                                        </div>
                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        <?php else: ?>

                                            <tr>
                                                <td colspan="6" class="text-center text-muted">
                                                    No users found.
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
