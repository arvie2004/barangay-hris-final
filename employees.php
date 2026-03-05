<?php
require_once 'config.php';
requireLogin();

// Handle employee addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $employee_id = $conn->real_escape_string($_POST['employee_id']);
        
        // Check if employee_id already exists
        $check = $conn->query("SELECT id FROM employees WHERE employee_id = '$employee_id'");
        if ($check->num_rows > 0) {
            $_SESSION['error_message'] = "Employee ID '$employee_id' already exists! Please use a different ID.";
            header('Location: employees.php');
            exit();
        }
        
        // Get form data
        $full_name = $conn->real_escape_string($_POST['full_name']);
        $position = $conn->real_escape_string($_POST['position']);
        $department = $conn->real_escape_string($_POST['department']);
        $shift = $conn->real_escape_string($_POST['shift'] ?? 'none');
        $contact = $conn->real_escape_string($_POST['contact']);
        $email = $conn->real_escape_string($_POST['email']);
        $address = $conn->real_escape_string($_POST['address']);
        $hire_date = $conn->real_escape_string($_POST['hire_date']);
        $daily_rate = $conn->real_escape_string($_POST['daily_rate']);
        
        // Split full name into first and last for backward compatibility
        $name_parts = explode(' ', $full_name, 2);
        $first_name = $name_parts[0];
        $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        
        $stmt = $conn->prepare("INSERT INTO employees 
            (employee_id, full_name, first_name, last_name, position, department, shift, 
             contact_number, email, address, hire_date, daily_rate) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssssd", 
            $employee_id, $full_name, $first_name, $last_name, 
            $position, $department, $shift, $contact, $email, $address, 
            $hire_date, $daily_rate
        );
        
        if ($stmt->execute()) {
            addAuditLog($conn, 'Create', 'Added new employee: ' . $full_name);
            $_SESSION['success_message'] = "Employee added successfully!";
        } else {
            $_SESSION['error_message'] = "Error adding employee: " . $conn->error;
        }
        $stmt->close();
        
        header('Location: employees.php');
        exit();
    }
}

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'office-staff';

// Get employees by department
$office_staff = $conn->query("SELECT * FROM employees WHERE department = 'office-staff' AND status = 'active' ORDER BY last_name");
$health_workers = $conn->query("SELECT * FROM employees WHERE department = 'health-workers' AND status = 'active' ORDER BY last_name");
$tanods = $conn->query("SELECT * FROM employees WHERE department = 'tanods' AND status = 'active' ORDER BY last_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Employees</title>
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
                <div class="menu-item active" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 id="page-title">Employee Directory</h1>
                <div class="header-info">
                    <button onclick="openAddEmployeeModal()" style="padding: 8px 15px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">+ Add Employee</button>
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

                <!-- Tabs -->
                <div class="employee-tabs">
                    <button class="tab-btn <?php echo $active_tab == 'office-staff' ? 'active' : ''; ?>" onclick="switchTab('office-staff')">Office Staff</button>
                    <button class="tab-btn <?php echo $active_tab == 'health-workers' ? 'active' : ''; ?>" onclick="switchTab('health-workers')">Health Workers</button>
                    <button class="tab-btn <?php echo $active_tab == 'tanods' ? 'active' : ''; ?>" onclick="switchTab('tanods')">Tanods</button>
                </div>

                <!-- Office Staff Tab -->
                <div id="office-staff-tab" class="tab-content <?php echo $active_tab == 'office-staff' ? 'active' : ''; ?>">
                    <div class="employee-table-container">
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Employee ID</th>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Contact</th>
                                    <th>Daily Rate</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($office_staff->num_rows > 0): ?>
                                    <?php while($emp = $office_staff->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $emp['employee_id']; ?></td>
                                        <td><?php echo $emp['full_name'] ?? ($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                                        <td><?php echo $emp['position']; ?></td>
                                        <td><?php echo $emp['contact_number']; ?></td>
                                        <td>₱ <?php echo number_format($emp['daily_rate'], 2); ?></td>
                                        <td>
                                            <button class="action-link" onclick="viewEmployee(<?php echo $emp['id']; ?>)">View</button>
                                            <button class="action-link" style="color: #2196F3;" onclick="location.href='employee_edit.php?id=<?php echo $emp['id']; ?>'">Edit</button>
                                            <button class="action-link delete-btn" onclick="deleteEmployee(<?php echo $emp['id']; ?>)">Delete</button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 30px;">No office staff records</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Health Workers Tab -->
                <div id="health-workers-tab" class="tab-content <?php echo $active_tab == 'health-workers' ? 'active' : ''; ?>">
                    <div class="employee-table-container">
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Employee ID</th>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Contact</th>
                                    <th>Daily Rate</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($health_workers->num_rows > 0): ?>
                                    <?php while($emp = $health_workers->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $emp['employee_id']; ?></td>
                                        <td><?php echo $emp['full_name'] ?? ($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                                        <td><?php echo $emp['position']; ?></td>
                                        <td><?php echo $emp['contact_number']; ?></td>
                                        <td>₱ <?php echo number_format($emp['daily_rate'], 2); ?></td>
                                        <td>
                                            <button class="action-link" onclick="viewEmployee(<?php echo $emp['id']; ?>)">View</button>
                                                                                        <button class="action-link" style="color: #2196F3;" onclick="location.href='employee_edit.php?id=<?php echo $emp['id']; ?>'">Edit</button>
                                            <button class="action-link delete-btn" onclick="deleteEmployee(<?php echo $emp['id']; ?>)">Delete</button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 30px;">No health workers records</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tanods Tab -->
                <div id="tanods-tab" class="tab-content <?php echo $active_tab == 'tanods' ? 'active' : ''; ?>">
                    <div class="info-banner">
                        <strong>Note:</strong> Tanods use biometric identification system. No standard employee IDs are assigned.
                    </div>
                    <div class="employee-table-container">
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Biometric ID</th>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Shift</th>
                                    <th>Contact</th>
                                    <th>Daily Rate</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($tanods->num_rows > 0): ?>
                                    <?php while($emp = $tanods->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $emp['employee_id']; ?></td>
                                        <td><?php echo $emp['full_name'] ?? ($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                                        <td><?php echo $emp['position']; ?></td>
                                        <td><?php echo ucfirst($emp['shift']); ?> Shift</td>
                                        <td><?php echo $emp['contact_number']; ?></td>
                                        <td>₱ <?php echo number_format($emp['daily_rate'], 2); ?></td>
                                        <td>
                                            <button class="action-link" onclick="viewEmployee(<?php echo $emp['id']; ?>)">View</button>
                                                                                        <button class="action-link" style="color: #2196F3;" onclick="location.href='employee_edit.php?id=<?php echo $emp['id']; ?>'">Edit</button>
                                            <button class="action-link delete-btn" onclick="deleteEmployee(<?php echo $emp['id']; ?>)">Delete</button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 30px;">No tanods records</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Add Employee Modal -->
    <div id="addEmployeeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
            <div style="padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <h3 style="margin: 0;">Add New Employee</h3>
                <button onclick="closeAddEmployeeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" onsubmit="return validateEmployeeForm()">
                <input type="hidden" name="action" value="add">
                <div style="padding: 20px;">
                    <!-- Employee ID and Department -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Employee ID *</label>
                            <input type="text" name="employee_id" id="emp_id" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Department *</label>
                            <select name="department" id="emp_dept" required onchange="toggleShiftField()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                <option value="office-staff">Office Staff</option>
                                <option value="health-workers">Health Workers</option>
                                <option value="tanods">Tanods</option>
                            </select>
                        </div>
                    </div>

                    <!-- FULL NAME - Simplified -->
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Full Name *</label>
                        <input type="text" name="full_name" id="emp_full_name" required placeholder="e.g., Jennifer Gomez" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        <small style="color: #999;">Enter full name exactly as it appears in the biometric scanner</small>
                    </div>

                    <!-- Position and Shift -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Position *</label>
                            <input type="text" name="position" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div id="shift_field" style="display: none;">
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Shift</label>
                            <select name="shift" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                <option value="day">Day Shift</option>
                                <option value="night">Night Shift</option>
                            </select>
                        </div>
                    </div>

                    <!-- Contact and Email -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Contact Number *</label>
                            <input type="text" name="contact" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Email</label>
                            <input type="email" name="email" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>

                    <!-- Address -->
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Address</label>
                        <textarea name="address" rows="2" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                    </div>

                    <!-- Hire Date and Daily Rate -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Hire Date *</label>
                            <input type="date" name="hire_date" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Daily Rate (₱) *</label>
                            <input type="number" name="daily_rate" step="50" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>

                    <!-- Tanod Note -->
                    <div id="tanod_note" style="display: none; background: #E3F2FD; padding: 15px; border-radius: 5px; margin-top: 15px;">
                        <strong>Note:</strong> Tanods will use their Biometric ID (BIO-TXXX) as Employee ID.
                    </div>
                </div>
                <div style="padding: 15px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeAddEmployeeModal()" style="padding: 10px 20px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 5px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 10px 20px; background: #6C9F28; color: white; border: none; border-radius: 5px; cursor: pointer;">Save Employee</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function switchTab(tab) {
        window.location.href = 'employees.php?tab=' + tab;
    }

    function openAddEmployeeModal() {
        document.getElementById('addEmployeeModal').style.display = 'flex';
    }

    function closeAddEmployeeModal() {
        document.getElementById('addEmployeeModal').style.display = 'none';
    }

    function toggleShiftField() {
        const dept = document.getElementById('emp_dept').value;
        const shiftField = document.getElementById('shift_field');
        const tanodNote = document.getElementById('tanod_note');
        const empId = document.getElementById('emp_id');
        
        if (dept === 'tanods') {
            shiftField.style.display = 'block';
            tanodNote.style.display = 'block';
            if (!empId.value.startsWith('BIO-T')) {
                empId.value = 'BIO-T';
            }
        } else {
            shiftField.style.display = 'none';
            tanodNote.style.display = 'none';
            if (dept === 'office-staff') {
                empId.value = 'EMP-';
            } else if (dept === 'health-workers') {
                empId.value = 'HW-';
            }
        }
    }

    function validateEmployeeForm() {
        const dept = document.getElementById('emp_dept').value;
        const empId = document.getElementById('emp_id').value;
        
        if (dept === 'tanods' && !empId.startsWith('BIO-T')) {
            alert('Tanod Employee ID must start with BIO-T');
            return false;
        }
        if (dept === 'office-staff' && !empId.startsWith('EMP-')) {
            alert('Office Staff Employee ID must start with EMP-');
            return false;
        }
        if (dept === 'health-workers' && !empId.startsWith('HW-')) {
            alert('Health Worker Employee ID must start with HW-');
            return false;
        }
        return true;
    }

    function viewEmployee(id) {
        window.location.href = 'employee_view.php?id=' + id;
    }

    function deleteEmployee(id) {
        if (confirm('Are you sure you want to delete this employee?')) {
            window.location.href = 'employee_delete.php?id=' + id;
        }
    }
    </script>
</body>
</html>