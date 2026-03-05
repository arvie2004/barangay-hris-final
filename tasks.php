<?php
require_once 'config.php';
requireLogin();

// Handle task assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_task'])) {
    $employee_id = (int)$_POST['employee_id'];
    $task_title = $conn->real_escape_string($_POST['task_title']);
    $task_description = $conn->real_escape_string($_POST['task_description']);
    $due_date = $conn->real_escape_string($_POST['due_date']);
    $priority = $conn->real_escape_string($_POST['priority']);
    
    $stmt = $conn->prepare("INSERT INTO tasks (task_title, task_description, assigned_to, assigned_by, due_date, priority) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiiss", $task_title, $task_description, $employee_id, $_SESSION['user_id'], $due_date, $priority);
    
    if ($stmt->execute()) {
        addAuditLog($conn, 'Assign', 'Assigned task to employee ID: ' . $employee_id);
        $success = "Task assigned successfully!";
    } else {
        $error = "Error assigning task: " . $conn->error;
    }
    $stmt->close();
}

// Get all active employees for dropdown
$employees = $conn->query("SELECT id, employee_id, first_name, last_name, position FROM employees WHERE status = 'active' ORDER BY last_name");

// Get today's tasks
$today_tasks = $conn->query("
    SELECT t.*, e.first_name, e.last_name, e.position, e.employee_id
    FROM tasks t
    JOIN employees e ON t.assigned_to = e.id
    WHERE t.due_date >= CURDATE() 
    AND t.status != 'completed'
    ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END, due_date
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Work Schedules</title>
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
                <div class="menu-item active" onclick="location.href='tasks.php'">📅 Work Schedules</div>
                <div class="menu-item" onclick="location.href='allowance.php'">💰 Allowance</div>
                <div class="organization-header">ORGANIZATION</div>
                <div class="menu-item" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 id="page-title">Work Schedules & Tasks</h1>
                <div class="header-info">
                    <button onclick="openAssignTaskModal()" style="padding: 8px 15px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">+ Assign Task</button>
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

                <div class="work-schedules-container">
                    <!-- Calendar Side -->
                    <div class="schedule-calendar-container">
                        <h3>Calendar</h3>
                        <div class="schedule-calendar-box">
                            <div class="calendar-header-work"><?php echo date('F Y'); ?></div>
                            <div class="calendar-grid-work">
                                <div class="day-label-work">SUN</div><div class="day-label-work">MON</div><div class="day-label-work">TUE</div><div class="day-label-work">WED</div><div class="day-label-work">THU</div><div class="day-label-work">FRI</div><div class="day-label-work">SAT</div>
                                <?php
                                $first_day = date('w', strtotime(date('Y-m-01')));
                                $days_in_month = date('t');
                                
                                // Empty cells before first day
                                for ($i = 0; $i < $first_day; $i++) {
                                    echo '<div></div>';
                                }
                                
                                // Days of month
                                for ($day = 1; $day <= $days_in_month; $day++) {
                                    $is_today = ($day == date('j')) ? 'active-day' : '';
                                    echo "<div class='date-number-work $is_today'>$day</div>";
                                }
                                ?>
                            </div>
                        </div>
                        
                        <button class="action-btn pdf-btn" onclick="window.print()">🖨️ Print Tasks</button>
                    </div>

                    <!-- Tasks Section -->
                    <div class="tasks-section">
                        <h3 class="tasks-title">Pending Tasks</h3>
                        
                        <?php if ($today_tasks->num_rows > 0): ?>
                            <div class="tasks-grid">
                                <?php while($task = $today_tasks->fetch_assoc()): 
                                    $card_color = '';
                                    if ($task['priority'] == 'high') $card_color = 'card-red';
                                    elseif ($task['priority'] == 'medium') $card_color = 'card-orange';
                                    else $card_color = 'card-green';
                                ?>
                                <div class="task-card <?php echo $card_color; ?>">
                                    <p class="employee-info">Employee: <b><?php echo $task['first_name'] . ' ' . $task['last_name']; ?></b></p>
                                    <p class="employee-info">Position: <?php echo $task['position']; ?></p>
                                    <p class="employee-info">ID: <?php echo $task['employee_id']; ?></p>
                                    <p class="task-header">Task:</p>
                                    <p style="margin-bottom: 10px;"><?php echo $task['task_title']; ?></p>
                                    <?php if ($task['task_description']): ?>
                                    <p style="font-size: 13px; opacity: 0.9;"><?php echo $task['task_description']; ?></p>
                                    <?php endif; ?>
                                    <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-size: 12px;">Due: <?php echo date('M d', strtotime($task['due_date'])); ?></span>
                                        <button onclick="markTaskComplete(<?php echo $task['id']; ?>)" style="background: rgba(255,255,255,0.3); border: none; color: white; padding: 5px 10px; border-radius: 3px; cursor: pointer;">✓ Mark Done</button>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="background: white; padding: 50px; text-align: center; border-radius: 10px;">
                                <div style="font-size: 48px; margin-bottom: 20px;">📋</div>
                                <h3 style="color: #666;">No Pending Tasks</h3>
                                <p style="color: #999;">All tasks are completed! Click "Assign Task" to create new ones.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Assign Task Modal -->
    <div id="assignTaskModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; width: 90%; max-width: 500px;">
            <div style="padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <h3 style="margin: 0;">Assign New Task</h3>
                <button onclick="closeAssignTaskModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="assign_task" value="1">
                <div style="padding: 20px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Select Employee:</label>
                        <select name="employee_id" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <option value="">-- Choose Employee --</option>
                            <?php while($emp = $employees->fetch_assoc()): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo $emp['first_name'] . ' ' . $emp['last_name'] . ' - ' . $emp['position']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Task Title:</label>
                        <input type="text" name="task_title" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Description:</label>
                        <textarea name="task_description" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Due Date:</label>
                            <input type="date" name="due_date" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Priority:</label>
                            <select name="priority" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                                <option value="high">High</option>
                                <option value="medium" selected>Medium</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div style="padding: 15px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeAssignTaskModal()" style="padding: 10px 20px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 5px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 10px 20px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">Assign Task</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openAssignTaskModal() {
        document.getElementById('assignTaskModal').style.display = 'flex';
    }

    function closeAssignTaskModal() {
        document.getElementById('assignTaskModal').style.display = 'none';
    }

    function markTaskComplete(id) {
        if (confirm('Mark this task as completed?')) {
            window.location.href = 'task_complete.php?id=' + id;
        }
    }
    </script>
</body>
</html>