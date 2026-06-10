<?php
require 'includes/db.php';
$stmt = $pdo->prepare("
        SELECT st.*,
            (SELECT COUNT(*) FROM support_replies WHERE ticket_id=st.id) AS reply_count,
            (SELECT message FROM support_replies WHERE ticket_id=st.id ORDER BY created_at DESC LIMIT 1) AS last_message
        FROM support_tickets st
        WHERE st.user_id=?
        ORDER BY st.updated_at DESC
        LIMIT 50
    ");
$stmt->execute([3]);
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
