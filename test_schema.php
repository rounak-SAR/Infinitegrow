<?php
require 'includes/db.php';
$stmt = $pdo->query("SHOW CREATE TABLE support_tickets");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
