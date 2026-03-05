<?php
require_once 'config.php';
requireLogin();

// Get pending admin tasks
$admin_tasks = $conn->query("SELECT * FROM admin_tasks WHERE status='pending' ORDER BY 
    CASE priority 
        WHEN 'high' THEN 1 
        WHEN 'medium' THEN 2 
        WHEN 'low' THEN 3 
    END, created_at DESC");

// Get today's schedules/tasks for employees
$today_schedules = $conn->query("
    SELECT t.*, e.first_name, e.last_name, e.position 
    FROM tasks t
    JOIN employees e ON t.assigned_to = e.id
    WHERE t.due_date = CURDATE() 
    AND t.status != 'completed'
    ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* TODO LIST STYLES - SIMPLIFIED */
        .todo-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }
        
        .todo-checkbox {
            margin-right: 15px;
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .todo-title {
            flex-grow: 1;
            font-size: 14px;
        }
        
        /* When checkbox is CHECKED - fade the text */
        .todo-checkbox:checked + .todo-title {
            opacity: 0.6;
            text-decoration: line-through;
            color: #999;
        }
        
        .todo-priority {
            margin-right: 15px;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 3px;
        }
        
        .priority-high {
            background: #FFEBEE;
            color: #F44336;
        }
        
        .priority-medium {
            background: #FFF3E0;
            color: #FF9800;
        }
        
        .priority-low {
            background: #E8F5E9;
            color: #4CAF50;
        }
        
        .delete-todo {
            background: none;
            border: none;
            color: #F44336;
            font-size: 18px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 3px;
            display: none; /* Hidden by default */
        }
        
        /* Show delete button ONLY when checkbox is CHECKED */
        .todo-checkbox:checked ~ .delete-todo {
            display: inline-block !important;
        }
        
        .delete-todo:hover {
            background: #FFEBEE;
            transform: scale(1.1);
        }
        
        .work-schedule-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .schedule-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .schedule-item:last-child {
            border-bottom: none;
        }
        
        .schedule-employee {
            font-weight: bold;
            color: #6C9F28;
            width: 150px;
        }
        
        .schedule-task {
            flex-grow: 1;
            color: #333;
        }
        
        .schedule-time {
            color: #999;
            font-size: 12px;
        }
        
        .no-schedule {
            text-align: center;
            padding: 30px;
            color: #999;
        }
        
        .greeting {
            font-size: 36px;
            color: #6C9F28;
            margin-bottom: 30px;
        }

        /* Calendar - Compact Version */
        .calendar-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 280px; /* Limits width */
            margin: 0 auto; /* Centers it */
        }

        .calendar-header {
            font-weight: bold;
            margin-bottom: 10px;
            color: #6C9F28;
            text-align: center;
            font-size: 16px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 2px;
            text-align: center;
            margin-bottom: 10px;
        }

        .day-label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
            padding: 5px 0;
        }

        .date-number {
            padding: 5px 0;
            font-size: 13px;
            color: #333;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }

        .date-number.highlight {
            background-color: #6C9F28;
            color: white;
            font-weight: bold;
        }

        .date-number.empty {
            color: #ccc;
        }

        .date-number:not(.empty):hover {
            background-color: #f0f0f0;
            cursor: pointer;
        }

        .calendar-footer {
            text-align: center;
            font-size: 11px;
            color: #999;
            padding-top: 8px;
            border-top: 1px solid #f0f0f0;
            margin-top: 5px;
        }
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
                <div class="menu-item active" onclick="location.href='dashboard.php'">📊 Dashboard</div>
                <div class="menu-item" onclick="location.href='attendance.php'">📋 Attendance</div>
                <div class="menu-item" onclick="location.href='tasks.php'">📅 Work Schedules</div>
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
                <h1 id="page-title">Dashboard</h1>
                <div class="header-info">
                    Welcome, Admin!
                </div>
            </header>

            <main class="content-area">
                <section id="dashboard" class="page-content active">
                    <div class="greeting">
                        <b>Hello, Admin!</b> 👋
                    </div>

                    <div class="dashboard-grid">
                        <!-- Left Column - Admin To-Do List -->
                        <div style="grid-column: 1 / span 2;">
                            <!-- Admin To-Do List -->
                            <div class="dashboard-card" style="margin-bottom: 20px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                    <strong style="font-size: 18px;">✅ Admin To-Do List</strong>
                                    <button onclick="openAddTaskModal()" style="padding: 5px 15px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">+ Add Task</button>
                                </div>
                                <div id="admin-todo-list">
                                    <?php if ($admin_tasks && $admin_tasks->num_rows > 0): ?>
                                        <?php while($task = $admin_tasks->fetch_assoc()): ?>
                                        <div class="todo-item" id="todo-<?php echo $task['id']; ?>">
                                            <input type="checkbox" class="todo-checkbox" onchange="handleCheckboxChange(this, <?php echo $task['id']; ?>)">
                                            <span class="todo-title"><?php echo htmlspecialchars($task['task_title']); ?></span>
                                            <span class="todo-priority priority-<?php echo $task['priority']; ?>">
                                                <?php echo ucfirst($task['priority']); ?>
                                            </span>
                                            <button class="delete-todo" onclick="deleteTask(<?php echo $task['id']; ?>)" title="Delete task">🗑️</button>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <div style="text-align: center; padding: 30px; color: #999;">No pending tasks. Great job! 🎉</div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Work Schedules Box -->
                            <div class="work-schedule-box">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                    <strong style="font-size: 18px;">📅 Today's Work Schedules</strong>
                                    <span style="color: #666; font-size: 14px;"><?php echo date('F j, Y'); ?></span>
                                </div>
                                
                                <?php if ($today_schedules && $today_schedules->num_rows > 0): ?>
                                    <?php while($schedule = $today_schedules->fetch_assoc()): ?>
                                    <div class="schedule-item">
                                        <div class="schedule-employee">
                                            <?php echo $schedule['first_name'] . ' ' . $schedule['last_name']; ?>
                                        </div>
                                        <div class="schedule-task">
                                            <?php echo htmlspecialchars($schedule['task_title']); ?>
                                        </div>
                                        <div class="schedule-time">
                                            <?php echo $schedule['position']; ?>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="no-schedule">
                                        <span style="font-size: 40px; display: block; margin-bottom: 10px;">📋</span>
                                        No schedules for today
                                    </div>
                                <?php endif; ?>
                                
                                <div style="margin-top: 15px; text-align: right;">
                                    <a href="tasks.php" style="color: #6C9F28; text-decoration: none; font-size: 13px;">View All Schedules →</a>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column - Calendar and Quick Actions -->
                            <div class="dashboard-card calendar-card">
                            <div style="grid-column: 3 / span 1; display: flex; flex-direction: column; gap: 15px;">
                                <div class="calendar-header"><?php echo date('F Y'); ?></div>
                                <div class="calendar-grid">
                                    <div class="day-label">SUN</div>
                                    <div class="day-label">MON</div>
                                    <div class="day-label">TUE</div>
                                    <div class="day-label">WED</div>
                                    <div class="day-label">THU</div>
                                    <div class="day-label">FRI</div>
                                    <div class="day-label">SAT</div>
                                    
                                    <?php
                                    // Get current month details
                                    $today = date('j'); // Current day of month (1-31)
                                    $current_month = date('n'); // Current month (1-12)
                                    $current_year = date('Y'); // Current year
                                    
                                    // First day of month (0 = Sunday, 1 = Monday, etc.)
                                    $first_day = date('w', strtotime("$current_year-$current_month-01"));
                                    
                                    // Total days in month
                                    $days_in_month = date('t');
                                    
                                    // Print empty cells for days before the 1st
                                    for ($i = 0; $i < $first_day; $i++) {
                                        echo '<div class="date-number empty"></div>';
                                    }
                                    
                                    // Print the days of the month
                                    for ($day = 1; $day <= $days_in_month; $day++) {
                                        $highlight_class = ($day == $today) ? 'highlight' : '';
                                        echo "<div class='date-number $highlight_class'>$day</div>";
                                    }
                                    ?>
                                </div>
                                <div class="calendar-footer">
                                    Today: <?php echo date('F j, Y'); ?>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="dashboard-card">
                                <strong>Quick Actions</strong>
                                <ul class="dashboard-list" style="list-style: none; padding: 0;">
                                    <li style="margin: 10px 0;">
                                        <button onclick="location.href='attendance.php'" style="width: 100%; padding: 10px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;">
                                            📋 View Attendance
                                        </button>
                                    </li>
                                    <li style="margin: 10px 0;">
                                        <button onclick="location.href='allowance.php'" style="width: 100%; padding: 10px; background: #FF9800; color: white; border: none; border-radius: 5px; cursor: pointer;">
                                            💰 Manage Allowance
                                        </button>
                                    </li>
                                    <li style="margin: 10px 0;">
                                        <button onclick="location.href='employees.php'" style="width: 100%; padding: 10px; background: #2196F3; color: white; border: none; border-radius: 5px; cursor: pointer;">
                                            👥 Employee Directory
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            <!-- Recent Activity -->
                            <div class="dashboard-card" style="margin-top: 20px;">
                                <strong>Recent Activity</strong>
                                <?php
                                $recent_logs = $conn->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 5");
                                if ($recent_logs && $recent_logs->num_rows > 0):
                                ?>
                                <ul class="dashboard-list" style="list-style: none; padding: 0;">
                                    <?php while($log = $recent_logs->fetch_assoc()): ?>
                                    <li style="padding: 8px 0; border-bottom: 1px solid #eee; font-size: 12px;">
                                        <?php echo date('h:i A', strtotime($log['created_at'])); ?> - <?php echo $log['action']; ?>
                                    </li>
                                    <?php endwhile; ?>
                                </ul>
                                <?php else: ?>
                                <p style="color: #999; text-align: center; padding: 20px;">No recent activity</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Add Task Modal -->
    <div id="taskModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; width: 90%; max-width: 500px;">
            <div style="padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <h3 style="margin: 0;">Add New Task</h3>
                <button onclick="closeTaskModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form id="taskForm" onsubmit="saveTask(event)">
                <div style="padding: 20px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Task Title:</label>
                        <input type="text" name="title" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Priority:</label>
                        <select name="priority" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <option value="high">High</option>
                            <option value="medium" selected>Medium</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                </div>
                <div style="padding: 15px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeTaskModal()" style="padding: 10px 20px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 5px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 10px 20px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">Save Task</button>
                </div>
            </form>
        </div>
    </div>

    <script>

    // Handle checkbox change - update server WITHOUT reloading
    function handleCheckboxChange(checkbox, taskId) {
        console.log('=== CHECKBOX CLICKED ===');
        console.log('Task ID:', taskId);
        console.log('Checked state:', checkbox.checked);
        
        // Don't do anything if we're already processing
        if (checkbox.disabled) {
            console.log('Checkbox is disabled, ignoring');
            return;
        }
        
        // Disable checkbox to prevent double-clicking
        checkbox.disabled = true;
        console.log('Checkbox disabled');
        
        const status = checkbox.checked ? 'completed' : 'pending';
        console.log('Sending status to server:', status);
        
        // Show loading indicator on the checkbox
        checkbox.style.opacity = '0.5';
        
        const formData = 'id=' + taskId + '&status=' + status;
        console.log('Form data:', formData);
        
        fetch('update_task.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            return response.text().then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Failed to parse JSON:', e);
                    throw new Error('Invalid JSON response: ' + text);
                }
            });
        })
        .then(data => {
            console.log('Parsed response data:', data);
            
            // Re-enable checkbox
            checkbox.disabled = false;
            checkbox.style.opacity = '1';
            console.log('Checkbox re-enabled');
            
            if (data.success) {
                console.log('✅ Task updated successfully!');
                // Keep the checkbox as is
            } else {
                console.error('❌ Server returned error:', data.error);
                alert('Error updating task: ' + (data.error || 'Unknown error'));
                checkbox.checked = !checkbox.checked; // Revert if failed
                console.log('Checkbox reverted to:', checkbox.checked);
            }
        })
        .catch(error => {
            console.error('❌ Fetch error:', error);
            checkbox.disabled = false;
            checkbox.style.opacity = '1';
            alert('Error updating task: ' + error.message);
            checkbox.checked = !checkbox.checked; // Revert on error
            console.log('Checkbox reverted to:', checkbox.checked);
        });
    }

    // Delete task
    function deleteTask(taskId) {
        if (confirm('Delete this task?')) {
            const todoItem = document.getElementById('todo-' + taskId);
            
            fetch('delete_task.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + taskId
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    // Fade out and remove
                    todoItem.style.transition = 'opacity 0.3s ease';
                    todoItem.style.opacity = '0';
                    setTimeout(() => {
                        todoItem.remove();
                        
                        // Check if no more tasks
                        const todoList = document.getElementById('admin-todo-list');
                        if (todoList.children.length === 0) {
                            todoList.innerHTML = '<div style="text-align: center; padding: 30px; color: #999;">No pending tasks. Great job! 🎉</div>';
                        }
                    }, 300);
                } else {
                    alert('Error deleting task');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting task');
            });
        }
    }

    // Modal functions
    function openAddTaskModal() {
        document.getElementById('taskModal').style.display = 'flex';
    }

    function closeTaskModal() {
        document.getElementById('taskModal').style.display = 'none';
    }

    function saveTask(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        
        fetch('save_task.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert('Error saving task');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving task');
        });
    }
    </script>
</body>
</html>