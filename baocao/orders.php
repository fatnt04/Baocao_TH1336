<?php
require_once 'config.php';

if (!checkAuth()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];

// Lấy đơn hàng của khách hàng
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đơn hàng của tôi - TechStore</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <nav class="nav">
            <div class="nav-container">
                <div class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>TechStore</span>
                </div>
                
                <div class="nav-menu" id="navMenu">
                    <a href="index.php" class="nav-link">Trang chủ</a>
                    <a href="index.php#products" class="nav-link">Sản phẩm</a>
                    <a href="index.php#brands" class="nav-link">Thương hiệu</a>
                    <a href="index.php#about" class="nav-link">Giới thiệu</a>
                    <a href="index.php#contact" class="nav-link">Liên hệ</a>
                </div>

                <div class="nav-actions">
                    <div class="user-menu">
                        <button class="user-btn" id="userBtn">
                            <i class="fas fa-user"></i>
                            <span><?php echo $_SESSION['username']; ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu" id="userDropdown">
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user-circle"></i>
                                Thông tin tài khoản
                            </a>
                            <a href="cart.php" class="dropdown-item">
                                <i class="fas fa-shopping-cart"></i>
                                Giỏ hàng của bạn
                            </a>
                            <a href="orders.php" class="dropdown-item">
                                <i class="fas fa-clipboard-list"></i>
                                Quản lý đơn hàng
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item logout">
                                <i class="fas fa-sign-out-alt"></i>
                                Đăng xuất
                            </a>
                        </div>
                    </div>
                    
                    <button class="mobile-toggle" id="mobileToggle">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </div>
        </nav>
    </header>

    <main class="container" style="margin-top: 100px; padding: 0 20px;">
        <h1 style="margin-bottom: 2rem;">Đơn hàng của tôi</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                Đặt hàng thành công! Cảm ơn bạn đã mua sắm tại TechStore.
            </div>
        <?php endif; ?>
        
        <?php if (count($orders) > 0): ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Đơn hàng #<?php echo $order['id']; ?></h3>
                            <p>Ngày đặt: <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                        </div>
                        <div class="order-status">
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php 
                                switch($order['status']) {
                                    case 'pending': echo 'Chờ xác nhận'; break;
                                    case 'confirmed': echo 'Đã xác nhận'; break;
                                    case 'shipped': echo 'Đang giao'; break;
                                    case 'delivered': echo 'Đã giao'; break;
                                    case 'cancelled': echo 'Đã hủy'; break;
                                    default: echo $order['status'];
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="order-total">
                            Tổng tiền: <strong><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> ₫</strong>
                        </div>
                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline btn-sm">
                            <i class="fas fa-eye"></i>
                            Xem chi tiết
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <h3>Bạn chưa có đơn hàng nào</h3>
                <p>Hãy mua sắm và tạo đơn hàng đầu tiên!</p>
                <a href="index.php" class="btn btn-primary">Mua sắm ngay</a>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <!-- Footer content from index.php -->
    </footer>

    <script src="script.js"></script>
</body>
</html>