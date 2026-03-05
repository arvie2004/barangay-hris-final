<?php
require_once 'config.php';

// Instead of immediate logout, show confirmation page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout Confirmation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #DAF4BE 0%, #6C9F28 100%);
        }
        
        .logout-container {
            background: white;
            padding: 50px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 400px;
            width: 90%;
        }
        
        .logout-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 15px;
        }
        
        p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-logout {
            background: #F44336;
            color: white;
        }
        
        .btn-logout:hover {
            background: #D32F2F;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .btn-cancel:hover {
            background: #e8e8e8;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-icon">👋</div>
        <h2>Ready to Leave?</h2>
        <p>Are you sure you want to log out of the system?</p>
        <div class="button-group">
            <a href="dashboard.php" class="btn btn-cancel">Cancel</a>
            <a href="logout_process.php" class="btn btn-logout">Yes, Log Out</a>
        </div>
    </div>
</body>
</html>