<?php
require_once 'config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $priority = $conn->real_escape_string($_POST['priority']);
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO admin_tasks (task_title, priority, created_by) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $title, $priority, $user_id);
    
    if ($stmt->execute()) {
        addAuditLog($conn, 'Create', 'Added new task: ' . $title);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    $stmt->close();
}
?>