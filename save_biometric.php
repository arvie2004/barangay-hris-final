<?php
require_once 'config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employee_id = (int)$_POST['employee_id'];
    $biometric_id = $conn->real_escape_string($_POST['biometric_id']);
    
    // Update employee
    $stmt = $conn->prepare("UPDATE employees SET biometric_id = ? WHERE id = ?");
    $stmt->bind_param("si", $biometric_id, $employee_id);
    
    if ($stmt->execute()) {
        // Also insert into mapping table
        $conn->query("INSERT INTO employee_biometric (employee_id, biometric_id) 
                     VALUES ($employee_id, '$biometric_id')
                     ON DUPLICATE KEY UPDATE biometric_id = '$biometric_id'");
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    $stmt->close();
}
?>