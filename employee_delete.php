<?php
require_once 'config.php';
requireLogin();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Soft delete - just mark as inactive
    $stmt = $conn->prepare("UPDATE employees SET status = 'inactive' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    addAuditLog($conn, 'Delete', 'Deactivated employee ID: ' . $id);
}

header('Location: employees.php');
exit();
?>