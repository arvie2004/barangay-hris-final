<?php
require_once 'config.php';

// Add audit log
addAuditLog($conn, 'Logout', 'User logged out');

// Destroy session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>