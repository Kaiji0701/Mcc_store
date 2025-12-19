<?php
require_once 'config.php';
include 'includes/header.php';
?>

<div class="hero">
    <div class="container">
        <h1 class="hero-title">Curated Products<br>Without Limitation</h1>
        <p class="hero-subtitle">Discover premium quality products carefully selected for those who appreciate excellence and timeless design.</p>
        <div class="hero-cta">
            <?php if (isLoggedIn()): ?>
                <a href="shop.php" class="btn-primary">Explore Collection</a>
            <?php else: ?>
                <a href="register.php" class="btn-primary">Get Started</a>
                <a href="shop.php" class="btn-secondary">Browse Products</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="products-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Featured Products</h2>
            <a href="shop.php" class="btn-secondary">View All</a>
        </div>
        
        <?php
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 6");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($products) > 0):
        ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                            <div class="product-footer">
                                <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                                <?php if (isLoggedIn() && !isAdmin()): ?>
                                    <a href="add_to_cart.php?id=<?php echo $product['id']; ?>" class="btn-primary">Add to Cart</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php
            else:
                echo '<div class="empty-state"><p class="empty-state-title">No products available at the moment.</p></div>';
            endif;
        } catch(PDOException $e) {
            echo '<div class="alert alert-error">Error loading products.</div>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
