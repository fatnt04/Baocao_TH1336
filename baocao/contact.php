<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    
    // Ở đây bạn có thể thêm code gửi email hoặc lưu vào database
    $success = "Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên hệ - TechStore</title>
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
                    <a href="contact.php" class="nav-link active">Liên hệ</a>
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
                    <h1 class="hero-title">Liên hệ với chúng tôi</h1>
                    <p class="hero-description">
                        Chúng tôi luôn sẵn sàng hỗ trợ bạn 24/7
                    </p>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container">
                <div class="contact-grid">
                    <!-- Contact Form -->
                    <div class="contact-form-section">
                        <h2>Gửi tin nhắn cho chúng tôi</h2>
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="contact-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="name">Họ và tên *</label>
                                    <input type="text" id="name" name="name" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="email">Email *</label>
                                    <input type="email" id="email" name="email" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="phone">Số điện thoại</label>
                                    <input type="tel" id="phone" name="phone" class="form-input">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="subject">Chủ đề *</label>
                                    <select id="subject" name="subject" class="form-input" required>
                                        <option value="">Chọn chủ đề</option>
                                        <option value="support">Hỗ trợ kỹ thuật</option>
                                        <option value="sales">Tư vấn mua hàng</option>
                                        <option value="warranty">Bảo hành, sửa chữa</option>
                                        <option value="complaint">Khiếu nại</option>
                                        <option value="other">Khác</option>
                                    </select>
                                </div>
                                <div class="form-group full-width">
                                    <label class="form-label" for="message">Nội dung tin nhắn *</label>
                                    <textarea id="message" name="message" class="form-input" rows="6" required></textarea>
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-large">
                                    <i class="fas fa-paper-plane"></i>
                                    Gửi tin nhắn
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Contact Info -->
                    <div class="contact-info-section">
                        <h2>Thông tin liên hệ</h2>
                        <div class="contact-info">
                            <div class="contact-item">
                                <div class="contact-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Địa chỉ</h3>
                                    <p>123 Nguyễn Văn Linh, Quận 7<br>TP. Hồ Chí Minh</p>
                                </div>
                            </div>
                            
                            <div class="contact-item">
                                <div class="contact-icon">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Điện thoại</h3>
                                    <p>0824 453 339</p>
                                    <p>028 1234 5678</p>
                                </div>
                            </div>
                            
                            <div class="contact-item">
                                <div class="contact-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Email</h3>
                                    <p>support@techstore.com</p>
                                    <p>sales@techstore.com</p>
                                </div>
                            </div>
                            
                            <div class="contact-item">
                                <div class="contact-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Giờ làm việc</h3>
                                    <p>Thứ 2 - Thứ 6: 8:00 - 22:00</p>
                                    <p>Thứ 7 - Chủ nhật: 8:00 - 18:00</p>
                                </div>
                            </div>
                        </div>

                        <!-- Zalo Contact -->
                        <div class="zalo-contact">
                            <h3>Chat Zalo với nhân viên</h3>
                            <a href="https://zalo.me/0824453339" class="zalo-btn" target="_blank">
                                <i class="fab fa-zalo"></i>
                                Chat ngay với tư vấn viên
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Map Section -->
                <div class="map-section">
                    <h2 style="text-align: center; margin-bottom: 2rem;">Vị trí cửa hàng</h2>
                    <div class="map-placeholder">
                        <div class="map-content">
                            <i class="fas fa-map-marked-alt" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h3>TechStore Showroom</h3>
                            <p>123 Nguyễn Văn Linh, Quận 7, TP. Hồ Chí Minh</p>
                            <p class="map-note">Bản đồ sẽ được tích hợp tại đây</p>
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
        .contact-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 4rem;
            margin-bottom: 4rem;
        }

        .contact-form-section h2,
        .contact-info-section h2 {
            color: var(--darker);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        .contact-form {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1.5rem;
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
        }

        .contact-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .contact-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .contact-details h3 {
            color: var(--darker);
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .contact-details p {
            color: var(--gray);
            margin-bottom: 0.25rem;
            line-height: 1.5;
        }

        .zalo-contact {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            margin-top: 2rem;
        }

        .zalo-contact h3 {
            color: var(--darker);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .zalo-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            background: #0068ff;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .zalo-btn:hover {
            background: #0055d4;
            transform: translateY(-2px);
        }

        .map-section {
            margin-top: 4rem;
        }

        .map-placeholder {
            background: var(--light);
            border-radius: var(--radius-lg);
            padding: 4rem 2rem;
            text-align: center;
            border: 2px dashed var(--border);
        }

        .map-content h3 {
            color: var(--darker);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .map-content p {
            color: var(--gray);
            margin-bottom: 0.5rem;
        }

        .map-note {
            font-size: 0.875rem;
            color: var(--gray-light);
            font-style: italic;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            padding: 1rem;
            border-radius: var(--radius);
            border: 1px solid #bbf7d0;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .contact-form-section h2,
            .contact-info-section h2 {
                font-size: 1.5rem;
            }
        }
    </style>

    <script src="script.js"></script>
</body>
</html>