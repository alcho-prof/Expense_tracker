-- Personal Finance & Expense Tracker Database Schema
-- MySQL Database

CREATE DATABASE IF NOT EXISTS expense_tracker;
USE expense_tracker;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    profile_image VARCHAR(255) DEFAULT 'default.png',
    currency VARCHAR(3) DEFAULT 'INR',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_email (email),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(50) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-tag',
    color VARCHAR(7) DEFAULT '#6c757d',
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_type (user_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    description VARCHAR(255),
    transaction_date DATE NOT NULL,
    payment_method ENUM('cash', 'card', 'bank_transfer', 'upi', 'other') DEFAULT 'cash',
    reference_number VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_user_date (user_id, transaction_date),
    INDEX idx_user_type (user_id, type),
    INDEX idx_user_category (user_id, category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Budgets Table
CREATE TABLE IF NOT EXISTS budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NULL,
    budget_name VARCHAR(100) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    period ENUM('weekly', 'monthly', 'yearly') DEFAULT 'monthly',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    alert_threshold DECIMAL(5, 2) DEFAULT 80.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_active (user_id, is_active),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Default Categories (system-wide, user_id = NULL)
INSERT INTO categories (user_id, name, type, icon, color, is_default) VALUES
-- Income Categories
(NULL, 'Salary', 'income', 'fa-briefcase', '#28a745', TRUE),
(NULL, 'Freelance', 'income', 'fa-laptop', '#20c997', TRUE),
(NULL, 'Investment', 'income', 'fa-chart-line', '#17a2b8', TRUE),
(NULL, 'Gift', 'income', 'fa-gift', '#6f42c1', TRUE),
(NULL, 'Other Income', 'income', 'fa-plus-circle', '#6c757d', TRUE),
-- Expense Categories
(NULL, 'Food & Dining', 'expense', 'fa-utensils', '#fd7e14', TRUE),
(NULL, 'Transportation', 'expense', 'fa-car', '#ffc107', TRUE),
(NULL, 'Shopping', 'expense', 'fa-shopping-bag', '#e83e8c', TRUE),
(NULL, 'Bills & Utilities', 'expense', 'fa-file-invoice', '#dc3545', TRUE),
(NULL, 'Entertainment', 'expense', 'fa-film', '#6610f2', TRUE),
(NULL, 'Healthcare', 'expense', 'fa-heartbeat', '#28a745', TRUE),
(NULL, 'Education', 'expense', 'fa-graduation-cap', '#007bff', TRUE),
(NULL, 'Rent', 'expense', 'fa-home', '#343a40', TRUE),
(NULL, 'Travel', 'expense', 'fa-plane', '#17a2b8', TRUE),
(NULL, 'Personal Care', 'expense', 'fa-spa', '#e83e8c', TRUE),
(NULL, 'Other Expense', 'expense', 'fa-minus-circle', '#6c757d', TRUE);

-- View for Transaction Summary with Window Functions
CREATE OR REPLACE VIEW v_transaction_summary AS
SELECT 
    t.*,
    c.name as category_name,
    c.icon as category_icon,
    c.color as category_color,
    SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END) 
        OVER (PARTITION BY t.user_id, YEAR(t.transaction_date), MONTH(t.transaction_date)) as monthly_income,
    SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END) 
        OVER (PARTITION BY t.user_id, YEAR(t.transaction_date), MONTH(t.transaction_date)) as monthly_expense,
    SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE -t.amount END) 
        OVER (PARTITION BY t.user_id ORDER BY t.transaction_date, t.id) as running_balance,
    ROW_NUMBER() OVER (PARTITION BY t.user_id ORDER BY t.transaction_date DESC, t.id DESC) as transaction_rank
FROM transactions t
JOIN categories c ON t.category_id = c.id;

-- View for Budget Analysis with Window Functions
CREATE OR REPLACE VIEW v_budget_analysis AS
SELECT 
    b.*,
    c.name as category_name,
    COALESCE(spent.total_spent, 0) as spent_amount,
    (b.amount - COALESCE(spent.total_spent, 0)) as remaining_amount,
    ROUND((COALESCE(spent.total_spent, 0) / b.amount) * 100, 2) as spent_percentage,
    CASE 
        WHEN (COALESCE(spent.total_spent, 0) / b.amount) * 100 >= 100 THEN 'exceeded'
        WHEN (COALESCE(spent.total_spent, 0) / b.amount) * 100 >= b.alert_threshold THEN 'warning'
        ELSE 'healthy'
    END as budget_status
FROM budgets b
LEFT JOIN categories c ON b.category_id = c.id
LEFT JOIN (
    SELECT 
        user_id,
        category_id,
        SUM(amount) as total_spent
    FROM transactions 
    WHERE type = 'expense'
    GROUP BY user_id, category_id
) spent ON b.user_id = spent.user_id AND b.category_id = spent.category_id;

-- View for Monthly Trends with Window Functions
CREATE OR REPLACE VIEW v_monthly_trends AS
SELECT 
    user_id,
    YEAR(transaction_date) as year,
    MONTH(transaction_date) as month,
    DATE_FORMAT(transaction_date, '%Y-%m') as month_year,
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
    SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as net_savings,
    LAG(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END)) 
        OVER (PARTITION BY user_id ORDER BY YEAR(transaction_date), MONTH(transaction_date)) as prev_month_expense,
    SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) 
        OVER (PARTITION BY user_id ORDER BY YEAR(transaction_date), MONTH(transaction_date)) as cumulative_savings
FROM transactions
GROUP BY user_id, YEAR(transaction_date), MONTH(transaction_date), DATE_FORMAT(transaction_date, '%Y-%m');
