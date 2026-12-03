
<?php
require_once __DIR__ . '/config/database.php';

$fullname = "System Administrator";
$username = "admin";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$role = "admin";

try {

    $stmt = $pdo->prepare("
        INSERT INTO users (fullname, username, password, role)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            fullname = VALUES(fullname),
            password = VALUES(password),
            role = VALUES(role)
    ");

    $stmt->execute([
        $fullname,
        $username,
        $password,
        $role
    ]);

    echo "Admin account successfully created or reset!";
    echo "<br>Username: admin";
    echo "<br>Password: admin123";

} catch (PDOException $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
