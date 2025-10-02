<?php
session_start();

// Cấu hình database
$host = 'localhost';
$dbname = 'phone_store';
$username = 'root';
$password = '';

// Base path
$base_url = 'http://localhost/baocao';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database $dbname :" . $e->getMessage());
}

// Hàm kiểm tra đăng nhập
function checkAuth() {
    return isset($_SESSION['user_id']);
}

// Hàm kiểm tra admin
function checkAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Hàm chuyển hướng
function redirect($url) {
    header("Location: $url");
    exit;
}
?>