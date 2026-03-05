<?php
// At the very top of update_task.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log all errors to a file
ini_set('log_errors', 1);
ini_set('error_log', 'C:\xampp\php\logs\php_error_log'); // Adjust path as needed

require_once 'config.php';
requireLogin();

// Add error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the received data
error_log("Update task - POST data: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $status = $conn->real_escape_string($_POST['status']);
    
    error_log("Updating task ID: $id to status: $status");
    
    if ($status == 'completed') {
        $stmt = $conn->prepare("UPDATE admin_tasks SET status = ?, completed_at = NOW(), completed_by = ? WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $conn->error);
            echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param("sii", $status, $_SESSION['user_id'], $id);
    } else {
        $stmt = $conn->prepare("UPDATE admin_tasks SET status = ?, completed_at = NULL, completed_by = NULL WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $conn->error);
            echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param("si", $status, $id);
    }
    
    if ($stmt->execute()) {
        error_log("Task updated successfully");
        addAuditLog($conn, 'Update', 'Updated task ID: ' . $id . ' to ' . $status);
        echo json_encode(['success' => true]);
    } else {
        error_log("Execute failed: " . $stmt->error);
        echo json_encode(['success' => false, 'error' => 'Execute failed: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    error_log("Invalid request - no ID provided");
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>