<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $image_url = trim($_POST['image_url']);
    
    if (empty($name) || empty($description) || $price <= 0 || empty($image_url)) {
        $error = 'All fields are required and price must be greater than 0.';
    } else {
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image_url) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $image_url]);
            $success = 'Product added successfully!';
            
            // Clear form
            $_POST = [];
        } catch(PDOException $e) {
            $error = 'Failed to add product. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="form-container" style="max-width: 600px;">
    <h2 class="form-title">Add New Product</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-input" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-textarea" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Price ($)</label>
            <input type="number" name="price" class="form-input" step="0.01" min="0.01" required value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Image URL</label>
            <input type="url" name="image_url" class="form-input" required value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>">
            <small style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.25rem; display: block;">
                Use Unsplash or similar image hosting services
            </small>
        </div>
        
        <button type="submit" class="btn-primary form-button">Add Product</button>
        <a href="admin_dashboard.php" class="btn-secondary form-button">Back to Dashboard</a>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
