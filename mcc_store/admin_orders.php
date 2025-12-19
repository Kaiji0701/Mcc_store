<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $allowed_statuses = ['Pending', 'Approved', 'Shipped', 'Completed'];
    if (in_array($status, $allowed_statuses)) {
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $order_id]);
            $success = 'Order status updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update order status.';
        }
    }
}

include 'includes/header.php';
?>

<div class="orders-container">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">All Orders</h2>
            <a href="admin_dashboard.php" class="btn-secondary">Back to Dashboard</a>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("
                SELECT o.*, u.username 
                FROM orders o
                JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC
            ");
            $stmt->execute();
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($orders) > 0):
                foreach ($orders as $order):
                    // Get order items
                    $stmt = $conn->prepare("
                        SELECT oi.quantity, oi.price, p.name
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = ?
                    ");
                    $stmt->execute([$order['id']]);
                    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-id">Order #<?php echo $order['id']; ?></div>
                        <div style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.25rem;">
                            Customer: <?php echo htmlspecialchars($order['username']); ?> | <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?>
                        </div>
                    </div>
                    <form method="POST" action="" style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <select name="status" class="form-select" style="padding: 0.5rem; min-width: 150px;">
                            <option value="Pending" <?php echo $order['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Approved" <?php echo $order['status'] === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="Shipped" <?php echo $order['status'] === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="Completed" <?php echo $order['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                        <button type="submit" name="update_status" class="btn-primary" style="padding: 0.5rem 1rem;">Update</button>
                    </form>
                </div>
                
                <div class="order-items">
                    <?php foreach ($items as $item): ?>
                        <div class="order-item">
                            <span><?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($item['name']); ?></span>
                            <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-total">
                    <span>Total</span>
                    <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        <?php
                endforeach;
            else:
                echo '<div class="empty-state"><p class="empty-state-title">No orders yet.</p></div>';
            endif;
        } catch(PDOException $e) {
            echo '<div class="alert alert-error">Error loading orders.</div>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
