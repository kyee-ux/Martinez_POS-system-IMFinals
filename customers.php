<?php
require_once 'functions.php';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        createCustomer($_POST['name'], $_POST['email'], $_POST['phone'], $_POST['address']);
        $message = "Customer added successfully!";
    } elseif (isset($_POST['update'])) {
        updateCustomer($_POST['id'], $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['address']);
        $message = "Customer updated successfully!";
    }
    header("Location: customers.php?msg=" . urlencode($message));
    exit();
}

// Handle DELETE
if (isset($_GET['delete'])) {
    deleteCustomer($_GET['delete']);
    header("Location: customers.php?msg=Customer deleted successfully!");
    exit();
}

$customers = getAllCustomers();
$success_msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>👥 Customer Management</h1>
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
        </div>
        
        <?php if($success_msg): ?>
            <div class="alert success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        
        <!-- Add Customer Form -->
        <div class="form-card">
            <h2>Add New Customer</h2>
            <form method="POST" class="crud-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" required placeholder="Enter full name">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="customer@example.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" placeholder="09123456789">
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" rows="2" placeholder="Complete address"></textarea>
                    </div>
                </div>
                <button type="submit" name="add" class="btn-submit">➕ Add Customer</button>
            </form>
        </div>
        
        <!-- Customers List -->
        <div class="data-card">
            <h2>Customer List</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($customers as $c): ?>
                        <tr>
                            <form method="POST" class="inline-form">
                                <td><?= $c['id'] ?><input type="hidden" name="id" value="<?= $c['id'] ?>"></td>
                                <td><input type="text" name="name" value="<?= htmlspecialchars($c['name']) ?>" required></td>
                                <td><input type="email" name="email" value="<?= htmlspecialchars($c['email']) ?>"></td>
                                <td><input type="text" name="phone" value="<?= htmlspecialchars($c['phone']) ?>"></td>
                                <td><input type="text" name="address" value="<?= htmlspecialchars($c['address']) ?>"></td>
                                <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                <td class="action-buttons">
                                    <button type="submit" name="update" class="btn-update">✏️ Update</button>
                                    <a href="?delete=<?= $c['id'] ?>" class="btn-delete" onclick="return confirm('Delete this customer?')">🗑️ Delete</a>
                                </td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($customers)): ?>
                        <tr><td colspan="7" class="empty-row">No customers found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>