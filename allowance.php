<?php
require_once 'config.php';
requireLogin();

// Show success message after export
if (isset($_GET['exported']) && $_GET['exported'] == 'success') {
    $export_message = '<div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <span>✅ Report exported successfully! You can find it in your downloads folder.</span>
            <span style="font-size: 20px;">📊</span>
          </div>';
}

// Function to count weekdays between two dates (excluding weekends)
function countWeekdays($start, $end) {
    $days = 0;
    $current = strtotime($start);
    $end_time = strtotime($end);
    
    while ($current <= $end_time) {
        $day_of_week = date('N', $current); // 1 (Monday) to 7 (Sunday)
        if ($day_of_week < 6) { // Monday to Friday = 1-5
            $days++;
        }
        $current = strtotime('+1 day', $current);
    }
    return $days;
}

// Get period type and dates
$period_type = isset($_GET['period_type']) ? $_GET['period_type'] : 'fixed';
$custom_start = isset($_GET['custom_start']) ? $_GET['custom_start'] : date('Y-m-01');
$custom_end = isset($_GET['custom_end']) ? $_GET['custom_end'] : date('Y-m-d');

// For fixed periods
$fixed_period = isset($_GET['fixed_period']) ? $_GET['fixed_period'] : 'first';

// Calculate period dates based on selection
if ($period_type == 'fixed') {
    if ($fixed_period == 'first') {
        $period_start = date('Y-m-01');
        $period_end = date('Y-m-15');
        $period_label = '1st - 15th';
    } else {
        $period_start = date('Y-m-16');
        $period_end = date('Y-m-t');
        $period_label = '16th - ' . date('F d, Y', strtotime(date('Y-m-t')));
    }
} else {
    $period_start = $custom_start;
    $period_end = $custom_end;
    $period_label = 'Custom Period';
}

// === ADD THIS LINE HERE ===
// Calculate expected workdays for current period
$expected_workdays = countWeekdays($period_start, $period_end);

// Get period type and dates
$period_type = isset($_GET['period_type']) ? $_GET['period_type'] : 'fixed';
$custom_start = isset($_GET['custom_start']) ? $_GET['custom_start'] : date('Y-m-01');
$custom_end = isset($_GET['custom_end']) ? $_GET['custom_end'] : date('Y-m-d');

// For fixed periods
$fixed_period = isset($_GET['fixed_period']) ? $_GET['fixed_period'] : 'first';

// Calculate period dates based on selection
if ($period_type == 'fixed') {
    if ($fixed_period == 'first') {
        $period_start = date('Y-m-01');
        $period_end = date('Y-m-15');
        $period_label = '1st - 15th';
    } else {
        $period_start = date('Y-m-16');
        $period_end = date('Y-m-t');
        $period_label = '16th - ' . date('F d, Y', strtotime(date('Y-m-t')));
    }
} else {
    $period_start = $custom_start;
    $period_end = $custom_end;
    $period_label = 'Custom Period';
}

// Handle allowance computation
if (isset($_POST['compute'])) {
    // Delete existing records for this period
    $conn->query("DELETE FROM allowance WHERE period_start = '$period_start' AND period_end = '$period_end'");
    
    // Get all active employees
    $employees = $conn->query("SELECT * FROM employees WHERE status = 'active'");
    
    while ($emp = $employees->fetch_assoc()) {
        // Get attendance summary for period (EXCLUDING WEEKENDS)
        $attendance = $conn->query("
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as days_present,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as days_absent
            FROM attendance 
            WHERE employee_id = {$emp['id']}
            AND attendance_date BETWEEN '$period_start' AND '$period_end'
            AND DAYOFWEEK(attendance_date) NOT IN (1, 7) /* Exclude Sunday (1) and Saturday (7) */
        ")->fetch_assoc();
        
        $days_present = $attendance['days_present'] ?: 0;
        $days_absent = $attendance['days_absent'] ?: 0;
        $gross_amount = $emp['daily_rate'] * ($days_present + $days_absent);
        $net_amount = $emp['daily_rate'] * $days_present;
        
        // Insert allowance record
        $stmt = $conn->prepare("INSERT INTO allowance (employee_id, period_start, period_end, days_present, days_absent, gross_amount, net_amount, status, computed_by, computed_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'final', ?, NOW())");
        $stmt->bind_param("issiiidi", $emp['id'], $period_start, $period_end, $days_present, $days_absent, $gross_amount, $net_amount, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }
    
    addAuditLog($conn, 'Compute', 'Computed allowance for period ' . $period_start . ' to ' . $period_end);
    $success = "Allowance computed successfully for $period_start to $period_end!";
}

// Get allowance data
$allowance = $conn->query("
    SELECT a.*, e.employee_id, e.first_name, e.last_name, e.position, e.department, e.daily_rate
    FROM allowance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.period_start = '$period_start' AND a.period_end = '$period_end'
    ORDER BY e.department, e.last_name
");

// Calculate totals
$totals = $conn->query("
    SELECT 
        SUM(gross_amount) as total_gross,
        SUM(gross_amount - net_amount) as total_deduction,
        SUM(net_amount) as total_net
    FROM allowance
    WHERE period_start = '$period_start' AND period_end = '$period_end'
")->fetch_assoc();

// Get available periods from database for history
$available_periods = $conn->query("
    SELECT DISTINCT period_start, period_end 
    FROM allowance 
    ORDER BY period_start DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay HRIS - Allowance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .period-selector {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .period-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        .period-tab {
            padding: 10px 20px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            color: #666;
            border-radius: 5px 5px 0 0;
        }
        .period-tab.active {
            color: #6C9F28;
            border-bottom: 3px solid #6C9F28;
        }
        .period-content {
            display: none;
        }
        .period-content.active {
            display: block;
        }
        .date-range-picker {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .date-field {
            flex: 1;
            min-width: 200px;
        }
        .date-field label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        .date-field input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-view {
            background: #6C9F28;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-view:hover {
            background: #5A8720;
        }
        .period-info {
            background: #E3F2FD;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .period-badge {
            background: #6C9F28;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .history-dropdown {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-width: 200px;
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
                <div class="menu-item active" onclick="location.href='allowance.php'">💰 Allowance</div>
                <div class="organization-header">ORGANIZATION</div>
                <div class="menu-item" onclick="location.href='employees.php'">👥 Employee</div>
                <div class="menu-item" onclick="location.href='settings.php'">⚙️ Settings</div>
                <div class="menu-item" onclick="location.href='logout.php'">🚪 Log Out</div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 id="page-title">Allowance Management</h1>
                <div class="header-info">
                    Welcome, Admin!
                </div>
            </header>

            <main class="content-area">
                <!-- Success Message -->
                <?php if (isset($success)): ?>
                <div style="background: #E8F5E9; color: #4CAF50; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>

                <!-- Period Selector -->
                <div class="period-selector">
                    <div class="period-tabs">
                        <button class="period-tab <?php echo $period_type == 'fixed' ? 'active' : ''; ?>" onclick="switchPeriodType('fixed')">📅 Fixed Periods</button>
                        <button class="period-tab <?php echo $period_type == 'custom' ? 'active' : ''; ?>" onclick="switchPeriodType('custom')">✏️ Custom Period</button>
                        <button class="period-tab <?php echo $period_type == 'history' ? 'active' : ''; ?>" onclick="switchPeriodType('history')">📚 Past Periods</button>
                    </div>

                <?php if (isset($export_message)) echo $export_message; ?>

                    <!-- Fixed Period Content -->
                    <div class="period-content <?php echo $period_type == 'fixed' ? 'active' : ''; ?>" id="fixed-period">
                        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                            <div style="display: flex; gap: 10px;">
                                <button class="period-btn <?php echo $fixed_period == 'first' ? 'active' : ''; ?>" onclick="setFixedPeriod('first')">1st - 15th</button>
                                <button class="period-btn <?php echo $fixed_period == 'second' ? 'active' : ''; ?>" onclick="setFixedPeriod('second')">16th - <?php echo date('F d', strtotime(date('Y-m-t'))); ?></button>
                            </div>
                            <button class="btn-view" onclick="applyFixedPeriod()">View Period</button>
                        </div>
                        <p style="margin-top: 15px; color: #666; font-size: 13px;">
                            <i>Standard payroll periods aligned with City Hall reporting.</i>
                        </p>
                    </div>

                    <!-- Custom Period Content -->
                    <div class="period-content <?php echo $period_type == 'custom' ? 'active' : ''; ?>" id="custom-period">
                        <div class="date-range-picker">
                            <div class="date-field">
                                <label>Start Date:</label>
                                <input type="date" id="custom_start" value="<?php echo $custom_start; ?>">
                            </div>
                            <div class="date-field">
                                <label>End Date:</label>
                                <input type="date" id="custom_end" value="<?php echo $custom_end; ?>">
                            </div>
                            <button class="btn-view" onclick="applyCustomPeriod()">View Period</button>
                        </div>
                        <p style="margin-top: 15px; color: #666; font-size: 13px;">
                            <i>Use for special cases: new hires, resigned employees, or partial periods.</i>
                        </p>
                    </div>

                    <!-- History Period Content -->
                    <div class="period-content <?php echo $period_type == 'history' ? 'active' : ''; ?>" id="history-period">
                        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                            <select id="history_period" class="history-dropdown">
                                <option value="">Select past period...</option>
                                <?php 
                                if ($available_periods && $available_periods->num_rows > 0) {
                                    while($p = $available_periods->fetch_assoc()) {
                                        $start = date('M d, Y', strtotime($p['period_start']));
                                        $end = date('M d, Y', strtotime($p['period_end']));
                                        echo "<option value='{$p['period_start']}|{$p['period_end']}'>$start - $end</option>";
                                    }
                                }
                                ?>
                            </select>
                            <button class="btn-view" onclick="applyHistoryPeriod()">View Period</button>
                        </div>
                        <p style="margin-top: 15px; color: #666; font-size: 13px;">
                            <i>View previously computed allowance periods.</i>
                        </p>
                    </div>
                </div>

                <!-- Current Period Info -->
                <div class="period-info">
                    <div>
                        <strong>Current Period:</strong> 
                        <span style="margin-left: 10px;"><?php echo date('M d, Y', strtotime($period_start)); ?> - <?php echo date('M d, Y', strtotime($period_end)); ?></span>
                    </div>
                    <span class="period-badge"><?php echo $period_label; ?></span>
                </div>

                <!-- Summary Boxes -->
                <div class="allowance-summary">
                    <div class="summary-box">
                        <div class="summary-label">Total Gross Allowance</div>
                        <div class="summary-amount">₱ <?php echo number_format($totals['total_gross'] ?: 0, 2); ?></div>
                    </div>
                    <div class="summary-box">
                        <div class="summary-label">Total Absences Deduction</div>
                        <div class="summary-amount deduction">- ₱ <?php echo number_format($totals['total_deduction'] ?: 0, 2); ?></div>
                    </div>
                    <div class="summary-box highlight">
                        <div class="summary-label">Net Allowance</div>
                        <div class="summary-amount">₱ <?php echo number_format($totals['total_net'] ?: 0, 2); ?></div>
                    </div>
                </div>

                <div style="background: #E8F5E9; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>📅 Period Workdays:</strong> 
                        <span style="font-size: 18px; font-weight: bold; color: #4CAF50; margin-left: 10px;">
                            <?php echo $expected_workdays; ?> weekdays
                        </span>
                    </div>
                    <div style="color: #666; font-size: 13px;">
                        <i>Saturday & Sunday are automatically excluded</i>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px; justify-content: space-between; margin-bottom: 20px;">
                    <div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="period_start" value="<?php echo $period_start; ?>">
                            <input type="hidden" name="period_end" value="<?php echo $period_end; ?>">
                            <button type="submit" name="compute" class="btn-primary" style="padding: 10px 20px;">🧮 Compute Allowance for This Period</button>
                        </form>
                    </div>
                    <div class="export-section">
                        <button onclick="exportTable('pdf')" class="export-btn export-pdf">📄 Export PDF</button>
                        <button onclick="exportTable('excel')" class="export-btn export-excel">📊 Export Excel</button>
                    </div>
                </div>

                <!-- Allowance Table -->
                <div class="allowance-table-container">
                    <table class="allowance-table">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Daily Rate</th>
                                <th>Days Present</th>
                                <th>Absences</th>
                                <th>Gross</th>
                                <th>Deduction</th>
                                <th>Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($allowance->num_rows > 0): ?>
                                <?php while($row = $allowance->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['employee_id']; ?></td>
                                    <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                                    <td><?php echo $row['position']; ?></td>
                                    <td>₱ <?php echo number_format($row['daily_rate'], 2); ?></td>
                                    <td><?php echo $row['days_present']; ?></td>
                                    <td><?php echo $row['days_absent']; ?></td>
                                    <td>₱ <?php echo number_format($row['gross_amount'], 2); ?></td>
                                    <td class="deduction-text">- ₱ <?php echo number_format($row['gross_amount'] - $row['net_amount'], 2); ?></td>
                                    <td class="net-amount">₱ <?php echo number_format($row['net_amount'], 2); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 50px; color: #999;">
                                        No allowance data for this period. Click "Compute Allowance" to generate.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Notes -->
                <div class="allowance-notes">
                    <h4>📌 Important Notes:</h4>
                    <ul>
                        <li><strong>Fixed Periods:</strong> 1st-15th and 16th-end of month (standard payroll)</li>
                        <li><strong>Custom Periods:</strong> Use for new hires, resigned employees, or special cases</li>
                        <li><strong>Calculation:</strong> Daily Rate × Days Present (Absences are deducted)</li>
                        <li>Only absence deductions are processed at Barangay level</li>
                        <li>Government deductions (GSIS, PhilHealth, Pag-IBIG) handled by City Hall</li>
                    </ul>
                </div>
            </main>
        </div>
    </div>

    <script>
    function switchPeriodType(type) {
        const url = new URL(window.location.href);
        url.searchParams.set('period_type', type);
        window.location.href = url.toString();
    }

    function setFixedPeriod(period) {
        const url = new URL(window.location.href);
        url.searchParams.set('fixed_period', period);
        url.searchParams.set('period_type', 'fixed');
        window.location.href = url.toString();
    }

    function applyFixedPeriod() {
        // Already handled by setFixedPeriod
    }

    function applyCustomPeriod() {
        const start = document.getElementById('custom_start').value;
        const end = document.getElementById('custom_end').value;
        
        if (!start || !end) {
            alert('Please select both start and end dates');
            return;
        }
        
        if (start > end) {
            alert('Start date cannot be after end date');
            return;
        }
        
        const url = new URL(window.location.href);
        url.searchParams.set('period_type', 'custom');
        url.searchParams.set('custom_start', start);
        url.searchParams.set('custom_end', end);
        window.location.href = url.toString();
    }

    function applyHistoryPeriod() {
        const select = document.getElementById('history_period');
        const value = select.value;
        
        if (!value) {
            alert('Please select a period');
            return;
        }
        
        const [start, end] = value.split('|');
        const url = new URL(window.location.href);
        url.searchParams.set('period_type', 'custom');
        url.searchParams.set('custom_start', start);
        url.searchParams.set('custom_end', end);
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
    </script>
</body>
</html>