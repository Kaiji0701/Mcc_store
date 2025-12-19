<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

try {
    $conn = getConnection();
    
    // Get statistics
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $product_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM orders");
    $order_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'buyer'");
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders");
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch(PDOException $e) {
    $error = 'Error loading dashboard data.';
}

include 'includes/header.php';
?>

<div class="container">
    <h2 class="section-title">Admin Dashboard</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php else: ?>
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $product_count; ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $order_count; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $user_count; ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">$<?php echo number_format($total_revenue, 0); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        
        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <a href="sell.php" class="btn-primary">Add New Product</a>
            <a href="admin_orders.php" class="btn-secondary">View All Orders</a>
            <a href="shop.php" class="btn-secondary">View Products</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
