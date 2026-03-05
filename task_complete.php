<?php
require_once 'config.php';
requireLogin();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("UPDATE tasks SET status = 'completed', completed_at = NOW(), completed_by = ? WHERE id = ?");
    $stmt->bind_param("ii", $_SESSION['user_id'], $id);
    $stmt->execute();
    $stmt->close();
    
    addAuditLog($conn, 'Complete', 'Completed task ID: ' . $id);
}

header('Location: tasks.php');
exit();
?>