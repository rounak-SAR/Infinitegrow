<?php
require 'includes/db.php';
$cols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC);
print_r(array_column($cols, 'Field'));
