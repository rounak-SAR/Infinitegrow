<?php
require 'includes/db.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        type ENUM('deposit', 'withdrawal', 'transfer', 'investment', 'direct_bonus', 'binary_bonus', 'matching_bonus', 'rank_bonus', 'daily_roi') NOT NULL,
        description VARCHAR(255) NOT NULL,
        status ENUM('pending', 'completed', 'failed', 'rejected') DEFAULT 'completed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS investments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_name VARCHAR(100) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        daily_roi DECIMAL(5,2) NOT NULL,
        max_return DECIMAL(12,2) NOT NULL,
        current_return DECIMAL(12,2) DEFAULT 0.00,
        status ENUM('active', 'completed') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS transfers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT NOT NULL,
        to_user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    echo "Tables created successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
