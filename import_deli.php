<?php
require_once 'config.php';
requireLogin();

require_once __DIR__ . '/simplexlsx/SimpleXLSX.php';

use Shuchkin\SimpleXLSX;

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['deli_file'])) {
    $file = $_FILES['deli_file']['tmp_name'];
    $file_name = $_FILES['deli_file']['name'];
    
    if ($xlsx = SimpleXLSX::parse($file)) {
        // Get all sheets
        $sheetNames = $xlsx->sheetNames();
        
        // Get rows from first sheet
        $rows = $xlsx->rows();
        
        // Or get specific sheet
        $rows = $xlsx->rowsEx(1); // second sheet
        
        print_r($rows); // See the data structure
    }

    // Load Excel file
    require_once 'simplexlsx/SimpleXLSX.php'; // You'll need to download this library
    
    if ($xlsx = SimpleXLSX::parse($file)) {
        $success_count = 0;
        $error_count = 0;
        $processed_users = [];
        
        // Loop through all sheets
        foreach ($xlsx->sheetNames() as $sheet_index => $sheet_name) {
            $rows = $xlsx->rows($sheet_index);
            
            // Look for Employee Attendance Table sheet
            if (strpos($sheet_name, 'Employee Attendance Table') !== false) {
                
                // Find where user data starts
                $current_user = null;
                $current_dept = null;
                $reading_timecard = false;
                
                foreach ($rows as $row_index => $row) {
                    $row_text = implode(' ', array_filter($row));
                    
                    // Detect new user section
                    if (strpos($row_text, 'Name') !== false && strpos($row_text, 'User ID') !== false) {
                        // Extract user info
                        for ($i = 0; $i < count($row); $i++) {
                            if (trim($row[$i] ?? '') == 'Name' && isset($row[$i + 1])) {
                                $current_user = trim($row[$i + 1]);
                            }
                            if (trim($row[$i] ?? '') == 'User ID' && isset($row[$i + 1])) {
                                $user_id = trim($row[$i + 1]);
                            }
                            if (trim($row[$i] ?? '') == 'Dept.' && isset($row[$i + 1])) {
                                $current_dept = trim($row[$i + 1]);
                            }
                        }
                        $reading_timecard = false;
                    }
                    
                    // Detect Time Card section
                    if (strpos($row_text, 'Time Card') !== false) {
                        $reading_timecard = true;
                        continue;
                    }
                    
                    // Read timecard data
                    if ($reading_timecard && $current_user && isset($row[0]) && is_numeric(trim($row[0]))) {
                        // This is a date row like "02 Mo"
                        $date_parts = explode(' ', trim($row[0]));
                        $day = $date_parts[0];
                        $day_name = $date_parts[1] ?? '';
                        
                        // Get the date for current month/year
                        $attendance_date = date('Y-m-') . str_pad($day, 2, '0', STR_PAD_LEFT);
                        
                        // Check if there's a time out (usually in column L or similar)
                        $time_out = null;
                        for ($col = 0; $col < count($row); $col++) {
                            if (!empty($row[$col]) && strpos($row[$col], ':') !== false) {
                                $time_out = $row[$col];
                                break;
                            }
                        }
                        
                        if ($time_out) {
                            // Find employee in database by name
                            $name_parts = explode(' ', $current_user);
                            $first_name = $name_parts[0] ?? '';
                            $last_name = $name_parts[1] ?? '';
                            
                            $emp_query = "SELECT id FROM employees WHERE 
                                          (first_name LIKE '%$first_name%' AND last_name LIKE '%$last_name%')
                                          OR first_name LIKE '%$current_user%' 
                                          OR last_name LIKE '%$current_user%'";
                            
                            $emp_result = $conn->query($emp_query);
                            
                            if ($emp_result && $emp_result->num_rows > 0) {
                                $emp = $emp_result->fetch_assoc();
                                $employee_id = $emp['id'];
                                
                                // Determine if this is time in or time out
                                // For Deli, usually shows only time out at end of day
                                $time_in = '08:00:00'; // Default start time
                                $status = 'present';
                                
                                // Calculate if late (after 8:15 AM)
                                $time_out_ts = strtotime($time_out);
                                $eight_fifteen = strtotime('08:15:00');
                                
                                if ($time_out_ts > $eight_fifteen) {
                                    $late_minutes = round(($time_out_ts - strtotime('08:00:00')) / 60);
                                    if ($late_minutes > 15) {
                                        $status = 'late';
                                    }
                                } else {
                                    $late_minutes = 0;
                                }
                                
                                // Insert attendance
                                $check = $conn->query("SELECT id FROM attendance 
                                                      WHERE employee_id = $employee_id 
                                                      AND attendance_date = '$attendance_date'");
                                
                                if ($check->num_rows == 0) {
                                    $stmt = $conn->prepare("INSERT INTO attendance 
                                                           (employee_id, attendance_date, time_in, time_out, status, late_minutes) 
                                                           VALUES (?, ?, ?, ?, ?, ?)");
                                    $stmt->bind_param("issssi", $employee_id, $attendance_date, $time_in, $time_out, $status, $late_minutes);
                                    
                                    if ($stmt->execute()) {
                                        $success_count++;
                                        $processed_users[$current_user] = true;
                                    } else {
                                        $error_count++;
                                    }
                                    $stmt->close();
                                }
                            }
                        }
                    }
                }
            }
            
            // Check Abnormal Report sheet for absences
            if (strpos($sheet_name, 'Abnormal Report') !== false) {
                foreach ($rows as $row) {
                    if (isset($row[0]) && is_numeric($row[0]) && isset($row[3])) {
                        // Format: User ID, Name, Department, Date, ... , Remark
                        $user_id = $row[0];
                        $name = $row[1] ?? '';
                        $date = $row[3] ?? '';
                        $remark = $row[11] ?? '';
                        
                        if (strpos($remark, 'Absence') !== false && !empty($date)) {
                            // Mark as absent
                            $emp_query = "SELECT id FROM employees WHERE 
                                          first_name LIKE '%$name%' OR last_name LIKE '%$name%'";
                            $emp_result = $conn->query($emp_query);
                            
                            if ($emp_result && $emp_result->num_rows > 0) {
                                $emp = $emp_result->fetch_assoc();
                                $employee_id = $emp['id'];
                                
                                $check = $conn->query("SELECT id FROM attendance 
                                                      WHERE employee_id = $employee_id 
                                                      AND attendance_date = '$date'");
                                
                                if ($check->num_rows == 0) {
                                    $stmt = $conn->prepare("INSERT INTO attendance 
                                                           (employee_id, attendance_date, status) 
                                                           VALUES (?, ?, 'absent')");
                                    $stmt->bind_param("is", $employee_id, $date);
                                    $stmt->execute();
                                    $stmt->close();
                                    $success_count++;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        if ($success_count > 0) {
            addAuditLog($conn, 'Import', "Imported $success_count attendance records from Deli S151");
            $message = "Successfully imported $success_count attendance records!";
            if ($error_count > 0) {
                $message .= " Errors: $error_count";
            }
        } else {
            $error = "No records imported. Make sure employee names match your database.";
        }
        
    } else {
        $error = "Failed to parse Excel file. Error: " . SimpleXLSX::parseError();
    }
}

// Get employees without biometric mapping
$unmapped = $conn->query("
    SELECT e.* FROM employees e 
    LEFT JOIN employee_biometric b ON e.id = b.employee_id 
    WHERE b.id IS NULL
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import from Deli S151</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .import-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .file-info {
            background: #E3F2FD;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .btn-import {
            background: #6C9F28;
            color: white;
            padding: 15px 30px;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-import:hover {
            background: #5A8720;
        }
    </style>
</head>
<body>
    <div id="app-container" style="display: flex;">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-section">
                <img src="images/logo.png" alt="Barangay Bagong Nayon Logo" class="sidebar-logo">
                <div class="logo-text">Bagong Nayon, Baliwag City</div>
            </div>
            <nav class="menu">
                <div class="menu-item" onclick="location.href='dashboard.php'">📊 Dashboard</div>
                <div class="menu-item" onclick="location.href='attendance.php'">📋 Attendance</div>
                <div class="menu-item" onclick="location.href='tasks.php'">📅 Work Schedules</div>
                <div class="menu-item" onclick="location.href='allowance.php'">💰 Allowance</div>
                <div class="organization-header">ORGANIZATION</div>
                <div class="menu-item" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item active" onclick="location.href='import_deli.php'">📤 Import Biometric</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1>Import from Deli S151</h1>
            </header>

            <main class="content-area">
                <div class="import-container">
                    <?php if ($message): ?>
                        <div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div style="background: #FFEBEE; color: #F44336; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="file-info">
                        <h3>📁 Deli S151 Export Files</h3>
                        <p>Your machine exports these files:</p>
                        <ul>
                            <li><strong>1_(Month)Attendance Report.xls</strong> - Main attendance data</li>
                            <li><strong>1_(Month)Abnormal Report.xls</strong> - Absences and issues</li>
                            <li><strong>1_(Month)Employee Attendance Record.xls</strong> - Basic scan records</li>
                        </ul>
                        <p><strong>Upload any of these files</strong> - The system will automatically extract attendance data.</p>
                    </div>

                    <form method="POST" enctype="multipart/form-data" style="text-align: center;">
                        <div style="border: 2px dashed #6C9F28; padding: 40px; border-radius: 10px; margin-bottom: 20px;">
                            <div style="font-size: 48px; margin-bottom: 10px;">📤</div>
                            <h3>Drag and drop or click to upload</h3>
                            <input type="file" name="deli_file" accept=".xls,.xlsx" required style="margin: 20px 0;">
                            <br>
                            <button type="submit" class="btn-import">Import Attendance Data</button>
                        </div>
                    </form>

                    <div style="margin-top: 30px;">
                        <h3>📋 Employee Biometric Mapping</h3>
                        <p>Make sure employee names in the system match the biometric machine:</p>
                        
                        <?php if ($unmapped->num_rows > 0): ?>
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Position</th>
                                    <th>Biometric ID</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($emp = $unmapped->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $emp['first_name'] . ' ' . $emp['last_name']; ?></td>
                                    <td><?php echo $emp['position']; ?></td>
                                    <td>
                                        <input type="text" id="bio_<?php echo $emp['id']; ?>" 
                                               value="<?php echo $emp['employee_id']; ?>" 
                                               style="width: 100px;">
                                    </td>
                                    <td>
                                        <button onclick="saveBiometric(<?php echo $emp['id']; ?>)" 
                                                class="action-link">Save</button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p style="color: #4CAF50;">✓ All employees have biometric mapping</p>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: 30px; background: #FFF3E0; padding: 20px; border-radius: 5px;">
                        <h4>📌 Import Tips:</h4>
                        <ul>
                            <li>Export files directly from your Deli S151 machine via USB</li>
                            <li>The system reads the "Employee Attendance Table" sheet automatically</li>
                            <li>Employee names must match exactly (case-insensitive)</li>
                            <li>Absences from Abnormal Report are also imported</li>
                            <li>Duplicate records are skipped automatically</li>
                        </ul>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
    function saveBiometric(empId) {
        const bioId = document.getElementById('bio_' + empId).value;
        
        fetch('save_biometric.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'employee_id=' + empId + '&biometric_id=' + encodeURIComponent(bioId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Biometric ID saved!');
                location.reload();
            }
        });
    }
    </script>
</body>
</html>