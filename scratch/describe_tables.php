<?php
require __DIR__ . '/../includes/db.php';

echo "=== COMMISSIONS TABLE ===\n";
$cols = $pdo->query('DESCRIBE commissions')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['Field'].' | '.$c['Type'].' | '.$c['Default']."\n";

echo "\n=== SETTINGS TABLE ===\n";
$cols = $pdo->query('DESCRIBE settings')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['Field'].' | '.$c['Type'].' | '.$c['Default']."\n";

echo "\n=== ALL TABLES ===\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $tables) . "\n";

echo "\n=== CURRENT SETTINGS ===\n";
$settings = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
foreach($settings as $k => $v) echo "$k = $v\n";
