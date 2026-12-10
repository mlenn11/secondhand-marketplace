-- Luxe & Linen Marketplace database
-- Import this file in phpMyAdmin (Import tab) or run it in the SQL tab.

CREATE DATABASE IF NOT EXISTS marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE marketplace;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  secpassword VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  category ENUM('Shoes','Bags','Jewelry') NOT NULL,
  image VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  status ENUM('pending','complete') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,          -- price at the time of purchase
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- Default admin account
-- Email: admin@luxelinen.com   Password: Admin@123   (change it after your first login)
INSERT INTO users (username, email, password, secpassword, role) VALUES
('Admin', 'admin@luxelinen.com',
 '$2y$10$R.1nw7lyj5Q0MOAsUz9OBe4QJAAaF.vzT3xPLoXV3b2LNf6dyvSlG',
 '$2y$10$7o8j8IeEKQOErYrKjqhsaueJ39d88IZAP.10nywVOAzRglOMuKRkK',
 'admin');

-- Sample products (images are in the uploads folder)
INSERT INTO products (name, price, quantity, category, image) VALUES
('Adidas Samba Cream',              180.00, 2, 'Shoes',   'adidas1.jpg'),
('Adidas Samba White',              170.00, 1, 'Shoes',   'adidas2.jpg'),
('Fila Chunky Sneakers',            120.00, 1, 'Shoes',   'fila1.jpg'),
('Nike V2K Run',                    220.00, 1, 'Shoes',   'nike1.jpg'),
('Nike M2K Tekno',                  190.00, 2, 'Shoes',   'nike2.jpg'),
('Puma Club Sneakers',              130.00, 1, 'Shoes',   'puma2.jpg'),
('Flower Strap Sandals (Nude)',      45.00, 3, 'Shoes',   'machino1.jpg'),
('Flower Slide Sandals (Brown)',     45.00, 2, 'Shoes',   'machino2.jpg'),
('Charles & Keith Shoulder Bag',    110.00, 1, 'Bags',    'charlesnkeith1.jpg'),
('Charles & Keith Tote (Beige)',    150.00, 1, 'Bags',    'charlesnkeith2.jpg'),
('Charles & Keith Tote (Grey)',     150.00, 1, 'Bags',    'charlesnkeith3.jpg'),
('Charles & Keith Quilted Bag',     135.00, 2, 'Bags',    'charlesnkeith4.jpg'),
('Coach Signature Hobo',            420.00, 1, 'Bags',    'coach1.jpg'),
('Coach Signature Bucket Bag',      380.00, 1, 'Bags',    'coach2.jpg'),
('Coach Barrel Shoulder Bag',       350.00, 1, 'Bags',    'coach3.jpg'),
('Coach Jacquard Top Handle',       450.00, 1, 'Bags',    'coach4.jpg'),
('Daisy Necklace',                   60.00, 2, 'Jewelry', 'daisynecklace.jpg'),
('Pandora Blue Flower Necklace',    150.00, 1, 'Jewelry', 'pandora1.jpg'),
('Pandora Gold Heart Bracelet',     220.00, 1, 'Jewelry', 'pandora2.jpg'),
('Pandora Moments Charm Bracelet',  200.00, 1, 'Jewelry', 'pandora3.jpg'),
('Pandora Rose Gold Bracelet',      210.00, 1, 'Jewelry', 'pandora4.jpg'),
('Pandora Heart Ring',               90.00, 3, 'Jewelry', 'pandora5.jpg'),
('Pandora Pyramid Ring',             95.00, 2, 'Jewelry', 'pandora7.jpg'),
('Pandora Beaded Bracelet',         180.00, 1, 'Jewelry', 'pandora8.jpg');
