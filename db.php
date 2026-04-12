<?php
// db.php - PDO Database Connection with SQL Injection Protection
$host = 'localhost';
$dbname = 'pos_system';
$username = 'root';
$password = '';

try {
    // PDO Connection with SQL Injection Protection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // Prevents SQL Injection
} catch(PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}
?>