
<?php
require_once __DIR__ . '/config/database.php';

echo "<h2>Admin Account Diagnostic</h2>";

// Check database name
$dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
echo "Connected Database: " . htmlspecialchars($dbName) . "<br><br>";

// Check admin account
$stmt = $pdo->prepare("
    SELECT user_id, fullname, username, password, role
    FROM users
    WHERE username = ?
");
$stmt->execute(['admin']);

$user = $stmt->fetch();

if (!$user) {
    echo "<strong style='color:red'>Admin account NOT FOUND!</strong>";
} else {
    echo "Admin account FOUND!<br>";
    echo "User ID: " . $user['user_id'] . "<br>";
    echo "Username: " . htmlspecialchars($user['username']) . "<br>";
    echo "Role: " . htmlspecialchars($user['role']) . "<br><br>";

    if (password_verify('admin123', $user['password'])) {
        echo "<strong style='color:green'>Password is CORRECT!</strong>";
    } else {
        echo "<strong style='color:red'>Password does NOT match!</strong>";
    }
}
?>
