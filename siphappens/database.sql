-- ============================================================
--  Sip Happens Coffee Shop — MySQL Database
--
--  HOW THIS DATABASE WORKS:
--  We have 3 tables:
--    1. users       — stores registered accounts
--    2. orders      — stores every order placed by customers
--    3. menu_items  — stores all coffee items shown on the menu
--
--  HOW THEY CONNECT:
--    orders.user_id       → links to users.id
--    orders.menu_item_id  → links to menu_items.id
--
--  This is called a RELATIONAL DATABASE — tables are linked
--  together using foreign keys so data is not duplicated.
-- ============================================================

-- Create the database if it doesn't exist yet
CREATE DATABASE IF NOT EXISTS siphappens
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Tell MySQL to use this database
USE siphappens;

-- ============================================================
--  TABLE 1: users
--  Stores all registered user accounts.
--  password is hashed using PHP's password_hash() for security.
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,  -- unique ID for each user
    full_name  VARCHAR(150) NOT NULL,                    -- display name
    username   VARCHAR(100) NOT NULL UNIQUE,             -- login username (must be unique)
    password   VARCHAR(255) NOT NULL,                    -- hashed password
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP       -- when they registered
) ENGINE=InnoDB;

-- ============================================================
--  TABLE 2: menu_items
--  Stores all coffee/drink items shown on the website menu.
--  PHP reads this table and displays it dynamically on the page.
-- ============================================================
CREATE TABLE IF NOT EXISTS menu_items (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150)  NOT NULL,    -- coffee name
    description   TEXT,                      -- short description
    price         DECIMAL(10,2) NOT NULL,    -- price in PHP peso
    image         VARCHAR(255),              -- filename of the image
    is_bestseller TINYINT(1) DEFAULT 0,      -- 1 = show "Best Seller" badge
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
--  TABLE 3: orders
--  Stores every order placed by a customer.
--
--  FOREIGN KEYS explained:
--    user_id      → connects to users.id
--                   (which user placed this order)
--    menu_item_id → connects to menu_items.id
--                   (which coffee was ordered)
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NULL,         -- NULL if guest (not logged in)
    customer_name  VARCHAR(150) NOT NULL,     -- name entered at checkout
    menu_item_id   INT UNSIGNED NOT NULL,     -- which item was ordered
    quantity       INT DEFAULT 1,             -- how many cups
    payment_method VARCHAR(50),               -- GCash, Maya, Cash, etc.
    total_price    DECIMAL(10,2) NOT NULL,    -- quantity × price
    status         ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- FOREIGN KEY: links user_id to users table
    -- ON DELETE SET NULL = if user is deleted, keep the order but set user_id to NULL
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,

    -- FOREIGN KEY: links menu_item_id to menu_items table
    -- ON DELETE CASCADE = if item is deleted, delete its orders too
    CONSTRAINT fk_orders_menu
        FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  SEED DATA — Demo Records
--  These INSERT statements add sample data so the site
--  has something to display right away.
-- ============================================================

-- Demo user account
-- Password is: demo123
-- Hashed using PHP password_hash('demo123', PASSWORD_DEFAULT)
INSERT INTO users (full_name, username, password) VALUES
('Demo User', 'demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Menu items (matches the original HTML)
INSERT INTO menu_items (name, description, price, image, is_bestseller) VALUES
('Espresso',               'Strong and bold coffee shot for a rich flavor experience.',       100.00, 'coffee_images/espresso.png',               0),
('Americano',              'Smooth espresso mixed with hot water for a classic taste.',       120.00, 'coffee_images/Americano.jpg',              0),
('Cappuccino',             'Creamy milk foam blended with rich espresso.',                    180.00, 'coffee_images/Cappuccino.jpg',             1),
('Iced Americano',         'Refreshing chilled espresso perfect for hot days.',               160.00, 'coffee_images/Iced Americano.jpg',         0),
('Iced Caramel Macchiato', 'Sweet caramel flavor layered with milk and espresso.',            250.00, 'coffee_images/Iced Caramel Macchiato.jpg', 1),
('Iced Matcha Latte',      'Cool and creamy matcha drink with a smooth finish.',              270.00, 'coffee_images/Iced Matcha Latte.jpg',      1),
('Iced Mocha',             'Rich chocolate meets bold espresso over ice.',                    200.00, 'coffee_images/Iced Mocha.jpg',             0),
('Matcha Latte',           'Warm and earthy matcha blended with creamy milk.',                220.00, 'coffee_images/Matcha Latte.jpg',           0);

-- Sample orders for demo purposes
INSERT INTO orders (customer_name, menu_item_id, quantity, payment_method, total_price, status) VALUES
('Juan dela Cruz', 3, 2, 'GCash', 360.00, 'Confirmed'),
('Maria Santos',   5, 1, 'Cash',  250.00, 'Pending'),
('Demo User',      6, 3, 'Maya',  810.00, 'Confirmed');
