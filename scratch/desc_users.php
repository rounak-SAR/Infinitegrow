<?php
require 'includes/db.php';
$cols = $pdo->query('DESCRIBE users')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['Field'].' | '.$c['Type']."\n";
