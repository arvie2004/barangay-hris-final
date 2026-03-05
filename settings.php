<?php
require_once 'config.php';
requireLogin();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_settings'])) {
        // In a real app, save to database
        addAuditLog($conn, 'Update', 'Updated system settings');
        $success = "Settings saved successfully!";
    }
    
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        // Get current user's password from database
        $user_id = $_SESSION['user_id'];
        $result = $conn->query("SELECT password FROM users WHERE id = $user_id");
        $user = $result->fetch_assoc();
        
        if ($current === $user['password'] && $new === $confirm && strlen($new) >= 6) {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new, $user_id);
            $stmt->execute();
            $stmt->close();
            
            addAuditLog($conn, 'Update', 'Changed password');
            $success = "Password changed successfully!";
        } else {
            $error = "Password change failed. Check your current password.";
        }
    }
}

// Get audit logs
$audit_logs = $conn->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Settings</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="app-container" style="display: flex;">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-section">

                <img src="images/logo.png" alt="Barangay Logo" class="sidebar-logo" style="width: 60px; height: 60px; object-fit: contain;">
                <div class="logo-text">
                    Bagong Nayon, <br>
                    Baliwag City, <br>
                    Bulacan
                </div>
            </div>
            <nav class="menu">
                <div class="menu-item" onclick="location.href='dashboard.php'">📊 Dashboard</div>
                <div class="menu-item" onclick="location.href='attendance.php'">📋 Attendance</div>
                <div class="menu-item" onclick="location.href='tasks.php'">📅 Work Schedules</div>
                <div class="menu-item" onclick="location.href='allowance.php'">💰 Allowance</div>
                <div class="organization-header">ORGANIZATION</div>
                <div class="menu-item" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item active" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 id="page-title">System Settings</h1>
                <div class="header-info">
                    Welcome, Admin!
                </div>
            </header>

            <main class="content-area">
                <?php if (isset($success)): ?>
                <div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                <div style="background: #FFEBEE; color: #F44336; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <div class="settings-container">
                    <!-- Payroll Configuration -->
                    <div class="settings-section">
                        <h3>Payroll Configuration</h3>
                        <form method="POST">
                            <div class="setting-item">
                                <label>First Payroll Date:</label>
                                <input type="number" value="15" min="1" max="31"> of each month
                            </div>
                            <div class="setting-item">
                                <label>Second Payroll Date:</label>
                                <input type="number" value="30" min="28" max="31"> (or last day)
                            </div>
                            <button type="submit" name="update_settings" class="settings-btn primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Attendance Rules -->
                    <div class="settings-section">
                        <h3>Attendance Rules</h3>
                        <form method="POST">
                            <div class="subsection-header">Day Shift (Office Staff & Health Workers)</div>
                            <div class="setting-item">
                                <label>Office Hours Start:</label>
                                <input type="time" value="08:00">
                            </div>
                            <div class="setting-item">
                                <label>Office Hours End:</label>
                                <input type="time" value="17:00">
                            </div>
                            <div class="setting-item">
                                <label>Late Threshold (minutes):</label>
                                <input type="number" value="15">
                            </div>
                            
                            <div class="subsection-header" style="margin-top: 20px;">Night Shift (Tanods)</div>
                            <div class="setting-item">
                                <label>Night Shift Start:</label>
                                <input type="time" value="20:00">
                            </div>
                            <div class="setting-item">
                                <label>Night Shift End:</label>
                                <input type="time" value="06:00">
                            </div>
                            <button type="submit" name="update_settings" class="settings-btn primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="settings-section">
                        <h3>Change Password</h3>
                        <form method="POST">
                            <div class="setting-item">
                                <label>Current Password:</label>
                                <input type="password" name="current_password" required>
                            </div>
                            <div class="setting-item">
                                <label>New Password:</label>
                                <input type="password" name="new_password" required minlength="6">
                            </div>
                            <div class="setting-item">
                                <label>Confirm Password:</label>
                                <input type="password" name="confirm_password" required>
                            </div>
                            <button type="submit" name="change_password" class="settings-btn primary">Change Password</button>
                        </form>
                    </div>

                    <!-- Audit Log -->
                    <div class="settings-section">
                        <h3>Audit Log</h3>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <table style="width: 100%; font-size: 12px;">
                                <thead>
                                    <tr>
                                        <th>Date/Time</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($log = $audit_logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, h:i A', strtotime($log['created_at'])); ?></td>
                                        <td><?php echo $log['action']; ?></td>
                                        <td><?php echo $log['details']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>