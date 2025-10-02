<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

// Xử lý nhập kho
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['import_product'])) {
    $productId = $_POST['product_id'];
    $importPrice = $_POST['import_price'];
    $importQuantity = $_POST['import_quantity'];
    
    // Lấy thông tin sản phẩm
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        // Thêm vào bảng nhập kho
        $stmt = $pdo->prepare("INSERT INTO warehouse_import (product_id, product_name, import_price, import_quantity) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $product['name'], $importPrice, $importQuantity]);
        
        // Cập nhật tồn kho
        $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?");
        if ($stmt->execute([$importQuantity, $productId])) {
            // Cập nhật số lượng sản phẩm
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
            $stmt->execute([$importQuantity, $productId]);
            
            $success = "Nhập kho thành công!";
        } else {
            $error = "Có lỗi xảy ra khi cập nhật tồn kho!";
        }
    } else {
        $error = "Sản phẩm không tồn tại!";
    }
    
    redirect('warehouse.php');
    exit;
}

// Lấy danh sách tồn kho
$inventoryStmt = $pdo->query("
    SELECT i.*, p.brand, p.price, p.image_url 
    FROM inventory i 
    JOIN products p ON i.product_id = p.id 
    ORDER BY i.quantity ASC
");
$inventory = $inventoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy lịch sử nhập kho
$importStmt = $pdo->query("
    SELECT wi.*, p.brand, p.image_url 
    FROM warehouse_import wi 
    JOIN products p ON wi.product_id = p.id 
    ORDER BY wi.import_date DESC 
    LIMIT 20
");
$importHistory = $importStmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách sản phẩm cho dropdown
$productsStmt = $pdo->query("SELECT id, brand, name FROM products ORDER BY brand, name");
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê tồn kho
$totalProducts = $pdo->query("SELECT COUNT(*) FROM inventory")->fetchColumn();
$lowStockCount = $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity < 10")->fetchColumn();
$outOfStockCount = $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity = 0")->fetchColumn();
$totalInventoryValue = $pdo->query("
    SELECT SUM(i.quantity * p.price) 
    FROM inventory i 
    JOIN products p ON i.product_id = p.id
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Kho - Admin</title>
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
                <a href="warehouse.php" class="sidebar-item active">
                    <i class="fas fa-warehouse"></i>
                    Quản lý kho
                </a>
                <a href="orders.php" class="sidebar-item">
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
                <h1>Quản lý Kho</h1>
            </div>

            <!-- Thống kê tổng quan -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $totalProducts; ?></div>
                        <div class="stat-label">Tổng sản phẩm</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $lowStockCount; ?></div>
                        <div class="stat-label">Sắp hết hàng</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $outOfStockCount; ?></div>
                        <div class="stat-label">Hết hàng</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($totalInventoryValue, 0, ',', '.'); ?> ₫</div>
                        <div class="stat-label">Tổng giá trị kho</div>
                    </div>
                </div>
            </div>

            <!-- Form nhập kho -->
            <div class="form-card">
                <h3>Nhập sản phẩm vào kho</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="product_id">Sản phẩm</label>
                            <select id="product_id" name="product_id" class="form-input" required>
                                <option value="">Chọn sản phẩm</option>
                                <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>">
                                    <?php echo $product['brand'] . ' - ' . $product['name']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="import_price">Giá nhập (₫)</label>
                            <input type="number" id="import_price" name="import_price" class="form-input" required min="0" step="1000">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="import_quantity">Số lượng nhập</label>
                            <input type="number" id="import_quantity" name="import_quantity" class="form-input" required min="1">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="import_product" class="btn btn-primary">
                            <i class="fas fa-plus-circle"></i>
                            Nhập kho
                        </button>
                    </div>
                </form>
            </div>

            <div class="dashboard-grid">
                <!-- Báo cáo tồn kho -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Báo cáo tồn kho</h3>
                        <a href="warehouse.php?export=inventory" class="btn btn-outline btn-sm">
                            <i class="fas fa-download"></i>
                            Export
                        </a>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Nhãn hiệu</th>
                                    <th>Số lượng</th>
                                    <th>Giá bán</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory as $item): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <?php if ($item['image_url']): ?>
                                                <img src="../<?php echo $item['image_url']; ?>" 
                                                     alt="<?php echo $item['product_name']; ?>" 
                                                     class="product-thumbnail">
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <strong><?php echo $item['product_name']; ?></strong>
                                                <small>ID: <?php echo $item['product_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $item['brand']; ?></td>
                                    <td>
                                        <span class="quantity-indicator <?php echo $item['quantity'] == 0 ? 'out-of-stock' : ($item['quantity'] < 10 ? 'low-stock' : 'in-stock'); ?>">
                                            <?php echo $item['quantity']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($item['price'], 0, ',', '.'); ?> ₫</td>
                                    <td>
                                        <?php if ($item['quantity'] == 0): ?>
                                            <span class="status-badge status-cancelled">Hết hàng</span>
                                        <?php elseif ($item['quantity'] < 10): ?>
                                            <span class="status-badge status-pending">Sắp hết</span>
                                        <?php else: ?>
                                            <span class="status-badge status-delivered">Còn hàng</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Lịch sử nhập kho -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Lịch sử nhập kho</h3>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Ngày nhập</th>
                                    <th>Sản phẩm</th>
                                    <th>Giá nhập</th>
                                    <th>Số lượng</th>
                                    <th>Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($importHistory as $import): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($import['import_date'])); ?></td>
                                    <td>
                                        <div class="product-info">
                                            <?php if ($import['image_url']): ?>
                                                <img src="../<?php echo $import['image_url']; ?>" 
                                                     alt="<?php echo $import['product_name']; ?>" 
                                                     class="product-thumbnail">
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <strong><?php echo $import['product_name']; ?></strong>
                                                <small><?php echo $import['brand']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($import['import_price'], 0, ',', '.'); ?> ₫</td>
                                    <td><?php echo $import['import_quantity']; ?></td>
                                    <td>
                                        <strong><?php echo number_format($import['import_price'] * $import['import_quantity'], 0, ',', '.'); ?> ₫</strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .product-details {
            display: flex;
            flex-direction: column;
        }
        
        .product-details small {
            color: var(--gray);
            font-size: 0.75rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        
        @media (min-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 2fr 1fr;
            }
        }
    </style>
    
    <script src="../script.js"></script>
</body>
</html>