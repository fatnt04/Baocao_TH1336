<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $orderId = $_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $orderId]);
    
    redirect('orders.php');
    exit;
}

// Xử lý tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$whereConditions = [];
$params = [];

if ($search) {
    $whereConditions[] = "(u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($status_filter) {
    $whereConditions[] = "o.status = ?";
    $params[] = $status_filter;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Lấy danh sách đơn hàng
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.phone, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    $whereClause
    ORDER BY o.order_date DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê đơn hàng
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$deliveredOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Đơn hàng - Admin</title>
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
                <h1>Quản lý Đơn hàng</h1>
            </div>

            <!-- Thống kê đơn hàng -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $totalOrders; ?></div>
                        <div class="stat-label">Tổng đơn hàng</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $pendingOrders; ?></div>
                        <div class="stat-label">Chờ xác nhận</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $deliveredOrders; ?></div>
                        <div class="stat-label">Đã giao</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($totalRevenue, 0, ',', '.'); ?> ₫</div>
                        <div class="stat-label">Doanh thu</div>
                    </div>
                </div>
            </div>

            <!-- Bộ lọc và tìm kiếm -->
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label class="form-label" for="search">Tìm kiếm</label>
                            <input type="text" id="search" name="search" class="form-input" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Tên, email, số điện thoại...">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status">Trạng thái</label>
                            <select id="status" name="status" class="form-input">
                                <option value="">Tất cả trạng thái</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                <option value="shipped" <?php echo $status_filter == 'shipped' ? 'selected' : ''; ?>>Đang giao</option>
                                <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                            </select>
                        </div>
                        <div class="form-group" style="align-self: end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                Tìm kiếm
                            </button>
                            <a href="orders.php" class="btn btn-outline">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Danh sách đơn hàng -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Liên hệ</th>
                            <th>Tổng tiền</th>
                            <th>Ngày đặt</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <strong>#<?php echo $order['id']; ?></strong>
                            </td>
                            <td>
                                <div class="customer-info">
                                    <strong><?php echo $order['username']; ?></strong>
                                </div>
                            </td>
                            <td>
                                <div class="contact-info">
                                    <div><?php echo $order['email']; ?></div>
                                    <div style="font-size: 0.875rem; color: var(--gray);"><?php echo $order['phone']; ?></div>
                                </div>
                            </td>
                            <td>
                                <strong><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> ₫</strong>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                            <td>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="status-select">
                                        <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                        <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                        <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Đang giao</option>
                                        <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                                        <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline btn-sm">
                                        <i class="fas fa-eye"></i>
                                        Chi tiết
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($orders)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--gray);">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <p>Không có đơn hàng nào</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        .filter-card {
            background: var(--lighter);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .filter-form {
            width: 100%;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
        }
        
        .contact-info {
            font-size: 0.875rem;
        }
        
        .status-form {
            display: flex;
        }
        
        .status-select {
            padding: 0.25rem 0.5rem;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: var(--lighter);
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script src="../script.js"></script>
</body>
</html>