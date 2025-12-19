<?php
require_once 'config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('shop.php');
}

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $user_id = getUserId();
    
    try {
        $conn = getConnection();
        
        // Check if product exists
        $stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        
        if ($stmt->fetch()) {
            // Check if item already in cart
            $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($cart_item) {
                // Update quantity
                $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
                $stmt->execute([$cart_item['id']]);
            } else {
                // Insert new item
                $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
                $stmt->execute([$user_id, $product_id]);
            }
            
            header('Location: shop.php?added=1#product-' . $product_id);
            exit;
        }
    } catch(PDOException $e) {
        redirect('shop.php');
    }
}

redirect('shop.php');
?>
