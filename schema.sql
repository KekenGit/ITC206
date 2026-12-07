CREATE DATABASE IF NOT EXISTS itp206_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE itp206_db;

CREATE TABLE IF NOT EXISTS inventory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_name VARCHAR(120) NOT NULL,
  category VARCHAR(80) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample starter records for the mini café inventory tracker
INSERT INTO inventory (product_name, category, quantity, unit_price) VALUES
  ('Arabica Espresso Beans (1kg)', 'Coffee Beans', 14, 18.50),
  ('Oat Milk (1L)', 'Dairy & Alternatives', 4, 3.75),
  ('Matcha Powder (250g)', 'Tea & Matcha', 3, 22.00),
  ('Vanilla Syrup (750ml)', 'Syrups', 9, 8.25),
  ('Paper Cups 12oz (50-pack)', 'Packaging', 2, 6.50);
