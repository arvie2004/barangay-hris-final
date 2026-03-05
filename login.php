<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    
    // Query the database for the user
    $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // For now, using plain text password (you should hash passwords in production)
        if ($password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            
            addAuditLog($conn, 'Login', 'User logged in successfully');
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password';
        }
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Login</title>
    <style>
        :root {
            --primary-green: #6C9F28;
            --light-green: #DAF4BE;
            --input-bg-light: #E0F4D0;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }
        
        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        body::before, body::after {
            content: '';
            position: absolute;
            width: 60vw;
            height: 100vh;
            background-color: var(--light-green);
            z-index: 0;
        }
        
        body::before {
            top: 0;
            left: -30vw;
            transform: skewX(-20deg);
        }
        
        body::after {
            bottom: 0;
            right: -30vw;
            transform: skewX(-20deg);
        }
        
        .login-form-container {
            background: white;
            padding: 60px 80px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            z-index: 1;
            text-align: center;
            max-width: 450px;
            width: 100%;
        }
        
        .login-logo {
            width: 100px;
            height: 100px;
            margin-bottom: 20px;
            background-color: #f0f0f0;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }
        
        .login-title h2 {
            font-size: 30px;
            line-height: 1.2;
            margin-bottom: 10px;
        }
        
        .login-welcome {
            font-style: italic;
            font-size: 20px;
            color: #333;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .login-input {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 30px;
            background-color: var(--input-bg-light);
            font-size: 16px;
        }
        
        .login-input::placeholder {
            color: #999;
        }
        
        .login-button {
            width: 100%;
            padding: 15px 20px;
            background-color: var(--primary-green);
            color: white;
            border: none;
            border-radius: 30px;
            font-size: 18px;
            cursor: pointer;
            margin-top: 10px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        .login-button:hover {
            background-color: #5A8720;
        }
        
        .error-message {
            color: #F44336;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #FFEBEE;
            border-radius: 5px;
        }
        
        .forgot-password {
            margin-top: 15px;
            font-size: 13px;
            color: #666;
        }
        
        .forgot-password a {
            color: var(--primary-green);
            text-decoration: none;
        }
        
        .forgot-password a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-form-container">
        <div class="login-logo">
            <img src="images/logo.png" alt="Barangay Logo" style="width: 100px; height: 100px; object-fit: contain;">
        </div>
        <div class="login-title">
            <h2>Bagong Nayon, <br>Baliwag City,<br>Bulacan</h2>
        </div>
        <p class="login-welcome">Welcome!</p>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="login-input" placeholder="Enter your username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="login-input" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="login-button">Log In</button>
        </form>
        
        <div class="forgot-password">
            <a href="#">Forgot Password?</a> | Contact Administrator
        </div>
    </div>
</body>
</html>