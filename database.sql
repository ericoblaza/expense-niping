-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    monthly_salary DECIMAL(10, 2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(7) DEFAULT '#3498db',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Expenses table
CREATE TABLE IF NOT EXISTS expenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    description TEXT,
    expense_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- Goals table
CREATE TABLE IF NOT EXISTS goals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    goal_name VARCHAR(100) NOT NULL,
    goal_category VARCHAR(50) NOT NULL,
    monthly_target DECIMAL(10, 2) NOT NULL,
    annual_target DECIMAL(10, 2) NOT NULL,
    current_month INT DEFAULT 1,
    current_year INT DEFAULT 2026,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for faster queries
CREATE INDEX idx_user_expenses ON expenses(user_id, expense_date);
CREATE INDEX idx_user_categories ON categories(user_id);
CREATE INDEX idx_user_goals ON goals(user_id);

-- Insert default categories
INSERT INTO categories (user_id, name, color) VALUES
(1, 'Food', '#e74c3c'),
(1, 'Transport', '#3498db'),
(1, 'Entertainment', '#9b59b6'),
(1, 'Utilities', '#f39c12'),
(1, 'Shopping', '#1abc9c'),
(1, 'Other', '#95a5a6');

-- Insert Ela's financial goals
INSERT INTO goals (user_id, goal_name, goal_category, monthly_target, annual_target) VALUES
(1, 'Savings', 'Savings', 1500, 18000),
(1, 'PAGIBIG MP2', 'Investment', 5000, 60000),
(1, 'Emergency Save', 'Emergency', 1000, 12000),
(1, 'Liquid $', 'Liquid', 1500, 18000),
(1, 'Cats', 'Pets', 3000, 36000);

