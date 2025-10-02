<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

// Xử lý lọc
$filter = $_GET['filter'] ?? 'month';
$date = $_GET['date'] ?? date('Y-m');

// Tính doanh thu theo bộ lọc
$query = "SELECT SUM(total_amount) as revenue, COUNT(*) as orders_count FROM orders WHERE status = 'delivered'";
$params = [];

switch ($filter) {
    case 'year':
        $query .= " AND YEAR(order_date) = YEAR(?)";
        $params[] = $date;
        break;
    case 'month':
        $query .= " AND DATE_FORMAT(order_date, '%Y-%m') = ?";
        $params[] = $date;
        break;
    case 'week':
        $query .= " AND YEARWEEK(order_date) = YEARWEEK(?)";
        $params[] = $date;
        break;
    case 'day':
        $query .= " AND DATE(order_date) = ?";
        $params[] = $date;
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$revenueData = $stmt->fetch(PDO::FETCH_ASSOC);

$revenue = $revenueData['revenue'] ?? 0;
$ordersCount = $revenueData['orders_count'] ?? 0;

// Lấy doanh thu theo tháng cho biểu đồ
$monthlyStmt = $pdo->query("
    SELECT DATE_FORMAT(order_date, '%Y-%m') as month, 
           SUM(total_amount) as revenue 
    FROM orders 
    WHERE status = 'delivered' 
    GROUP BY DATE_FORMAT(order_date, '%Y-%m') 
    ORDER BY month DESC 
    LIMIT 12
");
$monthlyRevenue = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy top sản phẩm bán chạy
$topProductsStmt = $pdo->query("
    SELECT p.brand, p.name, SUM(od.quantity) as total_sold, SUM(od.quantity * od.price) as total_revenue
    FROM order_details od
    JOIN products p ON od.product_id = p.id
    JOIN orders o ON od.order_id = o.id
    WHERE o.status = 'delivered'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 10
");
$topProducts = $topProductsStmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy thống kê trạng thái đơn hàng
$orderStatusStats = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM orders 
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

// Thống kê doanh thu theo thương hiệu
$brandRevenue = $pdo->query("
    SELECT p.brand, SUM(od.quantity * od.price) as revenue, SUM(od.quantity) as total_sold
    FROM order_details od
    JOIN products p ON od.product_id = p.id
    JOIN orders o ON od.order_id = o.id
    WHERE o.status = 'delivered'
    GROUP BY p.brand
    ORDER BY revenue DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doanh thu - Admin</title>
    <link rel="stylesheet" href="../styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="orders.php" class="sidebar-item">
                    <i class="fas fa-shopping-cart"></i>
                    Quản lý đơn hàng
                </a>
                <a href="revenue.php" class="sidebar-item active">
                    <i class="fas fa-chart-line"></i>
                    Doanh thu
                </a>
            </div>
        </div>

        <div class="admin-content">
            <div class="admin-header">
                <h1>Báo cáo Doanh thu</h1>
            </div>

            <!-- Bộ lọc -->
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label class="form-label" for="filter">Xem theo</label>
                            <select id="filter" name="filter" class="form-input" onchange="updateDateInput()">
                                <option value="day" <?php echo $filter == 'day' ? 'selected' : ''; ?>>Ngày</option>
                                <option value="week" <?php echo $filter == 'week' ? 'selected' : ''; ?>>Tuần</option>
                                <option value="month" <?php echo $filter == 'month' ? 'selected' : ''; ?>>Tháng</option>
                                <option value="year" <?php echo $filter == 'year' ? 'selected' : ''; ?>>Năm</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="date" id="dateLabel">
                                <?php
                                switch ($filter) {
                                    case 'year': echo 'Năm'; break;
                                    case 'month': echo 'Tháng'; break;
                                    case 'week': echo 'Tuần'; break;
                                    case 'day': echo 'Ngày'; break;
                                }
                                ?>
                            </label>
                            <input type="<?php echo $filter == 'year' ? 'number' : ($filter == 'month' ? 'month' : 'date'); ?>" 
                                   id="date" name="date" value="<?php echo $date; ?>" 
                                   class="form-input" 
                                   max="<?php echo date('Y-m'); ?>">
                        </div>
                        <div class="form-group" style="align-self: end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-chart-bar"></i>
                                Xem báo cáo
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Thống kê tổng quan -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($revenue, 0, ',', '.'); ?> ₫</div>
                        <div class="stat-label">Tổng doanh thu</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $ordersCount; ?></div>
                        <div class="stat-label">Số đơn hàng</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">
                            <?php echo $ordersCount > 0 ? number_format($revenue / $ordersCount, 0, ',', '.') : 0; ?> ₫
                        </div>
                        <div class="stat-label">Đơn hàng trung bình</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">
                            <?php
                            $totalProductsSold = $pdo->query("
                                SELECT SUM(od.quantity) 
                                FROM order_details od 
                                JOIN orders o ON od.order_id = o.id 
                                WHERE o.status = 'delivered'
                            ")->fetchColumn();
                            echo $totalProductsSold ?: 0;
                            ?>
                        </div>
                        <div class="stat-label">Sản phẩm đã bán</div>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Biểu đồ doanh thu -->
                <div class="dashboard-card">
                    <h3>Doanh thu 12 tháng gần nhất</h3>
                    <canvas id="revenueChart" height="250"></canvas>
                </div>

                <!-- Top sản phẩm bán chạy -->
                <div class="dashboard-card">
                    <h3>Top sản phẩm bán chạy</h3>
                    <div class="top-products-list">
                        <?php foreach ($topProducts as $index => $product): ?>
                        <div class="top-product-item">
                            <div class="product-rank">#<?php echo $index + 1; ?></div>
                            <div class="product-info">
                                <div class="product-name"><?php echo $product['brand'] . ' ' . $product['name']; ?></div>
                                <div class="product-stats">
                                    <span class="sold-count"><?php echo $product['total_sold']; ?> sản phẩm</span>
                                    <span class="revenue"><?php echo number_format($product['total_revenue'], 0, ',', '.'); ?> ₫</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Doanh thu theo thương hiệu -->
            <div class="dashboard-card">
                <h3>Doanh thu theo thương hiệu</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Thương hiệu</th>
                                <th>Doanh thu</th>
                                <th>Số lượng bán</th>
                                <th>Tỷ lệ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalBrandRevenue = array_sum(array_column($brandRevenue, 'revenue'));
                            foreach ($brandRevenue as $brand): 
                                $percentage = $totalBrandRevenue > 0 ? ($brand['revenue'] / $totalBrandRevenue) * 100 : 0;
                            ?>
                            <tr>
                                <td><strong><?php echo $brand['brand']; ?></strong></td>
                                <td><?php echo number_format($brand['revenue'], 0, ',', '.'); ?> ₫</td>
                                <td><?php echo $brand['total_sold']; ?></td>
                                <td>
                                    <div class="percentage-bar">
                                        <div class="percentage-fill" style="width: <?php echo $percentage; ?>%"></div>
                                        <span class="percentage-text"><?php echo number_format($percentage, 1); ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Thống kê trạng thái đơn hàng -->
            <div class="dashboard-card">
                <h3>Thống kê trạng thái đơn hàng</h3>
                <div class="status-stats">
                    <?php foreach ($orderStatusStats as $stat): ?>
                    <div class="status-stat-item">
                        <div class="status-info">
                            <span class="status-badge status-<?php echo $stat['status']; ?>">
                                <?php 
                                switch($stat['status']) {
                                    case 'pending': echo 'Chờ xác nhận'; break;
                                    case 'confirmed': echo 'Đã xác nhận'; break;
                                    case 'shipped': echo 'Đang giao'; break;
                                    case 'delivered': echo 'Đã giao'; break;
                                    case 'cancelled': echo 'Đã hủy'; break;
                                    default: echo $stat['status'];
                                }
                                ?>
                            </span>
                            <span class="status-count"><?php echo $stat['count']; ?> đơn</span>
                        </div>
                        <div class="status-bar">
                            <div class="status-progress" 
                                 style="width: <?php echo $stat['count'] / array_sum(array_column($orderStatusStats, 'count')) * 100; ?>%">
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Biểu đồ doanh thu
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(', ', array_map(function($item) { 
                    return "'" . date('m/Y', strtotime($item['month'] . '-01')) . "'"; 
                }, array_reverse($monthlyRevenue))); ?>],
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: [<?php echo implode(', ', array_map(function($item) { 
                        return $item['revenue']; 
                    }, array_reverse($monthlyRevenue))); ?>],
                    backgroundColor: '#6366f1',
                    borderColor: '#4f46e5',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString('vi-VN') + ' ₫';
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Doanh thu: ' + context.parsed.y.toLocaleString('vi-VN') + ' ₫';
                            }
                        }
                    }
                }
            }
        });

        // Cập nhật kiểu input date dựa trên bộ lọc
        function updateDateInput() {
            const filter = document.getElementById('filter').value;
            const dateInput = document.getElementById('date');
            const dateLabel = document.getElementById('dateLabel');
            
            switch (filter) {
                case 'year':
                    dateInput.type = 'number';
                    dateInput.value = '<?php echo date('Y'); ?>';
                    dateLabel.textContent = 'Năm';
                    break;
                case 'month':
                    dateInput.type = 'month';
                    dateInput.value = '<?php echo date('Y-m'); ?>';
                    dateLabel.textContent = 'Tháng';
                    break;
                case 'week':
                    dateInput.type = 'week';
                    dateInput.value = '<?php echo date('Y-\WW'); ?>';
                    dateLabel.textContent = 'Tuần';
                    break;
                case 'day':
                    dateInput.type = 'date';
                    dateInput.value = '<?php echo date('Y-m-d'); ?>';
                    dateLabel.textContent = 'Ngày';
                    break;
            }
        }

        // Khởi tạo khi trang được tải
        document.addEventListener('DOMContentLoaded', function() {
            updateDateInput();
        });
    </script>

    <style>
        .top-products-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .top-product-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: var(--radius);
            transition: var(--transition);
        }
        
        .top-product-item:hover {
            background: var(--border);
        }
        
        .product-rank {
            width: 30px;
            height: 30px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .product-info {
            flex: 1;
        }
        
        .product-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .product-stats {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .revenue {
            color: var(--primary);
            font-weight: 600;
        }
        
        .percentage-bar {
            position: relative;
            height: 24px;
            background: var(--light);
            border-radius: 12px;
            overflow: hidden;
        }
        
        .percentage-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 12px;
            transition: width 0.3s ease;
        }
        
        .percentage-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .status-stats {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .status-stat-item {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .status-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            width: 200px;
        }
        
        .status-count {
            font-weight: 600;
            color: var(--dark);
        }
        
        .status-bar {
            flex: 1;
            height: 8px;
            background: var(--border);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .status-progress {
            height: 100%;
            background: var(--primary);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
    </style>
    
    <script src="../script.js"></script>
</body>
</html>