<?php

require_once 'db.php';

// ============ CUSTOMER CRUD ============
function getAllCustomers() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM customers ORDER BY id DESC");
    return $stmt->fetchAll();
}

function getCustomer($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createCustomer($name, $email, $phone, $address) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $email, $phone, $address]);
}

function updateCustomer($id, $name, $email, $phone, $address) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE customers SET name=?, email=?, phone=?, address=? WHERE id=?");
    return $stmt->execute([$name, $email, $phone, $address, $id]);
}

function deleteCustomer($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM customers WHERE id=?");
    return $stmt->execute([$id]);
}

// ============ PRODUCT CRUD ============
function getAllProducts() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
    return $stmt->fetchAll();
}

function getProduct($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createProduct($name, $price, $stock, $category) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, category) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $price, $stock, $category]);
}

function updateProduct($id, $name, $price, $stock, $category) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE products SET name=?, price=?, stock=?, category=? WHERE id=?");
    return $stmt->execute([$name, $price, $stock, $category, $id]);
}

function deleteProduct($id) {
    global $pdo;
    
    // Check if product is used in any transactions
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM transaction_items WHERE product_id = ?");
    $check_stmt->execute([$id]);
    $usage_count = $check_stmt->fetchColumn();
    
    if ($usage_count > 0) {
        return false; // Cannot delete - product is used in transactions
    }
    
    // Safe to delete
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
    return $stmt->execute([$id]);
}

// ============ TRANSACTION CRUD ============
function getAllTransactions() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT t.*, c.name as customer_name 
        FROM transactions t 
        LEFT JOIN customers c ON t.customer_id = c.id 
        ORDER BY t.id DESC
    ");
    return $stmt->fetchAll();
}

function getTransaction($id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT t.*, c.name as customer_name 
        FROM transactions t 
        LEFT JOIN customers c ON t.customer_id = c.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getTransactionItems($transaction_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT ti.*, p.name as product_name 
        FROM transaction_items ti 
        JOIN products p ON ti.product_id = p.id 
        WHERE ti.transaction_id = ?
        ORDER BY ti.id ASC
    ");
    $stmt->execute([$transaction_id]);
    return $stmt->fetchAll();
}

function createTransaction($customer_id, $items, $payment_method) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Calculate total
        $total = 0;
        foreach($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        // Insert transaction
        $cust_id = empty($customer_id) ? null : $customer_id;
        $stmt = $pdo->prepare("INSERT INTO transactions (customer_id, total_amount, payment_method, status) VALUES (?, ?, ?, 'completed')");
        $stmt->execute([$cust_id, $total, $payment_method]);
        $transaction_id = $pdo->lastInsertId();
        
        // Insert items and update stock
        $stmt_item = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        
        foreach($items as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            $stmt_item->execute([$transaction_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal]);
            $stmt_stock->execute([$item['quantity'], $item['product_id']]);
        }
        
        $pdo->commit();
        return $transaction_id;
    } catch(Exception $e) {
        $pdo->rollBack();
        error_log("Transaction failed: " . $e->getMessage());
        return false;
    }
}

// ============ HELPER FUNCTIONS ============
function getStats() {
    global $pdo;
    $customers = $pdo->query("SELECT COUNT(*) as count FROM customers")->fetch();
    $products = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch();
    $transactions = $pdo->query("SELECT COUNT(*) as count FROM transactions")->fetch();
    $revenue = $pdo->query("SELECT SUM(total_amount) as total FROM transactions")->fetch();
    
    return [
        'customers' => $customers['count'],
        'products' => $products['count'],
        'transactions' => $transactions['count'],
        'revenue' => $revenue['total'] ?? 0
    ];
}
?>
