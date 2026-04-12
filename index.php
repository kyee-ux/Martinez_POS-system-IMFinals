<?php
require_once 'functions.php';
$stats = getStats();
$transactions = getAllTransactions();
$products = getAllProducts();

// Handle DELETE transaction
if (isset($_GET['delete'])) {
    // Delete transaction items first
    global $pdo;
    $pdo->prepare("DELETE FROM transaction_items WHERE transaction_id = ?")->execute([$_GET['delete']]);
    $pdo->prepare("DELETE FROM transactions WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: index.php?msg=Transaction deleted successfully!");
    exit();
}

$success_msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏪 POS System Dashboard</h1>
            <div class="datetime"><?= date('F d, Y h:i A') ?></div>
        </div>
        
        <?php if($success_msg): ?>
            <div class="alert success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?= $stats['customers'] ?></h3>
                    <p>Customers</p>
                </div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?= $stats['products'] ?></h3>
                    <p>Products</p>
                </div>
            </div>
            <div class="stat-card orange">
                <div class="stat-icon">🧾</div>
                <div class="stat-info">
                    <h3><?= $stats['transactions'] ?></h3>
                    <p>Transactions</p>
                </div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>₱<?= number_format($stats['revenue'], 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>
        
        <!-- Navigation Buttons -->
        <div class="nav-buttons">
            <a href="customers.php" class="nav-btn customers">👥 Manage Customers</a>
            <a href="products.php" class="nav-btn products">📦 Manage Products</a>
            <a href="transactions.php" class="nav-btn transactions">🛒 New Transaction</a>
        </div>
        
        <!-- Recent Transactions -->
        <div class="recent-section">
            <h2>Recent Transactions</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach(array_slice($transactions, 0, 10) as $t): ?>
                        <tr>
                            <td>#<?= $t['id'] ?></td>
                            <td><?= htmlspecialchars($t['customer_name'] ?? 'Guest') ?></td>
                            <td class="amount">₱<?= number_format($t['total_amount'], 2) ?></td>
                            <td><?= ucfirst($t['payment_method']) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($t['transaction_date'])) ?></td>
                            <td>
                                <a href="transaction_items.php?id=<?= $t['id'] ?>" class="btn-small">View</a>
                                <a href="?delete=<?= $t['id'] ?>" class="btn-delete btn-small" onclick="return confirm('Delete transaction #<?= $t['id'] ?>?')">🗑️ Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($transactions)): ?>
                        <tr><td colspan="6" class="empty-row">No transactions yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Low Stock Alert -->
        <div class="low-stock-section">
            <h2>⚠️ Low Stock Products</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Product</th><th>Current Stock</th><th>Category</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($products as $p): ?>
                            <?php if($p['stock'] <= 10): ?>
                            <tr class="warning">
                                <td><?= htmlspecialchars($p['name']) ?></td>
                                <td><?= $p['stock'] ?> units</td>
                                <td><?= $p['category'] ?></td>
                                <td><a href="products.php" class="btn-small">Restock</a></td>
                            </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if(empty(array_filter($products, fn($p) => $p['stock'] <= 10))): ?>
                        <tr><td colspan="4" class="empty-row">All products have sufficient stock</td></tr>
                        <?php endif; ?>
                    </tbody>
