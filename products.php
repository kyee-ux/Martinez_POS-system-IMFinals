<?php
require_once 'functions.php';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        createProduct($_POST['name'], $_POST['price'], $_POST['stock'], $_POST['category']);
        $message = "Product added successfully!";
    } elseif (isset($_POST['update'])) {
        updateProduct($_POST['id'], $_POST['name'], $_POST['price'], $_POST['stock'], $_POST['category']);
        $message = "Product updated successfully!";
    }
    header("Location: products.php?msg=" . urlencode($message));
    exit();
}

// Handle DELETE
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    if (deleteProduct($product_id)) {
        header("Location: products.php?msg=" . urlencode("Product deleted successfully!"));
    } else {
        header("Location: products.php?error=" . urlencode("Cannot delete product. It is used in transaction history."));
    }
    exit();
}

$products = getAllProducts();
$success_msg = $_GET['msg'] ?? '';
$error_msg = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>📦 Product Management</h1>
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
        </div>
        
        <?php if($success_msg): ?>
            <div class="alert success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        
        <?php if($error_msg): ?>
            <div class="alert error"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
        
        <!-- Add Product Form -->
        <div class="form-card">
            <h2>Add New Product</h2>
            <form method="POST" class="crud-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" required placeholder="Enter product name">
                    </div>
                    <div class="form-group">
                        <label>Price *</label>
                        <input type="number" step="0.01" name="price" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stock *</label>
                        <input type="number" name="stock" required placeholder="Quantity">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g., Electronics">
                    </div>
                </div>
                <button type="submit" name="add" class="btn-submit">➕ Add Product</button>
            </form>
        </div>
        
        <!-- Products List -->
        <div class="data-card">
            <h2>Product List</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Category</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($products as $p): ?>
                        <tr class="<?= $p['stock'] <= 10 ? 'warning-row' : '' ?>">
                            <form method="POST" class="inline-form">
                                <td><?= $p['id'] ?><input type="hidden" name="id" value="<?= $p['id'] ?>"></td>
                                <td><input type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>" required></td>
                                <td><input type="number" step="0.01" name="price" value="<?= $p['price'] ?>" required></td>
                                <td><input type="number" name="stock" value="<?= $p['stock'] ?>" required></td>
                                <td><input type="text" name="category" value="<?= htmlspecialchars($p['category']) ?>"></td>
                                <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                                <td class="action-buttons">
                                    <button type="submit" name="update" class="btn-update">✏️ Update</button>
                                    <a href="?delete=<?= $p['id'] ?>" class="btn-delete" onclick="return confirm('Delete this product?')">🗑️ Delete</a>
                                </td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($products)): ?>
                        <tr><td colspan="7" class="empty-row">No products found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>