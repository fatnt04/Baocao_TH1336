<?php
require_once 'config.php';

if (!checkAuth()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];

// Xử lý cập nhật giỏ hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $cartId => $quantity) {
            if ($quantity <= 0) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cartId, $userId]);
            } else {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cartId, $userId]);
            }
        }
        $success = "Cập nhật giỏ hàng thành công!";
    } elseif (isset($_POST['remove_item'])) {
        $cartId = $_POST['cart_id'];
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cartId, $userId]);
        $success = "Đã xóa sản phẩm khỏi giỏ hàng!";
    } elseif (isset($_POST['checkout'])) {
        // Lấy giỏ hàng
        $stmt = $pdo->prepare("
            SELECT c.*, p.price, p.name as product_name, p.quantity as stock 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($cartItems) > 0) {
            try {
                $pdo->beginTransaction();
                
                $totalAmount = 0;
                $orderItems = [];
                
                // Kiểm tra số lượng và tính tổng
                foreach ($cartItems as $item) {
                    if ($item['stock'] < $item['quantity']) {
                        throw new Exception("Sản phẩm {$item['product_name']} chỉ còn {$item['stock']} sản phẩm trong kho");
                    }
                    $totalAmount += $item['price'] * $item['quantity'];
                    $orderItems[] = $item;
                }
                
                // Tạo đơn hàng
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount) VALUES (?, ?)");
                $stmt->execute([$userId, $totalAmount]);
                $orderId = $pdo->lastInsertId();
                
                // Thêm chi tiết đơn hàng và cập nhật kho
                foreach ($orderItems as $item) {
                    $stmt = $pdo->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
                    
                    // Cập nhật số lượng sản phẩm
                    $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                    
                    // Cập nhật tồn kho
                    $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity - ? WHERE product_id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Xóa giỏ hàng
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$userId]);
                
                $pdo->commit();
                
                redirect('orders.php?success=1');
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

// Lấy giỏ hàng
$stmt = $pdo->prepare("
    SELECT c.*, p.brand, p.name, p.price, p.image_url, p.quantity as stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - TechStore</title>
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
        <h1 style="margin-bottom: 2rem;">Giỏ hàng của bạn</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (count($cartItems) > 0): ?>
        <form method="POST">
            <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                <div class="cart-item">
                    <div class="cart-item-image">
                        <img src="<?php echo $item['image_url'] ?: 'images/placeholder.jpg'; ?>" 
                             alt="<?php echo $item['name']; ?>"
                             onerror="this.src='images/placeholder.jpg'">
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name"><?php echo $item['brand'] . ' ' . $item['name']; ?></div>
                        <div class="cart-item-price"><?php echo number_format($item['price'], 0, ',', '.'); ?> ₫</div>
                        <?php if ($item['stock'] < $item['quantity']): ?>
                        <div class="stock-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Chỉ còn <?php echo $item['stock']; ?> sản phẩm trong kho
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-quantity">
                        <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                        <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                               value="<?php echo $item['quantity']; ?>" 
                               min="1" max="<?php echo $item['stock']; ?>" 
                               class="quantity-input">
                        <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                    </div>
                    <div class="cart-item-total">
                        <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?> ₫
                    </div>
                    <div class="cart-item-actions">
                        <button type="submit" name="remove_item" class="btn btn-danger btn-sm" 
                                onclick="setCartId(<?php echo $item['id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <div class="cart-total">
                    <span>Tổng cộng:</span>
                    <span class="total-amount"><?php echo number_format($total, 0, ',', '.'); ?> ₫</span>
                </div>
                <div class="cart-actions">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i>
                        Tiếp tục mua sắm
                    </a>
                    <button type="submit" name="update_cart" class="btn btn-outline">
                        <i class="fas fa-sync"></i>
                        Cập nhật giỏ hàng
                    </button>
                    <button type="submit" name="checkout" class="btn btn-primary btn-large">
                        <i class="fas fa-credit-card"></i>
                        Thanh toán
                    </button>
                </div>
            </div>
            <input type="hidden" name="cart_id" id="cart_id" value="">
        </form>
        <?php else: ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-cart" style="font-size: 4rem; color: var(--gray); margin-bottom: 1rem;"></i>
            <h3>Giỏ hàng của bạn đang trống</h3>
            <p>Hãy thêm một số sản phẩm vào giỏ hàng!</p>
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-shopping-bag"></i>
                Tiếp tục mua sắm
            </a>
        </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <!-- Footer content from index.php -->
    </footer>

    <style>
        .cart-items {
            background: var(--lighter);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto auto;
            gap: 1rem;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 100px;
            height: 100px;
        }
        
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: var(--radius);
        }
        
        .cart-item-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .cart-item-name {
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .cart-item-price {
            color: var(--primary);
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .stock-warning {
            color: var(--error);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border: 1px solid var(--border);
            background: var(--lighter);
            border-radius: var(--radius);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .quantity-btn:hover {
            background: var(--border);
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
        }
        
        .cart-item-total {
            font-weight: 700;
            font-size: 1.125rem;
            color: var(--dark);
        }
        
        .cart-item-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .cart-summary {
            background: var(--lighter);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }
        
        .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .cart-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--lighter);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        @media (max-width: 768px) {
            .cart-item {
                grid-template-columns: 80px 1fr;
                grid-template-areas: 
                    "image details"
                    "quantity actions"
                    "total total";
                gap: 1rem;
            }
            
            .cart-item-image {
                grid-area: image;
            }
            
            .cart-item-details {
                grid-area: details;
            }
            
            .cart-item-quantity {
                grid-area: quantity;
            }
            
            .cart-item-actions {
                grid-area: actions;
                justify-content: end;
            }
            
            .cart-item-total {
                grid-area: total;
                text-align: center;
                padding-top: 1rem;
                border-top: 1px solid var(--border);
            }
            
            .cart-actions {
                flex-direction: column;
            }
        }
    </style>
    
    <script>
        function updateQuantity(cartId, change) {
            const input = document.querySelector(`input[name="quantity[${cartId}]"]`);
            let newValue = parseInt(input.value) + change;
            if (newValue < 1) newValue = 1;
            if (newValue > parseInt(input.max)) newValue = parseInt(input.max);
            input.value = newValue;
        }
        
        function setCartId(cartId) {
            document.getElementById('cart_id').value = cartId;
        }
    </script>
    
    <script src="script.js"></script>
</body>
</html>