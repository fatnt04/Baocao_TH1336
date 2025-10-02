<?php
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giới thiệu - TechStore</title>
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
                    <a href="about.php" class="nav-link active">Giới thiệu</a>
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

    <main>
        <!-- Hero Section -->
        <section class="hero" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); margin-top: 80px;">
            <div class="container">
                <div class="hero-content" style="text-align: center;">
                    <h1 class="hero-title">Về TechStore</h1>
                    <p class="hero-description">
                        Đồng hành cùng bạn trong kỷ nguyên số
                    </p>
                </div>
            </div>
        </section>

        <!-- About Content -->
        <section class="section">
            <div class="container">
                <div class="about-grid">
                    <div class="about-content">
                        <h2>Câu chuyện của chúng tôi</h2>
                        <p>
                            TechStore được thành lập với sứ mệnh mang đến cho người dùng Việt Nam những sản phẩm 
                            công nghệ chính hãng, chất lượng cao với giá cả hợp lý nhất. Với hơn 5 năm kinh nghiệm 
                            trong lĩnh vực phân phối thiết bị di động, chúng tôi tự hào là đối tác tin cậy của 
                            hàng nghìn khách hàng trên toàn quốc.
                        </p>
                        
                        <h3>Tầm nhìn</h3>
                        <p>
                            Trở thành hệ thống bán lẻ thiết bị công nghệ hàng đầu Việt Nam, luôn tiên phong 
                            trong việc mang đến trải nghiệm mua sắm tốt nhất cho khách hàng.
                        </p>
                        
                        <h3>Sứ mệnh</h3>
                        <p>
                            Cung cấp các sản phẩm công nghệ chính hãng với dịch vụ hoàn hảo, góp phần nâng cao 
                            chất lượng cuộc sống số của người Việt.
                        </p>
                    </div>
                    
                    <div class="about-image">
                        <img src="images/about-store.jpg" alt="TechStore" style="width: 100%; border-radius: var(--radius-lg);">
                    </div>
                </div>

                <!-- Values -->
                <div class="values-section">
                    <h2 style="text-align: center; margin-bottom: 3rem;">Giá trị cốt lõi</h2>
                    <div class="values-grid">
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h3>Chính hãng</h3>
                            <p>100% sản phẩm chính hãng, bảo hành toàn diện từ nhà sản xuất</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-tags"></i>
                            </div>
                            <h3>Giá tốt nhất</h3>
                            <p>Cam kết giá cạnh tranh nhất thị trường với nhiều ưu đãi hấp dẫn</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <h3>Giao hàng nhanh</h3>
                            <p>Miễn phí giao hàng toàn quốc, nhận hàng trong 2-4 giờ tại Hà Nội & TP.HCM</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-headset"></i>
                            </div>
                            <h3>Hỗ trợ 24/7</h3>
                            <p>Đội ngũ tư vấn chuyên nghiệp, hỗ trợ kỹ thuật nhiệt tình</p>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats-section">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number">5+</div>
                            <div class="stat-label">Năm kinh nghiệm</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">10,000+</div>
                            <div class="stat-label">Khách hàng hài lòng</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">50+</div>
                            <div class="stat-label">Thương hiệu đối tác</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">63</div>
                            <div class="stat-label">Tỉnh thành phục vụ</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <!-- Footer content from index.php -->
    </footer>

    <style>
        .about-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 4rem;
            align-items: start;
            margin-bottom: 4rem;
        }

        .about-content h2 {
            color: var(--darker);
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .about-content h3 {
            color: var(--primary);
            font-size: 1.5rem;
            font-weight: 600;
            margin: 2rem 0 1rem 0;
        }

        .about-content p {
            color: var(--dark);
            line-height: 1.8;
            font-size: 1.125rem;
            margin-bottom: 1.5rem;
        }

        .values-section {
            margin: 4rem 0;
            padding: 4rem 0;
            background: var(--light);
            border-radius: var(--radius-lg);
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .value-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .value-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
        }

        .value-card h3 {
            color: var(--darker);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .value-card p {
            color: var(--gray);
            line-height: 1.6;
        }

        .stats-section {
            margin: 4rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .stat-item {
            text-align: center;
            padding: 2rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--darker);
            font-size: 1.125rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .about-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .about-content h2 {
                font-size: 2rem;
            }
        }
    </style>

    <script src="script.js"></script>
</body>
</html>