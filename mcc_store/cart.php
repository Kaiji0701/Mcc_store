<?php
require_once 'config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('shop.php');
}

$user_id = getUserId();

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        $cart_id = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        try {
            $conn = getConnection();
            if ($quantity > 0) {
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $user_id]);
            } else {
                $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $user_id]);
            }
        } catch(PDOException $e) {
            // Handle error
        }
    } elseif (isset($_POST['remove_item'])) {
        $cart_id = (int)$_POST['cart_id'];
        
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
        } catch(PDOException $e) {
            // Handle error
        }
    }
    
    redirect('cart.php');
}

include 'includes/header.php';
?>

<div class="cart-container">
    <div class="container">
        <h2 class="section-title">Shopping Cart</h2>
        
        <?php
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("
                SELECT c.id as cart_id, c.quantity, p.id, p.name, p.description, p.price, p.image_url
                FROM cart c
                JOIN products p ON c.product_id = p.id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$user_id]);
            $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($cart_items) > 0):
                $total = 0;
        ?>
            <div class="cart-items">
                <?php foreach ($cart_items as $item): 
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                ?>
                    <div class="cart-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="cart-item-image">
                        <div class="cart-item-details">
                            <h3 class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="cart-item-price">$<?php echo number_format($item['price'], 2); ?> each</p>
                            <div class="cart-item-actions">
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="0" class="quantity-input">
                                    <button type="submit" name="update_cart" class="btn-secondary">Update</button>
                                </form>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <button type="submit" name="remove_item" class="btn-secondary">Remove</button>
                                </form>
                            </div>
                        </div>
                        <div>
                            <p style="font-size: 1.25rem; font-weight: 600;">$<?php echo number_format($subtotal, 2); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <div class="cart-total">
                    <span>Total</span>
                    <span>$<?php echo number_format($total, 2); ?></span>
                </div>
                <a href="checkout.php" class="btn-primary form-button">Proceed to Checkout</a>
            </div>
        <?php
            else:
                echo '<div class="empty-state"><p class="empty-state-title">Your cart is empty.</p><a href="shop.php" class="btn-primary">Continue Shopping</a></div>';
            endif;
        } catch(PDOException $e) {
            echo '<div class="alert alert-error">Error loading cart.</div>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
