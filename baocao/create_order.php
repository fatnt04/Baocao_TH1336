<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $productId = $input['product_id'];
    $quantity = $input['quantity'];
    
    if (!checkAuth()) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
        exit;
    }
    
    $userId = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Lấy thông tin sản phẩm
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            throw new Exception('Sản phẩm không tồn tại');
        }
        
        if ($product['quantity'] < $quantity) {
            throw new Exception('Số lượng trong kho không đủ');
        }
        
        $totalAmount = $product['price'] * $quantity;
        
        // Tạo đơn hàng
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount) VALUES (?, ?)");
        $stmt->execute([$userId, $totalAmount]);
        $orderId = $pdo->lastInsertId();
        
        // Thêm chi tiết đơn hàng
        $stmt = $pdo->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$orderId, $productId, $quantity, $product['price']]);
        
        // Cập nhật số lượng sản phẩm
        $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        $stmt->execute([$quantity, $productId]);
        
        // Cập nhật tồn kho
        $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity - ? WHERE product_id = ?");
        $stmt->execute([$quantity, $productId]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'order_id' => $orderId]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>