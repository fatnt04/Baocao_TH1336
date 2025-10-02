-- Tạo database
CREATE DATABASE IF NOT EXISTS phone_store;
USE phone_store;

-- Bảng người dùng
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(32) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    birthday DATE,
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    admin_level INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng sản phẩm
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(100) NOT NULL,
    name VARCHAR(200) NOT NULL,
    configuration TEXT,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    status ENUM('available', 'sold_out', 'coming_soon') DEFAULT 'available',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng kho nhập
CREATE TABLE warehouse_import (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    product_name VARCHAR(200),
    import_price DECIMAL(10,2) NOT NULL,
    import_quantity INT NOT NULL,
    import_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Bảng tồn kho
CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    product_name VARCHAR(200),
    quantity INT NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Bảng giỏ hàng
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Bảng đơn hàng
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Bảng chi tiết đơn hàng
CREATE TABLE order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Tài khoản admin mặc định
INSERT INTO users (username, password, email, phone, birthday, role, admin_level) 
VALUES ('admin', MD5('admin'), 'admin@phonestore.com', '0824453339', '1990-01-01', 'admin', 1);

-- Dữ liệu mẫu sản phẩm
INSERT INTO products (brand, name, configuration, price, quantity, image_url) VALUES
('Apple', 'iPhone 15 Pro Max', 'Chip A17 Pro, Màn hình 6.7 inch, RAM 8GB, Bộ nhớ 256GB, Camera 48MP + 12MP + 12MP, Pin 4422mAh', 32990000, 25, 'images/products/iphone15pro.jpg'),
('Samsung', 'Galaxy S24 Ultra', 'Snapdragon 8 Gen 3, Màn hình 6.8 inch Dynamic AMOLED 2X, RAM 12GB, Bộ nhớ 512GB, Camera 200MP + 50MP + 10MP + 12MP, Pin 5000mAh', 28990000, 30, 'images/products/s24ultra.jpg'),
('Xiaomi', 'Redmi Note 13 Pro+', 'Dimensity 7200-Ultra, Màn hình 6.67 inch AMOLED, RAM 12GB, Bộ nhớ 512GB, Camera 200MP + 8MP + 2MP, Pin 5000mAh, Sạc 120W', 11990000, 50, 'images/products/redminote13pro.jpg'),
('OPPO', 'Find X7 Ultra', 'Snapdragon 8 Gen 3, Màn hình 6.82 inch LTPO AMOLED, RAM 16GB, Bộ nhớ 512GB, Camera 50MP + 50MP + 50MP + 50MP, Pin 5000mAh', 22990000, 15, 'images/products/oppofindx7.jpg'),
('Google', 'Pixel 8 Pro', 'Google Tensor G3, Màn hình 6.7 inch LTPO OLED, RAM 12GB, Bộ nhớ 256GB, Camera 50MP + 48MP + 48MP, Pin 5050mAh', 21990000, 20, 'images/products/pixel8pro.jpg');