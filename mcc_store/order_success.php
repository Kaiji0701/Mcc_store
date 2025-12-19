<?php
require_once 'config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('shop.php');
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id === 0) {
    redirect('shop.php');
}

try {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT o.*, u.username 
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, getUserId()]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        redirect('shop.php');
    }
    
    // Get order items
    $stmt = $conn->prepare("
        SELECT oi.quantity, oi.price, p.name, p.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    redirect('shop.php');
}

include 'includes/header.php';
?>

<div class="order-success-container">
    <div class="order-success-card">
        <div class="success-icon">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
        </div>
        
        <h1 class="success-title">Order Completed Successfully!</h1>
        <p class="success-message">Thank you for your purchase. Your order has been placed and is being processed.</p>
        
        <div class="order-details-card">
            <div class="order-detail-row">
                <span class="detail-label">Order Number</span>
                <span class="detail-value">#<?php echo $order['id']; ?></span>
            </div>
            <div class="order-detail-row">
                <span class="detail-label">Order Date</span>
                <span class="detail-value"><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></span>
            </div>
            <div class="order-detail-row">
                <span class="detail-label">Payment Method</span>
                <span class="detail-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
            </div>
            <div class="order-detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value">
                    <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                        <?php echo $order['status']; ?>
                    </span>
                </span>
            </div>
            <div class="order-detail-row">
                <span class="detail-label">Total Amount</span>
                <span class="detail-value" style="font-size: 1.25rem; font-weight: 600; color: var(--primary);">$<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
        
        <div class="delivery-info-card">
            <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Delivery Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Name</span>
                    <span class="info-text"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email</span>
                    <span class="info-text"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone</span>
                    <span class="info-text"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Address</span>
                    <span class="info-text"><?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></span>
                </div>
            </div>
        </div>
        
        <div class="order-items-card">
            <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Items Ordered</h3>
            <div class="success-items-list">
                <?php foreach ($items as $item): ?>
                    <div class="success-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="success-item-image">
                        <div class="success-item-details">
                            <div class="success-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="success-item-qty">Quantity: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></div>
                        </div>
                        <div class="success-item-price">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Added estimated delivery notice -->
        <div style="background: var(--card-bg); padding: 1rem; border-radius: 8px; margin-top: 1.5rem; border-left: 3px solid var(--primary);">
            <p style="color: var(--text-secondary); margin: 0;">
                <strong>Estimated Delivery:</strong> Your order will be processed and shipped within 2-3 business days. 
                You can track your order status in the "My Orders" section.
            </p>
        </div>
        
        <div class="success-actions">
            <!-- Using relative path for my_orders.php -->
            <a href="my_orders.php" class="btn-primary">View My Orders</a>
            <a href="shop.php" class="btn-secondary">Continue Shopping</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
