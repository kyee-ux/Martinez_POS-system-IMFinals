<?php
session_start();
require_once 'functions.php';

$customers = getAllCustomers();
$products = getAllProducts();

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add to cart
    if (isset($_POST['add_to_cart'])) {
        $product_id = $_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        $price = (float)$_POST['price'];
        
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] == $product_id) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id' => $product_id,
                'quantity' => $quantity,
                'price' => $price
            ];
        }
        header("Location: transactions.php");
        exit();
    }
    
    // Remove from cart
    if (isset($_POST['remove'])) {
        $index = $_POST['index'];
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        header("Location: transactions.php");
        exit();
    }
    
    // Clear cart
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
        header("Location: transactions.php");
        exit();
    }
    
    // Checkout
    if (isset($_POST['checkout'])) {
        if (empty($_SESSION['cart'])) {
            $error = "Cart is empty!";
        } else {
            $items = [];
            $error = null;
            foreach($_SESSION['cart'] as $item) {
                $product = getProduct($item['product_id']);
                if ($product['stock'] < $item['quantity']) {
                    $error = "Insufficient stock for: " . $product['name'];
                    break;
                }
                $items[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $product['price']
                ];
            }
            
            if (!$error) {
                $trans_id = createTransaction($_POST['customer_id'], $items, $_POST['payment_method']);
                if ($trans_id === false) {
                    $error = "Transaction failed! Check error log or try again. (Products may be missing/out of stock)";
                } else {
                    $_SESSION['cart'] = [];
                    header("Location: transactions.php?success=" . $trans_id);
                    exit();
                }
            }
        }
    }
}

$success = isset($_GET['success']) ? $_GET['success'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Transaction - POS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container full-width">
        <div class="page-header">
            <h1>🛒 Point of Sale</h1>
            <a href="index.php" class="btn-back">← Dashboard</a>
        </div>
        
        <?php if($success): ?>
            <div class="alert success">
                ✅ Transaction #<?= $success ?> completed successfully!
                <a href="transaction_items.php?id=<?= $success ?>" class="btn-small">Print Receipt</a>
            </div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert error">❌ <?= $error ?></div>
        <?php endif; ?>
        
        <div class="pos-layout">
            <!-- Products Panel -->
            <div class="products-panel">
                <h2>📦 Products</h2>
                <div class="search-box">
                    <input type="text" id="searchProduct" placeholder="🔍 Search products..." onkeyup="filterProducts()">
                </div>
                <div class="products-grid" id="productsGrid">
                    <?php foreach($products as $p): ?>
                        <?php if($p['stock'] > 0): ?>
                        <div class="product-card" data-name="<?= strtolower($p['name']) ?>">
                            <h3><?= htmlspecialchars($p['name']) ?></h3>
                            <div class="price">₱<?= number_format($p['price'], 2) ?></div>
                            <div class="stock">Stock: <?= $p['stock'] ?></div>
                            <form method="POST" class="add-form">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="price" value="<?= $p['price'] ?>">
                                <input type="number" name="quantity" value="1" min="1" max="<?= $p['stock'] ?>">
                                <button type="submit" name="add_to_cart">+ Add</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Cart Panel -->
            <div class="cart-panel">
                <h2>🛒 Current Order</h2>
                
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="empty-cart">Cart is empty. Add products to continue.</div>
                <?php else: ?>
                    <form method="POST" id="checkoutForm">
                        <div class="customer-select">
                            <label>👤 Select Customer:</label>
                            <select name="customer_id" required>
                                <option value="">Walk-in Customer</option>
                                <?php foreach($customers as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="cart-items">
                            <table class="cart-table">
                                <thead>
                                    <tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total = 0;
                                    foreach($_SESSION['cart'] as $index => $item): 
                                        $product = getProduct($item['product_id']);
                                        $subtotal = $item['price'] * $item['quantity'];
                                        $total += $subtotal;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($product['name']) ?></td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td>₱<?= number_format($item['price'], 2) ?></td>
                                        <td>₱<?= number_format($subtotal, 2) ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="index" value="<?= $index ?>">
                                                <button type="submit" name="remove" class="btn-remove" onclick="return confirm('Remove item?')">✖</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr class="total-row">
                                        <td colspan="3"><strong>TOTAL:</strong></td>
                                        <td colspan="2"><strong>₱<?= number_format($total, 2) ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="payment-section">
                            <label>💳 Payment Method:</label>
                            <select name="payment_method" required>
                                <option value="cash">Cash</option>
                                <option value="card">Credit/Debit Card</option>
                                <option value="gcash">GCash</option>
                            </select>
                        </div>
                        
                        <div class="cart-actions">
                            <button type="submit" name="clear_cart" class="btn-clear" onclick="return confirm('Clear entire cart?')">🗑️ Clear Cart</button>
                            <button type="submit" name="checkout" class="btn-checkout">✅ Complete Transaction</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
    function filterProducts() {
        let input = document.getElementById('searchProduct');
        let filter = input.value.toLowerCase();
        let products = document.getElementsByClassName('product-card');
        
        for (let i = 0; i < products.length; i++) {
            let name = products[i].getAttribute('data-name');
            if (name.includes(filter)) {
                products[i].style.display = "";
            } else {
                products[i].style.display = "none";
            }
        }
    }
    </script>
</body>
</html>