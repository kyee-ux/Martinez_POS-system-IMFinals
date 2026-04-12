<?php
require_once 'functions.php';

$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id == 0) {
    header("Location: index.php");
    exit();
}

$transaction = getTransaction($transaction_id);
if (!$transaction) {
    header("Location: index.php");
    exit();
}

$items = getTransactionItems($transaction_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction #<?= $transaction_id ?> - Receipt</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container receipt-container">
        <div class="receipt" id="receipt">
            <div class="receipt-header">
                <h1>🏪 POS System</h1>
                <p>123 Main Street, City</p>
                <p>Tel: (123) 456-7890</p>
                <hr>
                <h2>OFFICIAL RECEIPT</h2>
                <p><strong>Transaction #:</strong> <?= $transaction['id'] ?></p>
                <p><strong>Date:</strong> <?= date('F d, Y h:i A', strtotime($transaction['transaction_date'])) ?></p>
                <p><strong>Customer:</strong> <?= htmlspecialchars($transaction['customer_name'] ?? 'Walk-in Customer') ?></p>
                <p><strong>Payment:</strong> <?= ucfirst($transaction['payment_method']) ?></p>
                <hr>
            </div>
            
            <div class="receipt-body">
                <table class="receipt-table">
                    <thead>
                        <tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>₱<?= number_format($item['price'], 2) ?></td>
                            <td>₱<?= number_format($item['subtotal'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-line">
                            <td colspan="3"><strong>TOTAL</strong></td>
                            <td><strong>₱<?= number_format($transaction['total_amount'], 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="receipt-footer">
                <hr>
                <p>Thank you for your purchase!</p>
                <p>*** This serves as an official receipt ***</p>
            </div>
        </div>
        
        <div class="receipt-actions">
            <button onclick="window.print()" class="btn-print">🖨️ Print Receipt</button>
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
            <a href="transactions.php" class="btn-new">🛒 New Transaction</a>
        </div>
    </div>
    
    <style>
        @media print {
            .receipt-actions, .btn-back, .btn-print, .btn-new {
                display: none;
            }
            .receipt-container {
                margin: 0;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
            }
        }
    </style>
</body>
</html>