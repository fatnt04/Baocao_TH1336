<?php
require_once 'config.php';

if (!checkAuth()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];

// Lấy thông tin người dùng
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $birthday = $_POST['birthday'];
    $address = $_POST['address'];
    
    // Kiểm tra số điện thoại đã tồn tại chưa (trừ chính user hiện tại)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
    $stmt->execute([$phone, $userId]);
    
    if ($stmt->fetch()) {
        $error = "Số điện thoại đã được sử dụng bởi tài khoản khác!";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, phone = ?, birthday = ?, address = ? WHERE id = ?");
        $stmt->execute([$email, $phone, $birthday, $address, $userId]);
        
        $success = "Cập nhật thông tin thành công!";
        
        // Lấy lại thông tin người dùng
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin tài khoản - TechStore</title>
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
        <h1 style="margin-bottom: 2rem;">Thông tin tài khoản</h1>
        
        <?php if (isset($success)): ?>
            <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div style="background: #fef2f2; color: #dc2626; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="profile-container">
            <div class="profile-card">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="username">Tên đăng nhập</label>
                        <input type="text" id="username" class="form-input" value="<?php echo $user['username']; ?>" disabled>
                        <small style="color: var(--gray);">Tên đăng nhập không thể thay đổi</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-input" value="<?php echo $user['email']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">Số điện thoại</label>
                        <input type="tel" id="phone" name="phone" class="form-input" value="<?php echo $user['phone']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="birthday">Ngày sinh</label>
                        <input type="date" id="birthday" name="birthday" class="form-input" value="<?php echo $user['birthday']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="address">Địa chỉ</label>
                        <textarea id="address" name="address" class="form-input" rows="3"><?php echo $user['address']; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Cập nhật thông tin
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="profile-stats">
                <h3>Thống kê tài khoản</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                            $stmt->execute([$userId]);
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stat-label">Tổng đơn hàng</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
                            $stmt->execute([$userId]);
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stat-label">Sản phẩm trong giỏ</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                        </div>
                        <div class="stat-label">Ngày tham gia</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <!-- Footer content from index.php -->
    </footer>

    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        .profile-card {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .profile-stats {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .stats-grid {
            display: grid;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--light);
            border-radius: var(--radius);
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script src="script.js"></script>
</body>
</html>