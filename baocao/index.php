<?php
require_once 'config.php';

// Lấy sản phẩm nổi bật
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'available' ORDER BY id DESC LIMIT 8");
$featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy sản phẩm theo brand
$brands = ['Apple', 'Samsung', 'Xiaomi', 'OPPO'];
$products_by_brand = [];
foreach ($brands as $brand) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE brand = ? AND status = 'available' LIMIT 4");
    $stmt->execute([$brand]);
    $products_by_brand[$brand] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Điện thoại chính hãng</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="nav">
            <div class="nav-container">
                <div class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>TechStore</span>
                </div>
                
                <div class="nav-menu" id="navMenu">
                    <a href="index.php" class="nav-link active">Trang chủ</a>
                    <a href="#products" class="nav-link">Sản phẩm</a>
                    <a href="#brands" class="nav-link">Thương hiệu</a>
                    <a href="about.php" class="nav-link">Giới thiệu</a>
                    <a href="contact.php" class="nav-link">Liên hệ</a>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">
                    Điện thoại thông minh
                    <span class="gradient-text">Mới nhất 2024</span>
                </h1>
                <p class="hero-description">
                    Khám phá bộ sưu tập điện thoại với công nghệ tiên tiến, 
                    thiết kế đột phá và giá cả hợp lý
                </p>
                <div class="hero-actions">
                    <a href="#products" class="btn btn-primary btn-large">
                        <i class="fas fa-shopping-bag"></i>
                        Mua ngay
                    </a>
                    <a href="#brands" class="btn btn-outline btn-large">
                        <i class="fas fa-search"></i>
                        Khám phá
                    </a>
                </div>
            </div>
            <div class="hero-visual">
                <div class="floating-phones">
                    <div class="phone phone-1">
                        <img src="images/products/iphone15pro.jpg" alt="iPhone 15 Pro">
                    </div>
                    <div class="phone phone-2">
                        <img src="images/products/s24ultra.jpg" alt="Samsung S24 Ultra">
                    </div>
                    <div class="phone phone-3">
                        <img src="images/products/redminote13pro.jpg" alt="Xiaomi Redmi Note 13">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="section featured-products" id="products">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Sản phẩm nổi bật</h2>
                <p class="section-subtitle">Những điện thoại được yêu thích nhất</p>
            </div>
            
            <div class="products-grid">
                <?php foreach ($featured_products as $product): ?>
                <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                    <div class="product-badge">
                        <?php if ($product['quantity'] < 10): ?>
                            <span class="badge badge-warning">Sắp hết hàng</span>
                        <?php endif; ?>
                        <?php if ($product['status'] == 'coming_soon'): ?>
                            <span class="badge badge-info">Sắp về</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-image">
                        <img src="<?php echo $product['image_url'] ?: 'images/placeholder.jpg'; ?>" 
                             alt="<?php echo $product['name']; ?>"
                             onerror="this.src='images/placeholder.jpg'">
                        <div class="product-overlay">
                            <button class="btn btn-primary quick-view" onclick="viewProductDetails(<?php echo $product['id']; ?>)">
                                <i class="fas fa-eye"></i>
                                Xem nhanh
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <span class="product-brand"><?php echo $product['brand']; ?></span>
                        <h3 class="product-name"><?php echo $product['name']; ?></h3>
                        <p class="product-spec"><?php echo substr($product['configuration'], 0, 80) . '...'; ?></p>
                        <div class="product-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> ₫</div>
                        <div class="product-actions">
                            <button class="btn btn-outline" onclick="viewProductDetails(<?php echo $product['id']; ?>)">
                                <i class="fas fa-info-circle"></i>
                                Chi tiết
                            </button>
                            <button class="btn btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)">
                                <i class="fas fa-cart-plus"></i>
                                Thêm giỏ
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Brands Section -->
    <section class="section brands-section" id="brands">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Thương hiệu nổi bật</h2>
                <p class="section-subtitle">Các hãng điện thoại uy tín</p>
            </div>
            
            <div class="brands-grid">
                <?php foreach ($brands as $brand): ?>
                <div class="brand-card">
                    <div class="brand-logo">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3><?php echo $brand; ?></h3>
                    <p><?php echo count($products_by_brand[$brand]); ?> sản phẩm</p>
                    <a href="#brand-<?php echo strtolower($brand); ?>" class="btn btn-outline">Xem tất cả</a>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php foreach ($brands as $brand): ?>
            <div class="brand-products" id="brand-<?php echo strtolower($brand); ?>">
                <h3 class="brand-title"><?php echo $brand; ?></h3>
                <div class="products-grid">
                    <?php foreach ($products_by_brand[$brand] as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo $product['image_url'] ?: 'images/placeholder.jpg'; ?>" 
                                 alt="<?php echo $product['name']; ?>">
                        </div>
                        <div class="product-info">
                            <span class="product-brand"><?php echo $product['brand']; ?></span>
                            <h4 class="product-name"><?php echo $product['name']; ?></h4>
                            <div class="product-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> ₫</div>
                            <div class="product-actions">
                                <button class="btn btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-cart-plus"></i>
                                </button>
                                <button class="btn btn-outline" onclick="viewProductDetails(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="logo">
                        <i class="fas fa-mobile-alt"></i>
                        <span>TechStore</span>
                    </div>
                    <p>Cung cấp các sản phẩm điện thoại chính hãng với giá tốt nhất thị trường.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Liên kết nhanh</h4>
                    <ul>
                        <li><a href="index.php">Trang chủ</a></li>
                        <li><a href="#products">Sản phẩm</a></li>
                        <li><a href="#brands">Thương hiệu</a></li>
                        <li><a href="about.php">Giới thiệu</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Hỗ trợ khách hàng</h4>
                    <ul>
                        <li><a href="#">Hướng dẫn mua hàng</a></li>
                        <li><a href="#">Chính sách bảo hành</a></li>
                        <li><a href="#">Câu hỏi thường gặp</a></li>
                        <li><a href="#">Chính sách đổi trả</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Liên hệ</h4>
                    <div class="contact-info">
                        <p><i class="fas fa-phone"></i> 0824 453 339</p>
                        <p><i class="fas fa-envelope"></i> support@techstore.com</p>
                        <p><i class="fas fa-map-marker-alt"></i> 123 Nguyễn Văn Linh, Q.7, TP.HCM</p>
                        <a href="https://zalo.me/0824453339" class="zalo-link" target="_blank">
                            <i class="fab fa-zalo"></i> Chat Zalo với nhân viên
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 TechStore. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>