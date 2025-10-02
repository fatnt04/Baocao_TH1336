<?php
require_once 'config.php';

$productId = $_GET['id'] ?? 0;

if (!$productId) {
    redirect('index.php');
    exit;
}

// Lấy thông tin sản phẩm
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    redirect('index.php');
    exit;
}

// Lấy sản phẩm liên quan
$relatedStmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE brand = ? AND id != ? AND status = 'available' 
    ORDER BY RAND() 
    LIMIT 4
");
$relatedStmt->execute([$product['brand'], $productId]);
$relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - TechStore</title>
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
                    <?php if (checkAuth()): ?>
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
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="login.php" class="btn btn-outline">Đăng nhập</a>
                            <a href="register.php" class="btn btn-primary">Đăng ký</a>
                        </div>
                    <?php endif; ?>
                    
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
        <!-- Breadcrumb -->
        <nav class="breadcrumb">
            <a href="index.php">Trang chủ</a>
            <i class="fas fa-chevron-right"></i>
            <a href="index.php#products">Sản phẩm</a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo $product['name']; ?></span>
        </nav>

        <!-- Product Detail -->
        <div class="product-detail">
            <div class="product-gallery">
                <div class="main-image">
                    <img src="<?php echo $product['image_url'] ?: 'images/placeholder.jpg'; ?>" 
                         alt="<?php echo $product['name']; ?>"
                         id="mainProductImage"
                         onerror="this.src='images/placeholder.jpg'">
                </div>
            </div>
            
            <div class="product-info">
                <div class="product-header">
                    <span class="product-brand"><?php echo $product['brand']; ?></span>
                    <h1><?php echo $product['name']; ?></h1>
                    <div class="product-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> ₫</div>
                    
                    <div class="product-status">
                        <?php if ($product['quantity'] > 0): ?>
                            <span class="status-available">
                                <i class="fas fa-check-circle"></i>
                                Còn hàng
                            </span>
                        <?php else: ?>
                            <span class="status-out">
                                <i class="fas fa-times-circle"></i>
                                Hết hàng
                            </span>
                        <?php endif; ?>
                        <span class="stock-info">(<?php echo $product['quantity']; ?> sản phẩm)</span>
                    </div>
                </div>

                <div class="product-actions">
                    <div class="quantity-selector">
                        <label for="quantity">Số lượng:</label>
                        <div class="quantity-controls">
                            <button type="button" class="quantity-btn" onclick="decreaseQuantity()">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                            <button type="button" class="quantity-btn" onclick="increaseQuantity()">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button class="btn btn-primary btn-large" onclick="addToCart(<?php echo $product['id']; ?>)">
                            <i class="fas fa-cart-plus"></i>
                            Thêm vào giỏ hàng
                        </button>
                        <button class="btn btn-outline btn-large" onclick="buyNow(<?php echo $product['id']; ?>)">
                            <i class="fas fa-bolt"></i>
                            Mua ngay
                        </button>
                    </div>
                </div>

                <div class="product-features">
                    <h3>Đặc điểm nổi bật</h3>
                    <ul>
                        <li>
                            <i class="fas fa-shield-alt"></i>
                            Chính hãng, bảo hành 12 tháng
                        </li>
                        <li>
                            <i class="fas fa-shipping-fast"></i>
                            Giao hàng miễn phí toàn quốc
                        </li>
                        <li>
                            <i class="fas fa-exchange-alt"></i>
                            Đổi trả trong 7 ngày nếu có lỗi
                        </li>
                        <li>
                            <i class="fas fa-credit-card"></i>
                            Hỗ trợ trả góp 0%
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Product Specification -->
        <div class="product-specs">
            <h2>Thông số kỹ thuật</h2>
            <div class="specs-content">
                <?php echo nl2br(htmlspecialchars($product['configuration'])); ?>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (count($relatedProducts) > 0): ?>
        <section class="related-products">
            <h2>Sản phẩm liên quan</h2>
            <div class="products-grid">
                <?php foreach ($relatedProducts as $related): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo $related['image_url'] ?: 'images/placeholder.jpg'; ?>" 
                                 alt="<?php echo $related['name']; ?>"
                                 onerror="this.src='images/placeholder.jpg'">
                            <div class="product-overlay">
                                <button class="btn btn-primary quick-view" onclick="viewProductDetails(<?php echo $related['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                    Xem nhanh
                                </button>
                            </div>
                        </div>
                        <div class="product-info">
                            <span class="product-brand"><?php echo $related['brand']; ?></span>
                            <h3 class="product-name"><?php echo $related['name']; ?></h3>
                            <div class="product-price"><?php echo number_format($related['price'], 0, ',', '.'); ?> ₫</div>
                            <div class="product-actions">
                                <button class="btn btn-outline" onclick="viewProductDetails(<?php echo $related['id']; ?>)">
                                    <i class="fas fa-info-circle"></i>
                                    Chi tiết
                                </button>
                                <button class="btn btn-primary" onclick="addToCart(<?php echo $related['id']; ?>)">
                                    <i class="fas fa-cart-plus"></i>
                                    Thêm giỏ
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <!-- Footer content from index.php -->
    </footer>

    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .breadcrumb i {
            font-size: 0.75rem;
        }
        
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            margin-bottom: 4rem;
        }
        
        .product-gallery {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .main-image {
            background: var(--lighter);
            border-radius: var(--radius-lg);
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 400px;
            border: 1px solid var(--border);
        }
        
        .main-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .product-header {
            margin-bottom: 2rem;
        }
        
        .product-info h1 {
            font-size: 2rem;
            margin: 0.5rem 0 1rem 0;
            color: var(--dark);
            line-height: 1.2;
        }
        
        .product-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin: 1rem 0;
        }
        
        .product-status {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1rem 0;
        }
        
        .status-available {
            background: #f0fdf4;
            color: #166534;
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-out {
            background: #fef2f2;
            color: #dc2626;
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .stock-info {
            color: var(--text-light);
            font-size: 0.875rem;
        }
        
        .product-actions {
            margin: 2rem 0;
            padding: 1.5rem;
            background: var(--light);
            border-radius: var(--radius-lg);
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-controls input {
            width: 80px;
            text-align: center;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .action-buttons .btn {
            flex: 1;
        }
        
        .product-features {
            margin: 2rem 0;
        }
        
        .product-features h3 {
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .product-features ul {
            list-style: none;
            padding: 0;
        }
        
        .product-features li {
            padding: 0.75rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 1px solid var(--border-light);
        }
        
        .product-features li:last-child {
            border-bottom: none;
        }
        
        .product-features i {
            color: var(--primary);
            width: 20px;
        }
        
        .product-specs {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 4rem;
        }
        
        .product-specs h2 {
            margin-bottom: 1.5rem;
            color: var(--dark);
            border-bottom: 1px solid var(--border);
            padding-bottom: 0.5rem;
        }
        
        .specs-content {
            line-height: 1.8;
            color: var(--text-dark);
            white-space: pre-line;
        }
        
        .related-products {
            margin-top: 4rem;
        }
        
        .related-products h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--dark);
            font-size: 2rem;
        }
        
        @media (max-width: 768px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .main-image {
                height: 300px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .product-info h1 {
                font-size: 1.5rem;
            }
            
            .product-price {
                font-size: 2rem;
            }
        }
    </style>
    
    <script>
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            if (input.value < max) {
                input.value = parseInt(input.value) + 1;
            }
        }

        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            if (input.value > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }

        function addToCart(productId) {
            const quantity = document.getElementById('quantity').value;
            window.addToCart(productId, quantity);
        }

        function buyNow(productId) {
            const quantity = document.getElementById('quantity').value;
            window.buyNow(productId, quantity);
        }
        
        function viewProductDetails(productId) {
            window.location.href = `product_detail.php?id=${productId}`;
        }
    </script>
    
    <script src="script.js"></script>
</body>
</html>