<?php
require_once 'config.php';

$last_upload = $conn->query("SELECT created_at FROM audit_log 
                             WHERE action = 'Import' 
                             ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

$today_uploads = $conn->query("SELECT COUNT(*) as count FROM audit_log 
                               WHERE action = 'Import' 
                               AND DATE(created_at) = CURDATE()")->fetch_assoc();

echo json_encode([
    'success' => true,
    'time' => $last_upload ? date('M d, Y h:i A', strtotime($last_upload['created_at'])) : 'No uploads',
    'count' => $today_uploads['count'] ?? 0
]);
?>