<?php
require 'includes/db.php';

// Add country_code and whatsapp columns if they don't exist
$cols = $pdo->query('DESCRIBE users')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('country_code', $cols)) {
    $pdo->exec("ALTER TABLE users ADD COLUMN country_code VARCHAR(10) DEFAULT '+91' AFTER mobile");
    echo "Added country_code column\n";
} else {
    echo "country_code already exists\n";
}

if (!in_array('whatsapp', $cols)) {
    $pdo->exec("ALTER TABLE users ADD COLUMN whatsapp VARCHAR(20) DEFAULT '' AFTER country_code");
    echo "Added whatsapp column\n";
} else {
    echo "whatsapp already exists\n";
}

echo "Done!\n";
