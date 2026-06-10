<?php
require_once __DIR__ . '/includes/db.php';

try {
    $pdo->exec("ALTER TABLE admins MODIFY admin_type VARCHAR(50) DEFAULT 'Super Admin'");
    echo "Fixed admin_type column.";
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
