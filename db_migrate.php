<?php
require_once __DIR__ . '/includes/db.php';

try {
    // 1. Create manual_transactions table
    $pdo->exec("CREATE TABLE IF NOT EXISTS manual_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        type ENUM('credit', 'debit') NOT NULL,
        note VARCHAR(255),
        created_by INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "manual_transactions created.\n";

    // 2. Create notices table
    $pdo->exec("CREATE TABLE IF NOT EXISTS notices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "notices created.\n";

    // 3. Add email to admins table
    $pdo->exec("ALTER TABLE admins ADD COLUMN IF NOT EXISTS email VARCHAR(100) DEFAULT NULL AFTER username");
    echo "email added to admins.\n";

    // 4. Create admin_controls table for the next task
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_controls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        control_name VARCHAR(100) NOT NULL,
        description VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert some default controls based on the screenshot
    $pdo->exec("INSERT IGNORE INTO admin_controls (id, control_name, description) VALUES 
        (1, 'manage_admin', 'Admin Control'),
        (2, 'member_control', 'Member Control'),
        (3, 'viewmember', 'View Member'),
        (4, 'add_member', 'Add New Member'),
        (5, 'view_mem_date', 'View Member Date wise'),
        (6, 'manage_product', 'Manage Product'),
        (7, 'manage_bill', 'Manage Invoice'),
        (8, 'manage_stock', 'Manage Stock'),
        (9, 'manage_epin', 'Manage E-PIN'),
        (10, 'payment_details', 'Payment Details')
        ON DUPLICATE KEY UPDATE control_name=VALUES(control_name)
    ");
    echo "admin_controls created and seeded.\n";
    
    // 5. Add tran_id to withdrawals if not exists
    $pdo->exec("ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS tran_id VARCHAR(100) DEFAULT NULL AFTER status");
    echo "tran_id added to withdrawals.\n";

    echo "Database migrations completed successfully.";
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
