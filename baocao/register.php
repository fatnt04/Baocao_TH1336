<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $birthday = $_POST['birthday'];
    $address = $_POST['address'];
    
    // Kiểm tra username đã tồn tại chưa
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        $error = "Tên đăng nhập đã tồn tại!";
    } else {
        // Kiểm tra số điện thoại đã tồn tại chưa
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        
        if ($stmt->fetch()) {
            $error = "Số điện thoại đã được sử dụng!";
        } else {
            // Thêm người dùng mới
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, phone, birthday, address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $email, $phone, $birthday, $address]);
            
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'customer';
            
            redirect('index.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - TechStore</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <h1 class="form-title">Đăng ký tài khoản</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="phone">Số điện thoại</label>
                <input type="tel" id="phone" name="phone" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="birthday">Ngày sinh</label>
                <input type="date" id="birthday" name="birthday" class="form-input">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="address">Địa chỉ</label>
                <textarea id="address" name="address" class="form-input" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-user-plus"></i>
                    Đăng ký
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 1.5rem;">
            <p>Đã có tài khoản? <a href="login.php" style="color: var(--primary);">Đăng nhập ngay</a></p>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>