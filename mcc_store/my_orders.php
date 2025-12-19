<?php
require_once 'config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('shop.php');
}

$user_id = getUserId();

include 'includes/header.php';
?>

<div class="orders-container">
    <div class="container">
        <h2 class="section-title">My Orders</h2>
        
        <?php
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($orders) > 0):
                foreach ($orders as $order):
                    // Get order items
                    $stmt = $conn->prepare("
                        SELECT oi.quantity, oi.price, p.name, p.image_url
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
                            <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?>
                        </div>
                    </div>
                    <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                        <?php echo $order['status']; ?>
                    </span>
                </div>
                
                <?php if ($order['customer_name']): ?>
                <div class="order-section">
                    <h4 style="font-size: 1rem; margin-bottom: 1rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em;">Delivery Information</h4>
                    <div class="order-info-grid">
                        <div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 0.25rem;">Customer Name</div>
                            <div><?php echo htmlspecialchars($order['customer_name']); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 0.25rem;">Email</div>
                            <div><?php echo htmlspecialchars($order['customer_email']); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 0.25rem;">Phone</div>
                            <div><?php echo htmlspecialchars($order['customer_phone']); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 0.25rem;">Delivery Address</div>
                            <div><?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></div>
                        </div>
                        <!-- Added payment method display -->
                        <?php if ($order['payment_method']): ?>
                        <div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 0.25rem;">Payment Method</div>
                            <div><?php echo htmlspecialchars($order['payment_method']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="order-section">
                    <h4 style="font-size: 1rem; margin-bottom: 1rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em;">Order Items</h4>
                    <div class="order-items">
                        <?php foreach ($items as $item): ?>
                            <div class="order-item-detailed">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px;">
                                <div style="flex: 1;">
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div style="color: var(--text-secondary); font-size: 0.9rem;">Quantity: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></div>
                                </div>
                                <div style="font-weight: 600;">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="order-total">
                    <span>Total Amount</span>
                    <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        <?php
                endforeach;
            else:
                echo '<div class="empty-state"><p class="empty-state-title">You have no orders yet.</p><a href="shop.php" class="btn-primary">Start Shopping</a></div>';
            endif;
        } catch(PDOException $e) {
            echo '<div class="alert alert-error">Error loading orders.</div>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
