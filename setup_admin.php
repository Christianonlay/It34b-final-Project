
<?php
require_once __DIR__ . '/config/database.php';

$fullname = "System Administrator";
$username = "admin";
$plainPassword = "admin123";
$role = "admin";

try {

    // Generate a secure password hash
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    // Check if admin already exists
    $check = $pdo->prepare("
        SELECT user_id
        FROM users
        WHERE username = ?
    ");

    $check->execute([$username]);
    $existingAdmin = $check->fetch();

    if ($existingAdmin) {

        // Update existing admin account
        $stmt = $pdo->prepare("
            UPDATE users
            SET fullname = ?,
                password = ?,
                role = ?
            WHERE username = ?
        ");

        $stmt->execute([
            $fullname,
            $hashedPassword,
            $role,
            $username
        ]);

        echo "Admin account successfully updated!";

    } else {

        // Create new admin account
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

        echo "Admin account successfully created!";
    }

    echo "<br><br>Username: admin";
    echo "<br>Password: admin123";

} catch (PDOException $e) {

    echo "Database Error: " . htmlspecialchars($e->getMessage());

}
?>
