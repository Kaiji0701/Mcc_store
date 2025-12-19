<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$success = isset($_GET['added']) ? 'Product added to cart!' : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

include 'includes/header.php';
?>

<!-- Fixed notification stays at top -->
<?php if ($success): ?>
    <div class="alert alert-success" style="position: fixed; top: 80px; left: 50%; transform: translateX(-50%); z-index: 1000; max-width: 400px; animation: slideDown 0.3s ease;">
        <?php echo $success; ?>
    </div>
    <script>
        // Auto hide notification after 3 seconds
        setTimeout(function() {
            const alert = document.querySelector('.alert-success');
            if (alert) {
                alert.style.animation = 'slideUp 0.3s ease';
                setTimeout(() => alert.remove(), 300);
            }
        }, 3000);
    </script>
<?php endif; ?>

<div class="container">
    <div class="section-header">
        <h2 class="section-title">All Products</h2>
        <div style="display: flex; gap: 1rem; align-items: center;">
            <!-- Added search form -->
            <form method="GET" action="shop.php" style="display: flex; gap: 0.5rem;">
                <input type="text" name="search" placeholder="Search products..." class="form-input" style="margin: 0; max-width: 300px;" value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-secondary">Search</button>
                <?php if ($search): ?>
                    <a href="shop.php" class="btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
            <?php if (isAdmin()): ?>
                <a href="sell.php" class="btn-primary">Add New Product</a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php
    try {
        $conn = getConnection();
        
        if ($search) {
            $stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY created_at DESC");
            $searchTerm = "%{$search}%";
            $stmt->execute([$searchTerm, $searchTerm]);
        } else {
            $stmt = $conn->prepare("SELECT * FROM products ORDER BY created_at DESC");
            $stmt->execute();
        }
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($products) > 0):
    ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <!-- Added id anchor for scroll position -->
                <div class="product-card" id="product-<?php echo $product['id']; ?>">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                        <div class="product-footer">
                            <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                            <?php if (!isAdmin()): ?>
                                <a href="add_to_cart.php?id=<?php echo $product['id']; ?>" class="btn-primary">Add to Cart</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php
        else:
            if ($search) {
                echo '<div class="empty-state"><p class="empty-state-title">No products found for "' . htmlspecialchars($search) . '"</p></div>';
            } else {
                echo '<div class="empty-state"><p class="empty-state-title">No products available.</p></div>';
            }
        endif;
    } catch(PDOException $e) {
        echo '<div class="alert alert-error">Error loading products.</div>';
    }
    ?>
</div>

<?php include 'includes/footer.php'; ?>
