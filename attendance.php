<?php
require_once 'config.php';
requireLogin();

// Include simple parser instead of SimpleXLSX
require_once 'simple_excel_parser.php';

// Show success message after export
if (isset($_GET['exported']) && $_GET['exported'] == 'success') {
    $export_message = '<div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <span>✅ Report exported successfully! You can find it in your downloads folder.</span>
            <span style="font-size: 20px;">✨</span>
          </div>';
}

// Handle Excel file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['attendance_excel'])) {
    $file = $_FILES['attendance_excel']['tmp_name'];
    $file_name = $_FILES['attendance_excel']['name'];
    
    $success_count = 0;
    $error_count = 0;
    
    // Parse the Excel file
    $sheets = parseDeliExcel($file);
    
    // Try to extract year/month from sheet content (row with 'Attendance date:')
    $sheet_year = date('Y');
    $sheet_month = date('m');
    foreach ($sheets as $sheet_index => $sheet_data) {
        foreach ($sheet_data as $row) {
            foreach ($row as $cell) {
                if ($cell && preg_match('/Attendance date[:\s]*(\d{4})-(\d{2})-\d{2}/', (string)$cell, $m)) {
                    $sheet_year = $m[1];
                    $sheet_month = $m[2];
                    break 3;
                }
            }
        }
    }

    foreach ($sheets as $sheet_index => $sheet_data) {
        $current_employee = null;
        $current_department = null;
        $reading_data = false;
        $date_row = [];
        $time_row = [];
        
        foreach ($sheet_data as $row_index => $row) {
            $row_text = implode(' ', array_filter(array_map('strval', $row)));
            
            // Detect employee section — row contains 'User ID:' and 'Name:'
            if (strpos($row_text, 'User ID:') !== false && strpos($row_text, 'Name:') !== false) {

                // Extract name — stop before 'Department:'
                if (preg_match('/Name:\s*(.*?)\s*Department:/i', $row_text, $matches)) {
                    $current_employee = trim($matches[1]);
                } elseif (preg_match('/Name:\s*(.+)$/i', $row_text, $matches)) {
                    $current_employee = trim($matches[1]);
                }

                // Extract department
                if (preg_match('/Department:\s*(.+)$/i', $row_text, $matches)) {
                    $current_department = trim($matches[1]);
                }

                $reading_data = false;
                $date_row = [];
                $time_row = [];
                continue;
            }

            // Detect date row — starts with null/empty, then columns 1-31 are day numbers
            // The actual Excel row is: (null, 1, 2, 3, ... 31) — no "Date" label
            if ($current_employee && empty($date_row)) {
                $numeric_count = 0;
                for ($i = 1; $i < count($row); $i++) {
                    $val = trim((string)($row[$i] ?? ''));
                    if (is_numeric($val) && $val >= 1 && $val <= 31) {
                        $numeric_count++;
                    }
                }
                if ($numeric_count >= 28) {
                    $date_row = $row;
                    $reading_data = true;
                    continue;
                }
            }

            // Detect time row — follows date row, has HH:MM formatted values
            // The actual Excel row is: (null, null, '17:30', '17:45', ...) — no "Time" label
            if ($reading_data && empty($time_row) && $current_employee) {
                $time_count = 0;
                foreach ($row as $cell) {
                    // Handle both string '17:30' and PHP time objects
                    $cell_str = '';
                    if ($cell instanceof \DateTime) {
                        $cell_str = $cell->format('H:i');
                    } elseif (is_object($cell) && method_exists($cell, '__toString')) {
                        $cell_str = (string)$cell;
                    } else {
                        $cell_str = trim((string)$cell);
                    }
                    if (preg_match('/^\d{1,2}:\d{2}/', $cell_str)) {
                        $time_count++;
                    }
                }
                if ($time_count > 0) {
                    $time_row = $row;
                    // Normalize any time objects to strings in the row
                    foreach ($time_row as $k => $cell) {
                        if ($cell instanceof \DateTime) {
                            $time_row[$k] = $cell->format('H:i');
                        } elseif (is_object($cell) && method_exists($cell, '__toString')) {
                            $time_row[$k] = (string)$cell;
                        }
                    }

                    // Process the data for this employee
                    if ($current_employee && !empty($date_row) && !empty($time_row)) {

                        $current_year  = $sheet_year;
                        $month_number  = $sheet_month;

                        // Find employee in database — reset each time to avoid stale matches
                        $employee_id = null;

                        $current_employee_clean = preg_replace('/\s+/', ' ', trim($current_employee));
                        $current_employee_lower = strtolower($current_employee_clean);

                        // Case-insensitive match: DB has "Jennifer Gomez", biometric has "jennifer gomez"
                        $all_emps = $conn->query("SELECT id, full_name FROM employees WHERE status = 'active'");
                        while ($emp = $all_emps->fetch_assoc()) {
                            if (strtolower(trim($emp['full_name'])) === $current_employee_lower) {
                                $employee_id = $emp['id'];
                                break;
                            }
                        }

                        // Fallback: match ignoring spaces
                        if (!$employee_id) {
                            $no_spaces = str_replace(' ', '', $current_employee_lower);
                            $all_emps = $conn->query("SELECT id, full_name FROM employees WHERE status = 'active'");
                            while ($emp = $all_emps->fetch_assoc()) {
                                if (str_replace(' ', '', strtolower($emp['full_name'])) === $no_spaces) {
                                    $employee_id = $emp['id'];
                                    break;
                                }
                            }
                        }

                        // Loop through each day (starting from column 1)
                        for ($col = 1; $col < count($date_row); $col++) {
                            $day      = trim((string)($date_row[$col] ?? ''));
                            $cell_val = trim((string)($time_row[$col] ?? ''));

                            // Skip if no valid day number
                            if (empty($day) || !is_numeric($day)) continue;

                            // Create date string
                            $day_padded      = str_pad((int)$day, 2, '0', STR_PAD_LEFT);
                            $attendance_date = $current_year . '-' . $month_number . '-' . $day_padded;

                            // Skip weekends
                            if (date('N', strtotime($attendance_date)) >= 6) continue;

                            if ($employee_id) {
                                // Each cell contains "HH:MM\nHH:MM" (time_in newline time_out)
                                // Blank cell = absent
                                $is_absent = ($cell_val === '');

                                if (!$is_absent) {
                                    $parts    = explode("\n", $cell_val);
                                    $time_in  = trim($parts[0] ?? '');
                                    $time_out = trim($parts[1] ?? '');

                                    // Determine late: time_in after 08:15
                                    $time_in_ts    = strtotime($time_in);
                                    $eight_fifteen = strtotime('08:15:00');
                                    $eight_am      = strtotime('08:00:00');
                                    $status        = 'present';
                                    $late_minutes  = 0;
                                    // Night shift workers (time_in >= 18:00) are never late
                                    $is_night_shift = ((int)date('H', $time_in_ts) >= 18);
                                    if (!$is_night_shift && $time_in_ts > $eight_fifteen) {
                                        $status       = 'late';
                                        $late_minutes = round(($time_in_ts - $eight_am) / 60);
                                    }
                                }

                                $check = $conn->query("SELECT id FROM attendance WHERE employee_id = $employee_id AND attendance_date = '$attendance_date'");
                                if ($check->num_rows == 0) {
                                    if ($is_absent) {
                                        $stmt = $conn->prepare("INSERT INTO attendance (employee_id, attendance_date, time_in, time_out, status, late_minutes) VALUES (?, ?, NULL, NULL, 'absent', 0)");
                                        $stmt->bind_param("is", $employee_id, $attendance_date);
                                    } else {
                                        $stmt = $conn->prepare("INSERT INTO attendance (employee_id, attendance_date, time_in, time_out, status, late_minutes) VALUES (?, ?, ?, ?, ?, ?)");
                                        $stmt->bind_param("issssi", $employee_id, $attendance_date, $time_in, $time_out, $status, $late_minutes);
                                    }
                                    $stmt->execute() ? $success_count++ : $error_count++;
                                    $stmt->close();
                                }
                            } else {
                                $error_count++;
                            }
                        }

                        // Reset for next employee
                        $date_row = [];
                        $time_row = [];
                    }

                    $reading_data = false;
                    continue;
                } // end if ($time_count > 0)
            } // end if ($reading_data && empty($time_row)...)
        } // end foreach $sheet_data
    } // end foreach $sheets
    
    addAuditLog($conn, 'Import', "Imported attendance from Excel: $success_count successful, $error_count failed");
    
    if ($success_count > 0) {
        $message = "✅ Successfully imported $success_count attendance records!";
        if ($error_count > 0) {
            $message .= " Errors: $error_count";
        }
    } else {
        $message = "No records were imported. Make sure employee names match your database.";
    }
}

// Get filter values
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_dept = isset($_GET['dept']) ? $_GET['dept'] : 'all';

// Build query
$query = "SELECT a.*, e.employee_id, e.first_name, e.last_name, e.position, e.department 
          FROM attendance a 
          JOIN employees e ON a.employee_id = e.id 
          WHERE a.attendance_date = '$filter_date'";

if ($filter_dept != 'all') {
    $query .= " AND e.department = '$filter_dept'";
}

$query .= " ORDER BY 
    CASE a.status 
        WHEN 'late' THEN 1 
        WHEN 'present' THEN 2 
        ELSE 3 
    END, e.last_name";

$attendance = $conn->query($query);

// Get summary for selected date (EXCLUDING WEEKENDS)
$summary = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM attendance a
    WHERE a.attendance_date = '$filter_date'
    AND DAYOFWEEK(a.attendance_date) NOT IN (7, 1) /* Exclude Saturday (7) and Sunday (1) */
")->fetch_assoc();

$total = $summary['total'] ?: 1; // Avoid division by zero

// Get last upload date and details
$last_upload = $conn->query("SELECT * FROM audit_log 
                             WHERE action = 'Import' 
                             ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// Get upload count for today
$today_uploads = $conn->query("SELECT COUNT(*) as count FROM audit_log 
                               WHERE action = 'Import' 
                               AND DATE(created_at) = CURDATE()")->fetch_assoc();

// Get total records imported this month
$month_imports = $conn->query("SELECT SUM(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(details, ' ', -3), ' ', 1) AS UNSIGNED)) as total 
                               FROM audit_log 
                               WHERE action = 'Import' 
                               AND MONTH(created_at) = MONTH(CURDATE())")->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Attendance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-area {
            border: 2px dashed #6C9F28;
            background: #F9F9F9;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            background: #F0F0F0;
            border-color: #5A8720;
        }
        .upload-area h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .upload-area p {
            color: #666;
            font-size: 13px;
        }
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .present-card { border-left: 4px solid #4CAF50; }
        .late-card { border-left: 4px solid #FF9800; }
        .absent-card { border-left: 4px solid #F44336; }
        
        /* Upload Statistics Card Styles */
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #6C9F28;
        }
        .stats-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .stats-header h4 {
            margin: 0;
            color: #333;
            font-size: 18px;
        }
        .live-badge {
            background: #E8F5E9;
            color: #4CAF50;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .stat-box {
            text-align: center;
            padding: 10px;
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 13px;
            color: #666;
        }
        .stat-footer {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 13px;
            color: #666;
            display: flex;
            justify-content: space-between;
        }
        
        /* Last Upload Indicator */
        .last-upload-container {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 15px;
        }
        .last-upload-badge {
            background: #f0f0f0;
            padding: 8px 18px;
            border-radius: 25px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        .upload-time {
            font-weight: bold;
            color: #6C9F28;
        }
        .upload-count {
            color: #999;
            font-size: 13px;
        }
        
        /* Filter Row */
        .filter-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .filter-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 16px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-btn.active {
            background: #6C9F28;
            color: white;
            border-color: #6C9F28;
        }
        .date-picker-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .date-picker-wrapper label {
            font-weight: bold;
            color: #555;
        }
        .date-input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
                <div class="menu-item active" onclick="location.href='attendance.php'">📋 Attendance</div>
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
                <h1 id="page-title">Attendance Tracking</h1>
                <div class="header-info">
                    Welcome, Admin!
                </div>
            </header>

            <main class="content-area">
                <!-- Upload Section -->
                <div class="upload-area" onclick="document.getElementById('excelFile').click()">
                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                        <input type="file" name="attendance_excel" id="excelFile" accept=".xls,.xlsx" style="display: none;" onchange="this.form.submit()">
                        <div style="font-size: 48px; margin-bottom: 10px;">📤</div>
                        <h3>Click to Upload Excel File of Attendance</h3>
                        <p style="color: #666;">Upload Excel file exported from Deli scanner (.xls or .xlsx)</p>
                    </form>
                </div>

                <?php if (isset($export_message)) echo $export_message; ?>

                <!-- Upload Guide -->
                <div class="info-box" style="background: #E3F2FD; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <strong>📌 Upload Guide:</strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <li>Export from Deli scanner at the END of each day</li>
                        <li>System automatically matches employees by name</li>
                        <li>Duplicates are skipped - safe to upload multiple times</li>
                        <li>Recommended to upload daily for accurate allowance calculation</li>
                    </ul>
                </div>

                <?php if (isset($message)): ?>
                <div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $message; ?>
                </div>
                <?php endif; ?>

                <!-- Last Upload Indicator -->
                <div class="last-upload-container">
                    <div class="last-upload-badge">
                        <span>📤 Last Upload:</span>
                        <?php if ($last_upload): ?>
                            <span class="upload-time" id="last-upload-time">
                                <?php echo date('M d, Y h:i A', strtotime($last_upload['created_at'])); ?>
                            </span>
                            <span class="upload-count" id="today-upload-count">
                                (<?php echo $today_uploads['count'] ?? 0; ?> today)
                            </span>
                        <?php else: ?>
                            <span class="upload-time">No uploads yet</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upload Statistics Card -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4>📊 Upload Statistics</h4>
                        <span class="live-badge">LIVE</span>
                    </div>
                    
                    <div class="stats-grid">
                        <!-- Box 1: Uploads Today -->
                        <div class="stat-box">
                            <div class="stat-number" style="color: #6C9F28;" id="today-count">
                                <?php echo $today_uploads['count'] ?? 0; ?>
                            </div>
                            <div class="stat-label">Uploads Today</div>
                        </div>
                        
                        <!-- Box 2: Hours Since Last Upload -->
                        <div class="stat-box">
                            <div class="stat-number" style="color: #2196F3;" id="hours-since">
                                <?php 
                                if ($last_upload) {
                                    $last_time = strtotime($last_upload['created_at']);
                                    $hours_ago = round((time() - $last_time) / 3600);
                                    echo $hours_ago . 'h';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </div>
                            <div class="stat-label">Since Last Upload</div>
                        </div>
                        
                        <!-- Box 3: Records This Month -->
                        <div class="stat-box">
                            <div class="stat-number" style="color: #FF9800;" id="month-total">
                                <?php echo $month_imports['total'] ?? 0; ?>
                            </div>
                            <div class="stat-label">Records This Month</div>
                        </div>
                    </div>
                    
                    <?php if ($last_upload): ?>
                    <div class="stat-footer">
                        <span>Last file: <?php 
                            // Extract filename from details
                            preg_match('/from\s+(.+?)$/', $last_upload['details'], $matches);
                            echo $matches[1] ?? 'Unknown';
                        ?></span>
                        <span>Records: <?php 
                            // Extract number from details
                            preg_match('/(\d+)\s+records?/', $last_upload['details'], $matches);
                            echo $matches[1] ?? '0';
                        ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Summary Cards -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div class="summary-card present-card">
                        <div style="font-size: 14px; color: #666;">PRESENT</div>
                        <div style="font-size: 36px; font-weight: bold; color: #4CAF50;"><?php echo $summary['present'] ?: 0; ?></div>
                        <div style="font-size: 14px;"><?php echo round(($summary['present']/$total)*100, 1); ?>%</div>
                    </div>
                    <div class="summary-card late-card">
                        <div style="font-size: 14px; color: #666;">LATE</div>
                        <div style="font-size: 36px; font-weight: bold; color: #FF9800;"><?php echo $summary['late'] ?: 0; ?></div>
                        <div style="font-size: 14px;"><?php echo round(($summary['late']/$total)*100, 1); ?>%</div>
                    </div>
                    <div class="summary-card absent-card">
                        <div style="font-size: 14px; color: #666;">ABSENT</div>
                        <div style="font-size: 36px; font-weight: bold; color: #F44336;"><?php echo $summary['absent'] ?: 0; ?></div>
                        <div style="font-size: 14px;"><?php echo round(($summary['absent']/$total)*100, 1); ?>%</div>
                    </div>
                </div>

                <!-- Filter Row -->
                <div class="filter-row">
                    <div class="filter-buttons">
                        <button class="filter-btn <?php echo $filter_dept == 'all' ? 'active' : ''; ?>" onclick="filterDept('all')">All</button>
                        <button class="filter-btn <?php echo $filter_dept == 'office-staff' ? 'active' : ''; ?>" onclick="filterDept('office-staff')">Office Staff</button>
                        <button class="filter-btn <?php echo $filter_dept == 'health-workers' ? 'active' : ''; ?>" onclick="filterDept('health-workers')">Health Workers</button>
                        <button class="filter-btn <?php echo $filter_dept == 'tanods' ? 'active' : ''; ?>" onclick="filterDept('tanods')">Tanods</button>
                    </div>
                    <div class="date-picker-wrapper">
                        <label>📅 Date:</label>
                        <input type="date" id="dateFilter" value="<?php echo $filter_date; ?>" onchange="filterDate(this.value)" class="date-input">
                    </div>
                </div>

                <!-- Attendance Table -->
                <div class="attendance-table-container">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Department</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Status</th>
                                <th>Late (mins)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($attendance->num_rows > 0): ?>
                                <?php while($row = $attendance->fetch_assoc()): ?>
                                <?php 
                                // Check if this date is a weekend
                                $day_of_week = date('N', strtotime($row['attendance_date'])); // 1-7 (Monday-Sunday)
                                $is_weekend = ($day_of_week == 6 || $day_of_week == 7); // Saturday or Sunday
                                
                                // Skip weekends in display
                                if ($is_weekend) {
                                    continue;
                                }
                                ?>
                                <tr class="<?php echo $row['status'] == 'late' ? 'late-row' : ''; ?>">
                                    <td><?php echo $row['employee_id']; ?></td>
                                    <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                                    <td><?php echo $row['position']; ?></td>
                                    <td><?php echo ucwords(str_replace('-', ' ', $row['department'])); ?></td>
                                    <td><?php echo $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '--'; ?></td>
                                    <td><?php echo $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '--'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $row['late_minutes'] ?: 0; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 50px; color: #999;">
                                        No attendance records for this date. Upload Excel file to add records.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Export Buttons -->
                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button onclick="exportTable('pdf')" class="export-btn export-pdf">📄 Export PDF</button>
                    <button onclick="exportTable('excel')" class="export-btn export-excel">📊 Export Excel</button>
                </div>
            </main>
        </div>
    </div>

    <script>
    function filterDept(dept) {
        const url = new URL(window.location.href);
        url.searchParams.set('dept', dept);
        window.location.href = url.toString();
    }

    function filterDate(date) {
        const url = new URL(window.location.href);
        url.searchParams.set('date', date);
        window.location.href = url.toString();
    }

    function exportTable(format) {
        const date = document.getElementById('dateFilter').value;
        window.open('export_attendance.php?format=' + format + '&date=' + date, '_blank');

        const messageDiv = document.createElement('div');
        messageDiv.style.cssText = 'background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;';
        messageDiv.innerHTML = '<span>✅ Report exported successfully! Check your downloads folder.</span><span style="font-size: 20px;">📊</span>';

        const contentArea = document.querySelector('.content-area');
        contentArea.insertBefore(messageDiv, contentArea.firstChild);

        setTimeout(() => {
            messageDiv.style.transition = 'opacity 0.5s';
            messageDiv.style.opacity = '0';
            setTimeout(() => messageDiv.remove(), 500);
        }, 5000);
    }

    // Auto-refresh last upload indicator
    function updateLastUpload() {
        fetch('get_last_upload.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const lastUploadTime = document.getElementById('last-upload-time');
                    if (lastUploadTime) {
                        lastUploadTime.textContent = data.time;
                    }
                    
                    const todayCount = document.getElementById('today-count');
                    const todayCountBadge = document.getElementById('today-upload-count');
                    if (todayCount) todayCount.textContent = data.count;
                    if (todayCountBadge) todayCountBadge.textContent = '(' + data.count + ' today)';
                    
                    const monthTotal = document.getElementById('month-total');
                    if (monthTotal) monthTotal.textContent = data.month_total;
                }
            })
            .catch(error => console.error('Error updating last upload:', error));
    }

    setInterval(updateLastUpload, 60000);

    document.addEventListener('DOMContentLoaded', function() {
        updateLastUpload();
    });
    </script>
</body>
</html>