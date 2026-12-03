
<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$menuItems = [
    'dashboard.php' => ['icon' => '🏠', 'label' => 'Dashboard'],
    'products.php'  => ['icon' => '💊', 'label' => 'Products'],
    'categories.php'=> ['icon' => '📂', 'label' => 'Categories'],
    'suppliers.php' => ['icon' => '🚚', 'label' => 'Suppliers'],
    'sales.php'     => ['icon' => '🛒', 'label' => 'Sales'],
    'inventory.php' => ['icon' => '📦', 'label' => 'Inventory'],
    'reports.php'   => ['icon' => '📊', 'label' => 'Reports']
];

if (($_SESSION['user_role'] ?? '') === 'admin') {
    $menuItems['users.php'] = ['icon' => '👥', 'label' => 'Users'];
}
?>

<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>🐔 ChickenCare</h2>
        <p>Vitamins Management</p>
    </div>

    <nav class="sidebar-menu">
        <?php foreach ($menuItems as $page => $item): ?>
            <a href="<?php echo $page; ?>"
               class="<?php echo $currentPage === $page ? 'active' : ''; ?>">
                <span><?php echo $item['icon']; ?></span>
                <?php echo $item['label']; ?>
            </a>
        <?php endforeach; ?>

        <a href="logout.php" class="logout-link">
            <span>🚪</span> Logout
        </a>
    </nav>
</aside>
