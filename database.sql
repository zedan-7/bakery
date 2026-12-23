CREATE DATABASE IF NOT EXISTS our_bakery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE our_bakery;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(40) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    badge VARCHAR(60) NOT NULL,
    image VARCHAR(500) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NULL,
    phone VARCHAR(20) NOT NULL,
    delivery_method VARCHAR(20) NOT NULL,
    delivery_address VARCHAR(300) NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    order_status ENUM('placed','preparing','ready','delivered') NOT NULL DEFAULT 'placed',
    payment_method VARCHAR(10) NOT NULL,
    payment_status ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS cake_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    occasion VARCHAR(40) NOT NULL,
    cake_size VARCHAR(60) NOT NULL,
    flavor VARCHAR(40) NOT NULL,
    date_needed DATE NOT NULL,
    customer_name VARCHAR(60) NOT NULL,
    phone VARCHAR(11) NOT NULL,
    delivery_method VARCHAR(20) NOT NULL,
    design TEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    price DECIMAL(10,2) NULL,
    order_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cakes_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_cakes_order FOREIGN KEY (order_id) REFERENCES orders(id)
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    gateway VARCHAR(40) NOT NULL,
    amount_egp DECIMAL(10,2) NOT NULL,
    method VARCHAR(10) NOT NULL,
    status ENUM('initiated','paid','failed','refunded') NOT NULL DEFAULT 'initiated',
    transaction_ref VARCHAR(100) NULL,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id)
);

INSERT INTO products (id, name, category, price, badge, image, is_available) VALUES
(1,'Butter Croissant','Pastries',65,'Best Seller','https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=600&q=80',1),
(2,'Sourdough Loaf','Bread',110,'Fresh Daily','https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80&auto=format&fit=crop',1),
(3,'Strawberry Cake','Cakes',320,'Sweet Favorite','https://images.unsplash.com/photo-1464305795204-6f5bbfc7fb81?w=600&q=80',1),
(4,'Cinnamon Roll','Pastries',80,'Cozy Classic','https://images.unsplash.com/photo-1509365465985-25d11c17e812?w=600&q=80',1),
(5,'Chocolate Cake','Cakes',350,'Chocolate Lover','https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600&q=80',1),
(6,'Rustic Baguette','Bread',55,'Oven Fresh','https://images.unsplash.com/photo-1549931319-a545dcf3bc73?w=600&q=80',1),
(7,'Blueberry Muffin','Pastries',70,'Morning Pick','https://images.unsplash.com/photo-1607958996333-41aef7caefaa?w=600&q=80',1),
(8,'Vanilla Cupcake','Cakes',65,'Little Joy','https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600&q=80',1)
ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category), price=VALUES(price),
badge=VALUES(badge), image=VALUES(image);

INSERT IGNORE INTO users (name,email,password_hash,role)
VALUES ('Admin','admin@bakery.test','$2y$12$NMyWr1K0067XOtJNGYgpye8O9VWx8G/2pm9LrHtN13bcZyNtCZrRC','admin');
