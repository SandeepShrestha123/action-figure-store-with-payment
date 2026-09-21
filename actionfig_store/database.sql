-- ============================================================
--  Action Figure Store – Full Database
--  Import in MySQLyog: File > Open SQL Script > Run (F5)
--  URL: http://localhost/action_figure_store/index.php
-- ============================================================

CREATE DATABASE IF NOT EXISTS action_figure_store
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE action_figure_store;

-- ── USERS Table ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(100) NOT NULL,
  phone      VARCHAR(20),
  address    VARCHAR(255),
  city       VARCHAR(100),
  country    VARCHAR(100),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── ADMINS Table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(100) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── PRODUCTS Table ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  category    VARCHAR(100) NOT NULL,
  description TEXT,
  price       DECIMAL(10,2) NOT NULL,
  image       VARCHAR(255),
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── ORDERS Table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  product_id   INT NOT NULL,
  quantity     INT NOT NULL DEFAULT 1,
  total_price  DECIMAL(10,2) NOT NULL,
  status       VARCHAR(50) NOT NULL DEFAULT 'Pending',
  transaction_uuid VARCHAR(100) NULL,
  ordered_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ── CART Table ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cart (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  quantity   INT NOT NULL DEFAULT 1,
  added_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE INDEX idx_orders_txn ON orders (transaction_uuid);

-- ── Default Admin Account ─────────────────────────────────
INSERT INTO admins (full_name, email, password)
VALUES ('Store Admin', 'admin@store.com', 'Admin@123');

-- ── Migration for an EXISTING database (already created before this change) ──
-- Run this instead of the CREATE TABLE above if your `orders` table already exists:
-- ALTER TABLE orders ADD COLUMN transaction_uuid VARCHAR(100) NULL;
-- CREATE INDEX idx_orders_txn ON orders (transaction_uuid);
