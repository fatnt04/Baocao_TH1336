<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

// Xử lý thêm sản phẩm với upload ảnh
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $brand = $_POST['brand'];
    $name = $_POST['name'];
    $configuration = $_POST['configuration'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $status = $_POST['status'];
    
    $image_url = '';
    
    // Xử lý upload ảnh
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $uploadDir = '../images/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $uploadFile = $uploadDir . $fileName;
        
        // Kiểm tra loại file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($_FILES['image']['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                $image_url = 'images/products/' . $fileName;
            }
        }
    }

    $stmt = $pdo->prepare("INSERT INTO products (brand, name, configuration, price, quantity, status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$brand, $name, $configuration, $price, $quantity, $status, $image_url]);

    // Cập nhật kho
    $productId = $pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO inventory (product_id, product_name, quantity) VALUES (?, ?, ?)");
    $stmt->execute([$productId, $name, $quantity]);

    redirect('products.php');
    exit;
}

// Xử lý cập nhật sản phẩm
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $brand = $_POST['brand'];
    $name = $_POST['name'];
    $configuration = $_POST['configuration'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $status = $_POST['status'];
    
    // Lấy thông tin sản phẩm hiện tại
    $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $currentProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $image_url = $currentProduct['image_url'];
    
    // Xử lý upload ảnh mới nếu có
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $uploadDir = '../images/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $uploadFile = $uploadDir . $fileName;
        
        // Kiểm tra loại file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($_FILES['image']['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                // Xóa ảnh cũ nếu tồn tại
                if ($image_url && file_exists('../' . $image_url)) {
                    unlink('../' . $image_url);
                }
                $image_url = 'images/products/' . $fileName;
            }
        }
    }

    $stmt = $pdo->prepare("UPDATE products SET brand = ?, name = ?, configuration = ?, price = ?, quantity = ?, status = ?, image_url = ? WHERE id = ?");
    $stmt->execute([$brand, $name, $configuration, $price, $quantity, $status, $image_url, $id]);

    // Cập nhật kho
    $stmt = $pdo->prepare("UPDATE inventory SET product_name = ?, quantity = ? WHERE product_id = ?");
    $stmt->execute([$name, $quantity, $id]);

    redirect('products.php');
    exit;
}

// Xử lý xóa sản phẩm
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Lấy thông tin ảnh để xóa
    $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product && $product['image_url'] && file_exists('../' . $product['image_url'])) {
        unlink('../' . $product['image_url']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    
    // Xóa khỏi kho
    $stmt = $pdo->prepare("DELETE FROM inventory WHERE product_id = ?");
    $stmt->execute([$id]);

    redirect('products.php');
    exit;
}

// Lấy danh sách sản phẩm
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Sản phẩm - Admin</title>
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
                <a href="products.php" class="sidebar-item active">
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
                <a href="revenue.php" class="sidebar-item">
                    <i class="fas fa-chart-line"></i>
                    Doanh thu
                </a>
            </div>
        </div>

        <div class="admin-content">
            <div class="admin-header">
                <h1>Quản lý Sản phẩm</h1>
            </div>

            <!-- Form thêm sản phẩm -->
            <div class="form-card">
                <h3>Thêm sản phẩm mới</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="brand">Nhãn hiệu</label>
                            <input type="text" id="brand" name="brand" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Tên sản phẩm</label>
                            <input type="text" id="name" name="name" class="form-input" required>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="configuration">Cấu hình chi tiết</label>
                            <textarea id="configuration" name="configuration" class="form-input" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="price">Giá bán</label>
                            <input type="number" id="price" name="price" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="quantity">Số lượng</label>
                            <input type="number" id="quantity" name="quantity" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status">Trạng thái</label>
                            <select id="status" name="status" class="form-input" required>
                                <option value="available">Có sẵn</option>
                                <option value="sold_out">Hết hàng</option>
                                <option value="coming_soon">Sắp về</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="image">Hình ảnh sản phẩm</label>
                            <input type="file" id="image" name="image" accept="image/*" class="form-input">
                            <small class="form-help">Chấp nhận: JPG, PNG, GIF, WEBP (Tối đa 5MB)</small>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="add_product" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Thêm sản phẩm
                        </button>
                    </div>
                </form>
            </div>

            <!-- Danh sách sản phẩm -->
            <div class="table-section">
                <h3>Danh sách sản phẩm</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hình ảnh</th>
                                <th>Nhãn hiệu</th>
                                <th>Tên sản phẩm</th>
                                <th>Giá</th>
                                <th>Số lượng</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td>
                                    <?php if ($product['image_url']): ?>
                                        <img src="../<?php echo $product['image_url']; ?>" 
                                             alt="<?php echo $product['name']; ?>" 
                                             class="product-thumbnail">
                                    <?php else: ?>
                                        <div class="no-image">No image</div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $product['brand']; ?></td>
                                <td>
                                    <strong><?php echo $product['name']; ?></strong>
                                    <div class="product-config-preview">
                                        <?php echo substr($product['configuration'], 0, 50) . '...'; ?>
                                    </div>
                                </td>
                                <td><?php echo number_format($product['price'], 0, ',', '.'); ?> ₫</td>
                                <td>
                                    <span class="quantity-indicator <?php echo $product['quantity'] == 0 ? 'out-of-stock' : ($product['quantity'] < 10 ? 'low-stock' : 'in-stock'); ?>">
                                        <?php echo $product['quantity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php 
                                        switch($product['status']) {
                                            case 'available': echo 'Có sẵn'; break;
                                            case 'sold_out': echo 'Hết hàng'; break;
                                            case 'coming_soon': echo 'Sắp về'; break;
                                            default: echo $product['status'];
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-outline btn-sm" onclick="editProduct(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="products.php?delete=<?php echo $product['id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal chỉnh sửa sản phẩm -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Chỉnh sửa sản phẩm</h3>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form id="editForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="update_product" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="edit_brand">Nhãn hiệu</label>
                        <input type="text" id="edit_brand" name="brand" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_name">Tên sản phẩm</label>
                        <input type="text" id="edit_name" name="name" class="form-input" required>
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label" for="edit_configuration">Cấu hình chi tiết</label>
                        <textarea id="edit_configuration" name="configuration" class="form-input" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_price">Giá bán</label>
                        <input type="number" id="edit_price" name="price" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_quantity">Số lượng</label>
                        <input type="number" id="edit_quantity" name="quantity" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_status">Trạng thái</label>
                        <select id="edit_status" name="status" class="form-input" required>
                            <option value="available">Có sẵn</option>
                            <option value="sold_out">Hết hàng</option>
                            <option value="coming_soon">Sắp về</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label" for="edit_image">Hình ảnh sản phẩm</label>
                        <input type="file" id="edit_image" name="image" accept="image/*" class="form-input">
                        <small class="form-help">Để trống nếu không thay đổi ảnh</small>
                        <div id="currentImage" class="current-image"></div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeEditModal()">Hủy</button>
                    <button type="submit" class="btn btn-primary">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .form-card {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .full-width {
            grid-column: 1 / 3;
        }
        
        .form-help {
            color: var(--gray);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .table-section {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .product-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid var(--border);
        }
        
        .no-image {
            width: 50px;
            height: 50px;
            background: var(--light);
            border: 1px dashed var(--border);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-size: 0.75rem;
        }
        
        .product-config-preview {
            color: var(--gray);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .quantity-indicator {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .in-stock {
            background: #f0fdf4;
            color: #166534;
        }
        
        .low-stock {
            background: #fef3c7;
            color: #92400e;
        }
        
        .out-of-stock {
            background: #fef2f2;
            color: #dc2626;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
        }
        
        .modal-content {
            background: var(--lighter);
            margin: 2rem auto;
            padding: 0;
            border-radius: var(--radius-lg);
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
        }
        
        .modal-header h3 {
            margin: 0;
        }
        
        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }
        
        .current-image {
            margin-top: 0.5rem;
        }
        
        .current-image img {
            max-width: 100px;
            max-height: 100px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid var(--border);
        }
    </style>
    
    <script>
        function editProduct(id) {
            fetch(`../get_product.php?id=${id}`)
                .then(response => response.json())
                .then(product => {
                    document.getElementById('edit_id').value = product.id;
                    document.getElementById('edit_brand').value = product.brand;
                    document.getElementById('edit_name').value = product.name;
                    document.getElementById('edit_configuration').value = product.configuration;
                    document.getElementById('edit_price').value = product.price;
                    document.getElementById('edit_quantity').value = product.quantity;
                    document.getElementById('edit_status').value = product.status;
                    
                    // Hiển thị ảnh hiện tại
                    const currentImageDiv = document.getElementById('currentImage');
                    if (product.image_url) {
                        currentImageDiv.innerHTML = `
                            <strong>Ảnh hiện tại:</strong><br>
                            <img src="../${product.image_url}" alt="${product.name}">
                        `;
                    } else {
                        currentImageDiv.innerHTML = '<em>Không có ảnh</em>';
                    }
                    
                    document.getElementById('editModal').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Có lỗi xảy ra khi tải thông tin sản phẩm');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Đóng modal khi click bên ngoài
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
    
    <script src="../script.js"></script>
</body>
</html>