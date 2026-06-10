<?php
require 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE users 
        ADD COLUMN left_team_count INT DEFAULT 0,
        ADD COLUMN right_team_count INT DEFAULT 0,
        ADD COLUMN left_business DECIMAL(10,2) DEFAULT 0.00,
        ADD COLUMN right_business DECIMAL(10,2) DEFAULT 0.00
    ");
    echo "Columns added.";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
