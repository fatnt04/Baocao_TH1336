<?php
require_once 'config.php';

if (!checkAuth()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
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
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $userId]);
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
    <title>Chi tiết đơn hàng #<?php echo $order['id']; ?> - TechStore</title>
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
                    <a href="about.php" class="nav-link">Giới thiệu</a>
                    <a href="contact.php" class="nav-link">Liên hệ</a>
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
        <div class="page-header">
            <div>
                <h1>Chi tiết đơn hàng #<?php echo $order['id']; ?></h1>
                <p class="page-subtitle">Ngày đặt: <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
            </div>
            <a href="orders.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i>
                Quay lại đơn hàng
            </a>
        </div>

        <div class="order-details-grid">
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

            <!-- Thông tin giao hàng -->
            <div class="info-card">
                <h3>Thông tin giao hàng</h3>
                <div class="info-content">
                    <div class="info-item">
                        <strong>Người nhận:</strong>
                        <span><?php echo $order['username']; ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Điện thoại:</strong>
                        <span><?php echo $order['phone']; ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Email:</strong>
                        <span><?php echo $order['email']; ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Địa chỉ:</strong>
                        <span><?php echo $order['address'] ?: 'Chưa cập nhật'; ?></span>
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
                                    <img src="<?php echo $item['image_url']; ?>" 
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

        <!-- Hướng dẫn trạng thái đơn hàng -->
        <div class="info-card">
            <h3>Hướng dẫn trạng thái đơn hàng</h3>
            <div class="status-guide">
                <div class="status-step <?php echo $order['status'] == 'pending' ? 'active' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="step-info">
                        <strong>Chờ xác nhận</strong>
                        <p>Đơn hàng đang chờ xác nhận từ cửa hàng</p>
                    </div>
                </div>
                <div class="status-step <?php echo $order['status'] == 'confirmed' ? 'active' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="step-info">
                        <strong>Đã xác nhận</strong>
                        <p>Đơn hàng đã được xác nhận và đang chuẩn bị</p>
                    </div>
                </div>
                <div class="status-step <?php echo $order['status'] == 'shipped' ? 'active' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <div class="step-info">
                        <strong>Đang giao hàng</strong>
                        <p>Đơn hàng đang được vận chuyển</p>
                    </div>
                </div>
                <div class="status-step <?php echo $order['status'] == 'delivered' ? 'active' : ''; ?>">
                    <div class="step-icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="step-info">
                        <strong>Đã giao hàng</strong>
                        <p>Đơn hàng đã được giao thành công</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <!-- Footer content -->
    </footer>

    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }

        .page-header h1 {
            color: var(--darker);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--gray);
            font-size: 1rem;
        }

        .status-guide {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .status-step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            border-radius: var(--radius);
            background: #f8fafc;
            transition: var(--transition);
        }

        .status-step.active {
            background: var(--primary);
            color: white;
        }

        .status-step.active .step-info strong {
            color: white;
        }

        .status-step.active .step-info p {
            color: rgba(255, 255, 255, 0.9);
        }

        .step-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1rem;
        }

        .status-step.active .step-icon {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .step-info {
            flex: 1;
        }

        .step-info strong {
            display: block;
            color: var(--darker);
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .step-info p {
            color: var(--gray);
            font-size: 0.875rem;
            margin: 0;
            line-height: 1.4;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 1rem;
            }

            .status-guide {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script src="script.js"></script>
</body>
</html>