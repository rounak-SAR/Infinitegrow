<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT id, user_id, ticket_no, subject FROM support_tickets");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
