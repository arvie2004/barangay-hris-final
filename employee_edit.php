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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employee_id = $conn->real_escape_string($_POST['employee_id']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $position = $conn->real_escape_string($_POST['position']);
    $department = $conn->real_escape_string($_POST['department']);
    $shift = $conn->real_escape_string($_POST['shift'] ?? 'none');
    $contact = $conn->real_escape_string($_POST['contact']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    $hire_date = $conn->real_escape_string($_POST['hire_date']);
    $daily_rate = $conn->real_escape_string($_POST['daily_rate']);
    $biometric_id = $conn->real_escape_string($_POST['biometric_id'] ?? '');
    
    // Split full name into first and last for backward compatibility
    $name_parts = explode(' ', $full_name, 2);
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
    
    // Check if employee_id already exists (but not for this employee)
    $check = $conn->query("SELECT id FROM employees WHERE employee_id = '$employee_id' AND id != $id");
    if ($check->num_rows > 0) {
        $error = "Employee ID '$employee_id' already exists! Please use a different ID.";
    } else {
        $stmt = $conn->prepare("UPDATE employees SET 
            employee_id = ?, 
            full_name = ?,
            first_name = ?, 
            last_name = ?, 
            biometric_id = ?,
            position = ?, 
            department = ?, 
            shift = ?, 
            contact_number = ?, 
            email = ?, 
            address = ?, 
            hire_date = ?, 
            daily_rate = ? 
            WHERE id = ?");
        
        $stmt->bind_param("ssssssssssssdi", 
            $employee_id, 
            $full_name,
            $first_name, 
            $last_name, 
            $biometric_id,
            $position, 
            $department, 
            $shift, 
            $contact, 
            $email, 
            $address, 
            $hire_date, 
            $daily_rate, 
            $id
        );
        
        if ($stmt->execute()) {
            addAuditLog($conn, 'Update', 'Updated employee: ' . $full_name);
            $_SESSION['success_message'] = "Employee updated successfully!";
            header('Location: employee_view.php?id=' . $id);
            exit();
        } else {
            $error = "Error updating employee: " . $conn->error;
        }
        $stmt->close();
    }
}

// Create full_name from first_name and last_name if it doesn't exist
$employee_full_name = $employee['full_name'] ?? ($employee['first_name'] . ' ' . $employee['last_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Edit Employee</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .edit-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-title {
            color: #6C9F28;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-control:focus {
            outline: none;
            border-color: #6C9F28;
        }
        .btn-save {
            background: #6C9F28;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        .btn-save:hover {
            background: #5A8720;
        }
        .btn-cancel {
            background: #f5f5f5;
            color: #333;
            padding: 12px 30px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        .btn-cancel:hover {
            background: #e8e8e8;
        }
        .error-message {
            background: #FFEBEE;
            color: #F44336;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .info-note {
            background: #E3F2FD;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
        }
        .help-text {
            color: #999;
            font-size: 12px;
            margin-top: 5px;
            display: block;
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
                <h1 id="page-title">Edit Employee</h1>
                <div class="header-info">
                    <a href="employee_view.php?id=<?php echo $id; ?>" class="back-btn" style="padding: 8px 15px; background: #6C9F28; color: white; text-decoration: none; border-radius: 5px;">← Back to View</a>
                </div>
            </header>

            <main class="content-area">
                <div class="edit-container">
                    <h2 class="form-title">Edit Employee Information</h2>
                    
                    <?php if (isset($error)): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Employee ID *</label>
                                <input type="text" name="employee_id" class="form-control" value="<?php echo htmlspecialchars($employee['employee_id']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Biometric ID <span style="color: #999; font-weight: normal;">(optional)</span></label>
                                <input type="text" name="biometric_id" class="form-control" value="<?php echo htmlspecialchars($employee['biometric_id'] ?? ''); ?>">
                                <small class="help-text">ID from Deli scanner</small>
                            </div>
                        </div>

                        <!-- FULL NAME - NEW -->
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($employee_full_name); ?>" required placeholder="e.g., Jennifer Gomez">
                            <small class="help-text">Enter exactly as it appears in biometric scanner</small>
                        </div>

                        <!-- Keep first_name and last_name as hidden for backward compatibility -->
                        <input type="hidden" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>">
                        <input type="hidden" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Position *</label>
                                <input type="text" name="position" class="form-control" value="<?php echo htmlspecialchars($employee['position']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Department *</label>
                                <select name="department" class="form-control" required onchange="toggleShiftField(this.value)">
                                    <option value="office-staff" <?php echo $employee['department'] == 'office-staff' ? 'selected' : ''; ?>>Office Staff</option>
                                    <option value="health-workers" <?php echo $employee['department'] == 'health-workers' ? 'selected' : ''; ?>>Health Workers</option>
                                    <option value="tanods" <?php echo $employee['department'] == 'tanods' ? 'selected' : ''; ?>>Tanods</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row" id="shift_field" style="<?php echo $employee['department'] == 'tanods' ? 'display: grid;' : 'display: none;'; ?>">
                            <div class="form-group">
                                <label>Shift</label>
                                <select name="shift" class="form-control">
                                    <option value="day" <?php echo $employee['shift'] == 'day' ? 'selected' : ''; ?>>Day Shift</option>
                                    <option value="night" <?php echo $employee['shift'] == 'night' ? 'selected' : ''; ?>>Night Shift</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Contact Number *</label>
                                <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($employee['contact_number']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($employee['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($employee['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Hire Date *</label>
                                <input type="date" name="hire_date" class="form-control" value="<?php echo $employee['hire_date']; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Daily Rate (₱) *</label>
                                <input type="number" name="daily_rate" step="50" class="form-control" value="<?php echo $employee['daily_rate']; ?>" required>
                            </div>
                        </div>

                        <div id="tanod_note" style="display: <?php echo $employee['department'] == 'tanods' ? 'block' : 'none'; ?>;">
                            <div class="info-note">
                                <strong>Note:</strong> Tanods use Biometric IDs (BIO-TXXX) instead of standard Employee IDs.
                            </div>
                        </div>

                        <div style="margin-top: 30px; text-align: right;">
                            <a href="employee_view.php?id=<?php echo $id; ?>" class="btn-cancel">Cancel</a>
                            <button type="submit" class="btn-save">Save Changes</button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>

    <script>
    function toggleShiftField(department) {
        const shiftField = document.getElementById('shift_field');
        const tanodNote = document.getElementById('tanod_note');
        
        if (department === 'tanods') {
            shiftField.style.display = 'grid';
            tanodNote.style.display = 'block';
        } else {
            shiftField.style.display = 'none';
            tanodNote.style.display = 'none';
        }
    }
    </script>
</body>
</html>