<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCC Online Store</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="logo">MCC Store</a>
                <div class="nav-links">
                    <?php if (isLoggedIn()): ?>
                        <a href="shop.php" class="nav-link <?php echo $current_page === 'shop.php' ? 'active' : ''; ?>">Shop</a>
                        <?php if (isAdmin()): ?>
                            <!-- Updated dashboard link to new analytics dashboard -->
                            <a href="admin/dashboard.php" class="nav-link <?php echo $current_page === 'admin/dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
                            <a href="sell.php" class="nav-link <?php echo $current_page === 'sell.php' ? 'active' : ''; ?>">Add Product</a>
                            <a href="admin_orders.php" class="nav-link <?php echo $current_page === 'admin_orders.php' ? 'active' : ''; ?>">All Orders</a>
                        <?php else: ?>
                            <a href="cart.php" class="nav-link <?php echo $current_page === 'cart.php' ? 'active' : ''; ?>">Cart</a>
                            <a href="my_orders.php" class="nav-link <?php echo $current_page === 'my_orders.php' ? 'active' : ''; ?>">My Orders</a>
                        <?php endif; ?>
                        <a href="logout.php" class="btn-secondary">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-secondary">Login</a>
                        <a href="register.php" class="btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <main class="main-content">

</main>
</body>
</html>
