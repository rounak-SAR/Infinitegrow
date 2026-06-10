<?php
require_once __DIR__ . '/includes/db.php';

try {
    // 1. Rename 'note' to 'remark' in manual_transactions if it exists
    try {
        $pdo->exec("ALTER TABLE manual_transactions CHANGE note remark VARCHAR(255)");
    } catch(Exception $e) {}
    
    // Add remark if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE manual_transactions ADD COLUMN remark VARCHAR(255) AFTER type");
    } catch(Exception $e) {}

    // 2. Add pinned to notices
    try {
        $pdo->exec("ALTER TABLE notices ADD COLUMN pinned TINYINT(1) DEFAULT 0 AFTER status");
    } catch(Exception $e) {}

    // 3. Add admin_type to admins
    try {
        $pdo->exec("ALTER TABLE admins ADD COLUMN admin_type ENUM('super_admin', 'sub_admin') DEFAULT 'sub_admin' AFTER username");
    } catch(Exception $e) {}

    // 4. Truncate admin_controls to remove dummy data
    $pdo->exec("TRUNCATE TABLE admin_controls");

    echo "Database migrations completed successfully.";
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
