<?php
require_once 'config.php';
requireLogin();

// Check if SimpleXLSX is already loaded
if (!class_exists('Shuchkin\SimpleXLSX')) {
    require_once __DIR__ . '/simplexlsx/SimpleXLSX.php';
}
use Shuchkin\SimpleXLSX;

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['deli_file'])) {
    $file = $_FILES['deli_file']['tmp_name'];
    $file_name = $_FILES['deli_file']['name'];
    
    // Check if file was uploaded
    if ($_FILES['deli_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "Error uploading file. Please try again.";
    } else {
        // Parse Excel file
        if ($xlsx = SimpleXLSX::parse($file)) {
            $success_count = 0;
            $error_count = 0;
            $processed = [];
            
            // Loop through all sheets
            foreach ($xlsx->sheetNames() as $sheet_index => $sheet_name) {
                $rows = $xlsx->rows($sheet_index);
                
                // Look for Employee Attendance Table sheet
                if (strpos($sheet_name, 'Employee Attendance Table') !== false) {
                    
                    $current_employee = null;
                    $current_dept = null;
                    $reading_timecard = false;
                    
                    foreach ($rows as $row_index => $row) {
                        $row_text = implode(' ', array_filter($row));
                        
                        // Detect employee name
                        if (strpos($row_text, 'Name') !== false) {
                            for ($i = 0; $i < count($row); $i++) {
                                if (trim($row[$i] ?? '') == 'Name' && isset($row[$i + 1])) {
                                    $current_employee = trim($row[$i + 1]);
                                    break;
                                }
                            }
                            continue;
                        }
                        
                        // Detect Time Card section
                        if (strpos($row_text, 'Time Card') !== false) {
                            $reading_timecard = true;
                            continue;
                        }
                        
                        // Read timecard data
                        if ($reading_timecard && $current_employee && isset($row[0]) && preg_match('/^\d{1,2}\s+[A-Za-z]+$/', trim($row[0]))) {
                            // This is a date row like "02 Mo"
                            $date_parts = explode(' ', trim($row[0]));
                            $day = $date_parts[0];
                            
                            // Get current month/year
                            $current_year = date('Y');
                            $current_month = date('m');
                            
                            // Create date string
                            $attendance_date = $current_year . '-' . $current_month . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                            
                            // Look for time (usually in column L or later)
                            $time_out = null;
                            foreach ($row as $cell) {
                                if (is_string($cell) && preg_match('/^\d{1,2}:\d{2}$/', trim($cell))) {
                                    $time_out = trim($cell);
                                    break;
                                }
                            }
                            
                            if ($time_out) {
                                // Find employee in database
                                $name_parts = explode(' ', $current_employee);
                                $first_name = $name_parts[0] ?? '';
                                $last_name = $name_parts[1] ?? '';
                                
                                $emp_query = "SELECT id, employee_id FROM employees WHERE 
                                              (first_name LIKE '%$first_name%' AND last_name LIKE '%$last_name%')
                                              OR CONCAT(first_name, ' ', last_name) LIKE '%$current_employee%'";
                                
                                $emp_result = $conn->query($emp_query);
                                
                                if ($emp_result && $emp_result->num_rows > 0) {
                                    $emp = $emp_result->fetch_assoc();
                                    $employee_id = $emp['id'];
                                    
                                    // Determine status (late if after 8:15 AM)
                                    $time_out_ts = strtotime($time_out);
                                    $eight_am = strtotime('08:00:00');
                                    $eight_fifteen = strtotime('08:15:00');
                                    
                                    $status = 'present';
                                    $late_minutes = 0;
                                    
                                    if ($time_out_ts > $eight_fifteen) {
                                        $status = 'late';
                                        $late_minutes = round(($time_out_ts - $eight_am) / 60);
                                    }
                                    
                                    // Check if attendance already exists
                                    $check = $conn->query("SELECT id FROM attendance 
                                                          WHERE employee_id = $employee_id 
                                                          AND attendance_date = '$attendance_date'");
                                    
                                    if ($check->num_rows == 0) {
                                        $stmt = $conn->prepare("INSERT INTO attendance 
                                                               (employee_id, attendance_date, time_in, time_out, status, late_minutes) 
                                                               VALUES (?, ?, '08:00:00', ?, ?, ?)");
                                        $stmt->bind_param("isssi", $employee_id, $attendance_date, $time_out, $status, $late_minutes);
                                        
                                        if ($stmt->execute()) {
                                            $success_count++;
                                            $processed[] = $current_employee . ' - ' . $attendance_date;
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
                
                // Look for Abnormal Report sheet (for absences)
                if (strpos($sheet_name, 'Abnormal Report') !== false) {
                    foreach ($rows as $row) {
                        if (isset($row[0]) && is_numeric($row[0]) && isset($row[3])) {
                            $name = $row[1] ?? '';
                            $date_str = $row[3] ?? '';
                            $remark = $row[11] ?? '';
                            
                            if (strpos($remark, 'Absence') !== false && !empty($date_str)) {
                                // Parse date
                                $date = date('Y-m-d', strtotime($date_str));
                                
                                // Find employee
                                $emp_query = "SELECT id FROM employees WHERE 
                                              first_name LIKE '%$name%' OR last_name LIKE '%$name%'";
                                $emp_result = $conn->query($emp_query);
                                
                                if ($emp_result && $emp_result->num_rows > 0) {
                                    $emp = $emp_result->fetch_assoc();
                                    
                                    $check = $conn->query("SELECT id FROM attendance 
                                                          WHERE employee_id = {$emp['id']} 
                                                          AND attendance_date = '$date'");
                                    
                                    if ($check->num_rows == 0) {
                                        $stmt = $conn->prepare("INSERT INTO attendance 
                                                               (employee_id, attendance_date, status) 
                                                               VALUES (?, ?, 'absent')");
                                        $stmt->bind_param("is", $emp['id'], $date);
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
                addAuditLog($conn, 'Import', "Imported $success_count attendance records from Deli scanner");
                $message = "✅ Successfully imported $success_count attendance records!";
                if ($error_count > 0) {
                    $message .= " Errors: $error_count";
                }
            } else {
                $error = "No records were imported. Make sure employee names match your database.";
            }
            
        } else {
            $error = "Failed to parse Excel file. Error: " . SimpleXLSX::parseError();
        }
    }
}

// Get recent imports
$recent = $conn->query("SELECT * FROM audit_log WHERE action = 'Import' ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Import Attendance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .import-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .upload-card {
            background: white;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            border: 2px dashed #6C9F28;
        }
        
        .upload-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .file-info {
            background: #E3F2FD;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        
        .file-info ul {
            margin: 10px 0 0 20px;
            color: #333;
        }
        
        .btn-upload {
            background: #6C9F28;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .btn-upload:hover {
            background: #5A8720;
        }
        
        .btn-upload:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .file-name {
            margin-top: 15px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .success-message {
            background: #E8F5E9;
            color: #4CAF50;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error-message {
            background: #FFEBEE;
            color: #F44336;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .recent-list {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .recent-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
        }
        
        .recent-item:last-child {
            border-bottom: none;
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin: 30px 0;
        }
        
        .step {
            flex: 1;
            text-align: center;
            padding: 15px;
            background: #f9f9f9;
            margin: 0 5px;
            border-radius: 5px;
        }
        
        .step.active {
            background: #6C9F28;
            color: white;
        }
    </style>
</head>
<body>
    <div id="app-container" style="display: flex;">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-section">
                <img src="logo.png" alt="Barangay Logo" class="sidebar-logo" style="width: 60px; height: 60px; object-fit: contain;">
                <div class="logo-text">
                    Bagong Nayon, <br>
                    Baliwag City, <br>
                    Bulacan
                </div>
            </div>
            <nav class="menu">
                <div class="menu-item" onclick="location.href='dashboard.php'">📊 Dashboard</div>
                <div class="menu-item" onclick="location.href='attendance.php'">📋 Attendance</div>
                <div class="menu-item active" onclick="location.href='import_attendance.php'">📤 Import from USB</div>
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
                <h1 id="page-title">Import from Deli Scanner</h1>
                <div class="header-info">
                    <a href="attendance.php" style="padding: 8px 15px; background: #6C9F28; color: white; text-decoration: none; border-radius: 5px;">← Back to Attendance</a>
                </div>
            </header>

            <main class="content-area">
                <div class="import-container">
                    
                    <?php if ($message): ?>
                    <div class="success-message"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <!-- Steps Guide -->
                    <div class="steps">
                        <div class="step active">1. Export from Deli Scanner</div>
                        <div class="step">2. Upload Excel File</div>
                        <div class="step">3. Verify Attendance</div>
                    </div>

                    <!-- Upload Card -->
                    <div class="upload-card">
                        <div class="upload-icon">📁</div>
                        <h2>Upload Deli Scanner Export</h2>
                        <p style="color: #666; margin-bottom: 20px;">
                            Select the Excel file exported from your Deli S151 biometric scanner
                        </p>
                        
                        <form method="POST" enctype="multipart/form-data" id="uploadForm">
                            <input type="file" name="deli_file" id="fileInput" accept=".xls,.xlsx" style="display: none;" onchange="updateFileName(this)">
                            <button type="button" onclick="document.getElementById('fileInput').click()" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 5px; cursor: pointer; margin-bottom: 15px;">
                                📂 Choose File
                            </button>
                            
                            <div id="fileName" class="file-name">No file chosen</div>
                            
                            <button type="submit" class="btn-upload" id="uploadBtn" disabled>📤 Import Attendance Data</button>
                        </form>
                        
                        <div class="file-info">
                            <strong>📌 File Format:</strong>
                            <ul>
                                <li>Files exported from Deli S151 scanner (Attendance Report.xls)</li>
                                <li>System reads "Employee Attendance Table" and "Abnormal Report" sheets</li>
                                <li>Employee names must match your database</li>
                                <li>Auto-calculates late (after 8:15 AM)</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Recent Imports -->
                    <div class="recent-list">
                        <h3 style="margin-bottom: 15px; color: #333;">Recent Imports</h3>
                        <?php if ($recent && $recent->num_rows > 0): ?>
                            <?php while($log = $recent->fetch_assoc()): ?>
                            <div class="recent-item">
                                <span><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></span>
                                <span style="color: #4CAF50;"><?php echo $log['details']; ?></span>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 20px;">No imports yet</p>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Tips -->
                    <div style="margin-top: 30px; background: #FFF3E0; padding: 20px; border-radius: 10px;">
                        <h4 style="margin-bottom: 10px; color: #FF9800;">💡 Quick Tips:</h4>
                        <ul style="margin-left: 20px; color: #333;">
                            <li>Insert USB drive into Deli scanner and export "Attendance Report"</li>
                            <li>The file is usually named like "1_(March)Attendance Report.xls"</li>
                            <li>Make sure employee names in the system match the scanner</li>
                            <li>You can import multiple files - duplicate records are skipped</li>
                            <li>After import, go to Attendance page to view the data</li>
                        </ul>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
    function updateFileName(input) {
        const fileName = document.getElementById('fileName');
        const uploadBtn = document.getElementById('uploadBtn');
        
        if (input.files.length > 0) {
            fileName.textContent = '📄 Selected: ' + input.files[0].name;
            uploadBtn.disabled = false;
        } else {
            fileName.textContent = 'No file chosen';
            uploadBtn.disabled = true;
        }
    }
    
    // Show loading on submit
    document.getElementById('uploadForm').addEventListener('submit', function() {
        const btn = document.getElementById('uploadBtn');
        btn.textContent = '⏳ Importing...';
        btn.disabled = true;
    });
    </script>
</body>
</html>