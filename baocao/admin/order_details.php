<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

$orderId = $_GET['id'] ?? 0;

if (!$orderId) {
    redirect('orders.php');
    exit;
}

// Lấy thông tin đơn hàng
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.email, u.phone, u.address 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    redirect('orders.php');
    exit;
}

// Lấy chi tiết đơn hàng
$stmt = $pdo->prepare("
    SELECT od.*, p.brand, p.name, p.image_url 
    FROM order_details od 
    JOIN products p ON od.product_id = p.id 
    WHERE od.order_id = ?
");
$stmt->execute([$orderId]);
$orderDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tính tổng số lượng sản phẩm
$totalItems = 0;
foreach ($orderDetails as $item) {
    $totalItems += $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết Đơn hàng - Admin</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <header class="header">
        <!-- Thêm vào header của các trang admin -->
<button class="admin-mobile-toggle" id="adminMobileToggle">
    <i class="fas fa-bars"></i>
</button>
        <nav class="nav">
            <div class="nav-container">
                <div class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>TechStore Admin</span>
                </div>
                
                <div class="nav-actions">
                    <span style="margin-right: 1rem;">Xin chào, <?php echo $_SESSION['username']; ?></span>
                    <a href="../logout.php" class="btn btn-outline logout">
                        <i class="fas fa-sign-out-alt"></i>
                        Đăng xuất
                    </a>
                </div>
            </div>
        </nav>
    </header>

    <div class="admin-container">
        <div class="admin-sidebar">
            <div class="sidebar-menu">
                <a href="dashboard.php" class="sidebar-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="users.php" class="sidebar-item">
                    <i class="fas fa-users"></i>
                    Quản lý tài khoản
                </a>
                <a href="products.php" class="sidebar-item">
                    <i class="fas fa-box"></i>
                    Quản lý sản phẩm
                </a>
                <a href="warehouse.php" class="sidebar-item">
                    <i class="fas fa-warehouse"></i>
                    Quản lý kho
                </a>
                <a href="orders.php" class="sidebar-item active">
                    <i class="fas fa-shopping-cart"></i>
                    Quản lý đơn hàng
                </a>
                <a href="revenue.php" class="sidebar-item">
                    <i class="fas fa-chart-line"></i>
                    Doanh thu
                </a>
            </div>
        </div>

        <div class="admin-content">
            <div class="admin-header">
                <div>
                    <h1>Chi tiết Đơn hàng #<?php echo $order['id']; ?></h1>
                    <p class="order-subtitle">Ngày đặt: <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                </div>
                <div class="admin-actions">
                    <a href="orders.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i>
                        Quay lại
                    </a>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i>
                        In đơn hàng
                    </button>
                </div>
            </div>

            <div class="order-details-grid">
                <!-- Thông tin khách hàng -->
                <div class="info-card">
                    <h3>Thông tin khách hàng</h3>
                    <div class="info-content">
                        <div class="info-item">
                            <strong>Tên khách hàng:</strong>
                            <span><?php echo $order['username']; ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong>
                            <span><?php echo $order['email']; ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Số điện thoại:</strong>
                            <span><?php echo $order['phone']; ?></span>
                        </div>
                        <?php if ($order['address']): ?>
                        <div class="info-item">
                            <strong>Địa chỉ:</strong>
                            <span><?php echo $order['address']; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Thông tin đơn hàng -->
                <div class="info-card">
                    <h3>Thông tin đơn hàng</h3>
                    <div class="info-content">
                        <div class="info-item">
                            <strong>Mã đơn hàng:</strong>
                            <span>#<?php echo $order['id']; ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Ngày đặt:</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Trạng thái:</strong>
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
                        <div class="info-item">
                            <strong>Tổng tiền:</strong>
                            <span class="total-amount"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> ₫</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chi tiết sản phẩm -->
            <div class="products-card">
                <h3>Chi tiết sản phẩm (<?php echo $totalItems; ?> sản phẩm)</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Hình ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderDetails as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['image_url']): ?>
                                        <img src="../<?php echo $item['image_url']; ?>" 
                                             alt="<?php echo $item['name']; ?>" 
                                             class="product-thumbnail">
                                    <?php else: ?>
                                        <div class="no-image">No image</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="product-info">
                                        <strong><?php echo $item['brand']; ?></strong>
                                        <div><?php echo $item['name']; ?></div>
                                    </div>
                                </td>
                                <td><?php echo number_format($item['price'], 0, ',', '.'); ?> ₫</td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>
                                    <strong><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?> ₫</strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="4" style="text-align: right; font-weight: bold;">Tổng cộng:</td>
                                <td style="font-weight: bold; font-size: 1.125rem;">
                                    <?php echo number_format($order['total_amount'], 0, ',', '.'); ?> ₫
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .order-subtitle {
            color: var(--gray);
            margin-top: 0.5rem;
        }
        
        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .info-card {
            background: var(--lighter);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .info-card h3 {
            margin-bottom: 1rem;
            color: var(--dark);
            border-bottom: 1px solid var(--border);
            padding-bottom: 0.5rem;
        }
        
        .info-content {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .total-amount {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .products-card {
            background: var(--lighter);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .total-row {
            background: var(--light);
            border-top: 2px solid var(--border);
        }
        
        @media (max-width: 768px) {
            .order-details-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media print {
            .admin-sidebar,
            .admin-header .admin-actions,
            .header {
                display: none;
            }
            
            .admin-container {
                display: block;
                margin-top: 0;
            }
            
            .admin-content {
                padding: 0;
            }
        }
    </style>
    
    <script src="../script.js"></script>
</body>
</html>