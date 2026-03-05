<?php
require_once 'config.php';
requireLogin();

// Get parameters
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$dept = isset($_GET['dept']) ? $_GET['dept'] : 'all';

// Build query
$query = "SELECT a.*, e.employee_id, e.first_name, e.last_name, e.position, e.department 
          FROM attendance a 
          JOIN employees e ON a.employee_id = e.id 
          WHERE a.attendance_date = '$date'";

if ($dept != 'all') {
    $query .= " AND e.department = '$dept'";
}

$query .= " ORDER BY e.department, e.last_name";

$result = $conn->query($query);

if ($format == 'excel') {
    // Export as Excel (CSV format)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=attendance_' . $date . '.csv');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel to handle special characters
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add headers
    fputcsv($output, ['Employee ID', 'Name', 'Position', 'Department', 'Time In', 'Time Out', 'Status', 'Late Minutes']);
    
    // Add data rows
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['position'],
                ucwords(str_replace('-', ' ', $row['department'])),
                $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '--',
                $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '--',
                ucfirst($row['status']),
                $row['late_minutes'] ?: 0
            ]);
        }
    }
    
    fclose($output);
    
} else {
    // PDF Export - using HTML2PDF approach
    // For simplicity, we'll create an HTML file that can be printed to PDF
    
    // Get summary
    $summary = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance 
        WHERE attendance_date = '$date'
    ")->fetch_assoc();
    
    $total = $summary['total'] ?: 1;
    
    // Generate HTML for PDF
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Attendance Report - <?php echo $date; ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 30px; }
            h1 { color: #6C9F28; text-align: center; }
            h2 { color: #333; text-align: center; margin-bottom: 30px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header img { width: 80px; height: 80px; }
            .date { text-align: right; color: #666; margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background: #6C9F28; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .summary { display: flex; justify-content: space-around; margin: 30px 0; }
            .summary-box { text-align: center; padding: 15px; background: #f5f5f5; border-radius: 5px; flex: 1; margin: 0 10px; }
            .present { color: #4CAF50; font-weight: bold; }
            .late { color: #FF9800; font-weight: bold; }
            .absent { color: #F44336; font-weight: bold; }
            .footer { text-align: center; margin-top: 50px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <!-- Add Back Button with Confirmation -->
        <div style="margin-bottom: 20px; text-align: right; padding: 10px; background: #f8f9fa; border-radius: 5px;">
            <a href="attendance.php" onclick="return confirm('Go back to Attendance page?')"
                style="display: inline-block; padding: 8px 16px; background: #6C9F28; color: white; text-decoration: none; border-radius: 5px; font-size: 14px;">
                ← Back to Attendance
            </a>
            <button onclick="window.print()" style="padding: 8px 16px; background: #2196F3; color: white; border: none; border-radius: 5px; font-size: 14px; margin-left: 10px; cursor: pointer;">
                🖨️ Print/Save PDF
            </button>
        </div>

        <div class="header">
            <img src="images/logo.png" alt="Logo" style="width: 80px; height: 80px;">
            <h1>Barangay Bagong Nayon</h1>
            <h2>Attendance Report</h2>
        </div>
        
        <div class="date">
            Date: <?php echo date('F d, Y', strtotime($date)); ?>
        </div>
        
        <div class="summary">
            <div class="summary-box">
                <div>PRESENT</div>
                <div class="present" style="font-size: 24px;"><?php echo $summary['present'] ?: 0; ?></div>
                <div><?php echo round(($summary['present']/$total)*100, 1); ?>%</div>
            </div>
            <div class="summary-box">
                <div>LATE</div>
                <div class="late" style="font-size: 24px;"><?php echo $summary['late'] ?: 0; ?></div>
                <div><?php echo round(($summary['late']/$total)*100, 1); ?>%</div>
            </div>
            <div class="summary-box">
                <div>ABSENT</div>
                <div class="absent" style="font-size: 24px;"><?php echo $summary['absent'] ?: 0; ?></div>
                <div><?php echo round(($summary['absent']/$total)*100, 1); ?>%</div>
            </div>
        </div>
        
        <table>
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
                <?php if ($result->num_rows > 0): ?>
                    <?php 
                    $result->data_seek(0); // Reset pointer
                    while($row = $result->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $row['employee_id']; ?></td>
                        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                        <td><?php echo $row['position']; ?></td>
                        <td><?php echo ucwords(str_replace('-', ' ', $row['department'])); ?></td>
                        <td><?php echo $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '--'; ?></td>
                        <td><?php echo $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '--'; ?></td>
                        <td><?php echo ucfirst($row['status']); ?></td>
                        <td><?php echo $row['late_minutes'] ?: 0; ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div class="footer">
            Generated on: <?php echo date('F d, Y h:i A'); ?> | Barangay HRIS System
        </div>
        
        <script>
            window.onload = function() {
                window.print();
            }
        </script>
    </body>
    </html>
    <?php
}
?>