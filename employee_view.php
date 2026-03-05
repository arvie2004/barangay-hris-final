<?php
require_once 'config.php';
requireLogin();

// Get employee ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id === 0) {
    header('Location: employees.php');
    exit();
}

// Get employee details
$emp = $conn->query("SELECT * FROM employees WHERE id = $id");
if ($emp->num_rows == 0) {
    $_SESSION['error_message'] = "Employee not found!";
    header('Location: employees.php');
    exit();
}

$employee = $emp->fetch_assoc();

// Create full_name from first_name and last_name if it doesn't exist
$employee_full_name = $employee['full_name'] ?? ($employee['first_name'] . ' ' . $employee['last_name']);

// Get attendance summary for this employee
$attendance_summary = $conn->query("
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(late_minutes) as total_late_minutes
    FROM attendance 
    WHERE employee_id = $id
    AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc();

// Get recent tasks
$recent_tasks = $conn->query("
    SELECT * FROM tasks 
    WHERE assigned_to = $id 
    ORDER BY created_at DESC 
    LIMIT 5
");

// Get allowance history
$allowance_history = $conn->query("
    SELECT * FROM allowance 
    WHERE employee_id = $id 
    ORDER BY period_start DESC 
    LIMIT 6
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Employee Details</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .employee-profile {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: #6C9F28;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            font-weight: bold;
        }
        .profile-title h2 {
            margin: 0 0 5px 0;
            color: #333;
        }
        .profile-title p {
            margin: 0;
            color: #666;
            font-size: 16px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-item {
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .info-value {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .summary-card {
            padding: 20px;
            border-radius: 8px;
            color: white;
            text-align: center;
        }
        .summary-card.present { background: #4CAF50; }
        .summary-card.late { background: #FF9800; }
        .summary-card.absent { background: #F44336; }
        .summary-card.total { background: #2196F3; }
        .summary-number {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .summary-label {
            font-size: 12px;
            opacity: 0.9;
        }
        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #6C9F28;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: #5A8720;
        }
        .section-title {
            font-size: 18px;
            color: #333;
            margin: 20px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        .tasks-table, .allowance-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        .tasks-table th, .allowance-table th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-size: 13px;
            color: #666;
        }
        .tasks-table td, .allowance-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .btn-edit {
            padding: 10px 20px;
            background: #2196F3;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .btn-edit:hover {
            background: #1976D2;
        }

        .header-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .header-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            transition: all 0.2s ease;
        }

        .btn-back {
            background: #6C9F28;
            color: white;
        }

        .btn-back:hover {
            background: #5A8720;
        }

        .btn-edit-header {
            background: #2196F3;
            color: white;
        }

        .btn-edit-header:hover {
            background: #1976D2;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            height: 100%;
        }

        .action-btn {
            padding: 6px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            font-weight: normal;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 32px;
            box-sizing: border-box;
        }

        .badge-high { background: #FFEBEE; color: #F44336; }
        .badge-medium { background: #FFF3E0; color: #FF9800; }
        .badge-low { background: #E8F5E9; color: #4CAF50; }
        .badge-completed { background: #E8F5E9; color: #4CAF50; }
        .badge-pending { background: #FFEBEE; color: #F44336; }
    </style>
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
                <div class="menu-item active" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 id="page-title">Employee Details</h1>
                <div class="header-actions">
                    <a href="employees.php" class="action-btn btn-back">← Back</a>
                    <a href="employee_edit.php?id=<?php echo $id; ?>" class="action-btn btn-edit-header">✏️ Edit</a>
                </div>
            </header>

            <main class="content-area">
                <!-- Employee Profile -->
                <div class="employee-profile">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php 
                            // Get initials from full name
                            $name_parts = explode(' ', $employee_full_name);
                            $initials = '';
                            foreach ($name_parts as $part) {
                                $initials .= strtoupper(substr($part, 0, 1));
                            }
                            echo $initials;
                            ?>
                        </div>
                        <div class="profile-title">
                            <h2><?php echo $employee_full_name; ?></h2>
                            <p><?php echo $employee['position']; ?> • <?php echo ucwords(str_replace('-', ' ', $employee['department'])); ?></p>
                            <p style="color: #4CAF50; margin-top: 5px;">Status: <?php echo ucfirst($employee['status']); ?></p>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Employee ID</div>
                            <div class="info-value"><?php echo $employee['employee_id']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Biometric ID</div>
                            <div class="info-value"><?php echo $employee['biometric_id'] ?: 'Not assigned'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Contact Number</div>
                            <div class="info-value"><?php echo $employee['contact_number'] ?: 'N/A'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo $employee['email'] ?: 'N/A'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Hire Date</div>
                            <div class="info-value"><?php echo date('F d, Y', strtotime($employee['hire_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Daily Rate</div>
                            <div class="info-value">₱ <?php echo number_format($employee['daily_rate'], 2); ?></div>
                        </div>
                        <?php if ($employee['department'] == 'tanods'): ?>
                        <div class="info-item">
                            <div class="info-label">Shift</div>
                            <div class="info-value"><?php echo ucfirst($employee['shift']); ?> Shift</div>
                        </div>
                        <?php endif; ?>
                        <div class="info-item" style="grid-column: span 2;">
                            <div class="info-label">Address</div>
                            <div class="info-value"><?php echo $employee['address'] ?: 'N/A'; ?></div>
                        </div>
                    </div>

                    <!-- Attendance Summary (Last 30 Days) -->
                    <div class="section-title">📊 Attendance Summary (Last 30 Days)</div>
                    <div class="summary-cards">
                        <div class="summary-card present">
                            <div class="summary-number"><?php echo $attendance_summary['present_days'] ?: 0; ?></div>
                            <div class="summary-label">Days Present</div>
                        </div>
                        <div class="summary-card late">
                            <div class="summary-number"><?php echo $attendance_summary['late_days'] ?: 0; ?></div>
                            <div class="summary-label">Days Late</div>
                        </div>
                        <div class="summary-card absent">
                            <div class="summary-number"><?php echo $attendance_summary['absent_days'] ?: 0; ?></div>
                            <div class="summary-label">Days Absent</div>
                        </div>
                        <div class="summary-card total">
                            <div class="summary-number"><?php echo $attendance_summary['total_late_minutes'] ?: 0; ?></div>
                            <div class="summary-label">Total Late Minutes</div>
                        </div>
                    </div>

                    <!-- Recent Tasks -->
                    <div class="section-title">📋 Recent Tasks</div>
                    <?php if ($recent_tasks->num_rows > 0): ?>
                    <table class="tasks-table">
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Due Date</th>
                                <th>Priority</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($task = $recent_tasks->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['task_title']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($task['due_date'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $task['priority']; ?>">
                                        <?php echo ucfirst($task['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $task['status'] == 'completed' ? 'completed' : 'pending'; ?>">
                                        <?php echo ucfirst($task['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="text-align: center; padding: 20px; background: #f9f9f9; border-radius: 5px;">No tasks assigned yet.</p>
                    <?php endif; ?>

                    <!-- Allowance History -->
                    <div class="section-title">💰 Allowance History</div>
                    <?php if ($allowance_history->num_rows > 0): ?>
                    <table class="allowance-table">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Days Present</th>
                                <th>Days Absent</th>
                                <th>Gross Amount</th>
                                <th>Net Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($allowance = $allowance_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d', strtotime($allowance['period_start'])) . ' - ' . date('M d, Y', strtotime($allowance['period_end'])); ?></td>
                                <td><?php echo $allowance['days_present']; ?></td>
                                <td><?php echo $allowance['days_absent']; ?></td>
                                <td>₱ <?php echo number_format($allowance['gross_amount'], 2); ?></td>
                                <td>₱ <?php echo number_format($allowance['net_amount'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="text-align: center; padding: 20px; background: #f9f9f9; border-radius: 5px;">No allowance records yet.</p>
                    <?php endif; ?>
                    
                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <a href="employee_edit.php?id=<?php echo $id; ?>" class="btn-edit">✏️ Edit Employee Information</a>
                        <button onclick="deleteEmployee(<?php echo $id; ?>)" style="padding: 10px 20px; background: #F44336; color: white; border: none; border-radius: 5px; cursor: pointer;">🗑️ Delete Employee</button>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script>
    function deleteEmployee(id) {
        if (confirm('Are you sure you want to delete this employee? This action cannot be undone.')) {
            window.location.href = 'employee_delete.php?id=' + id;
        }
    }
    </script>
</body>
</html>