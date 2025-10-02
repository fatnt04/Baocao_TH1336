<?php
require_once '../config.php';

if (!checkAuth() || !checkAdmin()) {
    redirect('../login.php');
}

// Xử lý cập nhật quyền
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    $userId = $_POST['user_id'];
    $role = $_POST['role'];
    $adminLevel = $_POST['admin_level'];
    
    // Chỉ admin level 1 mới có thể thay đổi quyền
    if ($_SESSION['admin_level'] == 1) {
        $stmt = $pdo->prepare("UPDATE users SET role = ?, admin_level = ? WHERE id = ?");
        $stmt->execute([$role, $adminLevel, $userId]);
    }
    redirect('users.php');
    exit;
}

// Xử lý xóa tài khoản
if (isset($_GET['delete'])) {
    $userId = $_GET['delete'];
    
    // Không cho xóa chính mình
    if ($userId != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
    }
    redirect('users.php');
    exit;
}

// Lấy danh sách người dùng
$stmt = $pdo->query("SELECT * FROM users ORDER BY role, username");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tài khoản - Admin</title>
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
                    <span style="margin-right: 1rem;">Xin chào, <?php echo $_SESSION['username']; ?> (Level <?php echo $_SESSION['admin_level']; ?>)</span>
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
                <a href="users.php" class="sidebar-item active">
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
                <a href="revenue.php" class="sidebar-item">
                    <i class="fas fa-chart-line"></i>
                    Doanh thu
                </a>
            </div>
        </div>

        <div class="admin-content">
            <div class="admin-header">
                <h1>Quản lý Tài khoản</h1>
                <div class="admin-actions">
                    <a href="users.php?export=csv" class="btn btn-outline">
                        <i class="fas fa-download"></i>
                        Export CSV
                    </a>
                </div>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tên đăng nhập</th>
                            <th>Email</th>
                            <th>Số điện thoại</th>
                            <th>Vai trò</th>
                            <th>Admin Level</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td>
                                <div class="user-info">
                                    <strong><?php echo $user['username']; ?></strong>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge badge-primary">Bạn</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo $user['email'] ?: 'Chưa cập nhật'; ?></td>
                            <td><?php echo $user['phone']; ?></td>
                            <td>
                                <?php if ($_SESSION['admin_level'] == 1 && $user['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" onchange="this.form.submit()" class="form-select">
                                        <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>Khách hàng</option>
                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <input type="hidden" name="update_role" value="1">
                                </form>
                                <?php else: ?>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo $user['role'] == 'admin' ? 'Admin' : 'Khách hàng'; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($_SESSION['admin_level'] == 1 && $user['role'] == 'admin' && $user['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="role" value="admin">
                                    <select name="admin_level" onchange="this.form.submit()" class="form-select">
                                        <option value="1" <?php echo $user['admin_level'] == 1 ? 'selected' : ''; ?>>Level 1</option>
                                        <option value="2" <?php echo $user['admin_level'] == 2 ? 'selected' : ''; ?>>Level 2</option>
                                    </select>
                                    <input type="hidden" name="update_role" value="1">
                                </form>
                                <?php else: ?>
                                    <span class="level-badge">Level <?php echo $user['admin_level']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($_SESSION['admin_level'] == 1 && $user['id'] != $_SESSION['user_id']): ?>
                                    <a href="users.php?delete=<?php echo $user['id']; ?>" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa tài khoản này?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .admin-actions {
            display: flex;
            gap: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .inline-form {
            display: inline;
        }
        
        .form-select {
            padding: 0.25rem 0.5rem;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: var(--lighter);
        }
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin {
            background: var(--primary);
            color: white;
        }
        
        .role-customer {
            background: var(--success);
            color: white;
        }
        
        .level-badge {
            padding: 0.25rem 0.75rem;
            background: var(--light);
            color: var(--dark);
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .btn-danger {
            background: var(--error);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
    </style>
    
    <script src="../script.js"></script>
</body>
</html>