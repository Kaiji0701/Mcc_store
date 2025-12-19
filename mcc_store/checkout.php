<?php
require_once 'config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('shop.php');
}

$user_id = getUserId();

// Get cart items
try {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT c.id as cart_id, c.quantity, p.id as product_id, p.price
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($cart_items) === 0) {
        redirect('cart.php');
    }
    
    // Calculate total
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    // Process checkout
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_email = trim($_POST['customer_email'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $customer_address = trim($_POST['customer_address'] ?? '');
        $payment_method = $_POST['payment_method'] ?? '';
        
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address) || empty($payment_method)) {
            $error = 'All fields are required.';
        } else {
            try {
                $conn->beginTransaction();
                
                $stmt = $conn->prepare("
                    INSERT INTO orders (user_id, total_amount, status, payment_method, customer_name, customer_email, customer_phone, customer_address) 
                    VALUES (?, ?, 'Pending', ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $total, $payment_method, $customer_name, $customer_email, $customer_phone, $customer_address]);
                $order_id = $conn->lastInsertId();
                
                // Create order items
                foreach ($cart_items as $item) {
                    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                }
                
                // Clear cart
                $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $conn->commit();
                redirect('order_success.php?order_id=' . $order_id);
            } catch(PDOException $e) {
                $conn->rollBack();
                $error = 'Checkout failed. Please try again.';
            }
        }
    }
} catch(PDOException $e) {
    redirect('cart.php');
}

include 'includes/header.php';
?>

<div class="form-container" style="max-width: 700px;">
    <h2 class="form-title">Checkout</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="checkout-sections">
            <div class="checkout-section">
                <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Customer Information</h3>
                
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="customer_name" class="form-input" required value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="customer_email" class="form-input" required value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="customer_phone" class="form-input" required placeholder="09XXXXXXXXX" value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Complete Address *</label>
                    <textarea name="customer_address" class="form-input" rows="3" required placeholder="Street, Barangay, City, Province"><?php echo htmlspecialchars($_POST['customer_address'] ?? ''); ?></textarea>
                </div>

                <!-- Added payment method selection -->
                <div class="form-group">
                    <label class="form-label">Payment Method *</label>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="GCash" required <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'GCash') ? 'checked' : ''; ?>>
                            <span class="payment-label">
                                <span style="font-weight: 500;">GCash</span>
                                <span style="font-size: 0.85rem; color: var(--text-secondary);">Pay using GCash mobile wallet</span>
                            </span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Cash on Delivery" required <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'Cash on Delivery') ? 'checked' : ''; ?>>
                            <span class="payment-label">
                                <span style="font-weight: 500;">Cash on Delivery</span>
                                <span style="font-size: 0.85rem; color: var(--text-secondary);">Pay when you receive your order</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="checkout-section">
                <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Order Summary</h3>
                <div style="margin-bottom: 1rem;">
                    <?php foreach ($cart_items as $item): 
                        $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
                        $stmt->execute([$item['product_id']]);
                        $product = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                        <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; color: var(--text-secondary);">
                            <span><?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($product['name']); ?></span>
                            <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="cart-total">
                    <span>Total</span>
                    <span>$<?php echo number_format($total, 2); ?></span>
                </div>
            </div>
        </div>
        
        <button type="submit" class="btn-primary form-button">Complete Order</button>
        <a href="cart.php" class="btn-secondary form-button">Back to Cart</a>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
