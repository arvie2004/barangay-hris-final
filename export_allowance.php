<?php
require_once 'config.php';
requireLogin();

// Get parameters
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// Get allowance data
$allowance = $conn->query("
    SELECT a.*, e.employee_id, e.first_name, e.last_name, e.position, e.department, e.daily_rate
    FROM allowance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.period_start = '$start' AND a.period_end = '$end'
    ORDER BY e.department, e.last_name
");

// Calculate totals
$totals = $conn->query("
    SELECT 
        SUM(gross_amount) as total_gross,
        SUM(gross_amount - net_amount) as total_deduction,
        SUM(net_amount) as total_net
    FROM allowance
    WHERE period_start = '$start' AND period_end = '$end'
")->fetch_assoc();

if ($format == 'excel') {
    // Export as Excel (CSV format)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=allowance_' . $start . '_to_' . $end . '.csv');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add headers
    fputcsv($output, ['Employee ID', 'Name', 'Position', 'Department', 'Daily Rate', 'Days Present', 'Absences', 'Gross', 'Deduction', 'Net']);
    
    // Add data rows
    if ($allowance->num_rows > 0) {
        while ($row = $allowance->fetch_assoc()) {
            fputcsv($output, [
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['position'],
                ucwords(str_replace('-', ' ', $row['department'])),
                $row['daily_rate'],
                $row['days_present'],
                $row['days_absent'],
                $row['gross_amount'],
                $row['gross_amount'] - $row['net_amount'],
                $row['net_amount']
            ]);
        }
    }
    
    // Add summary rows
    fputcsv($output, []);
    fputcsv($output, ['SUMMARY', '', '', '', '', '', '', '', '', '']);
    fputcsv($output, ['Total Gross', '', '', '', '', '', '', number_format($totals['total_gross'] ?: 0, 2), '', '']);
    fputcsv($output, ['Total Deduction', '', '', '', '', '', '', number_format($totals['total_deduction'] ?: 0, 2), '', '']);
    fputcsv($output, ['Net Allowance', '', '', '', '', '', '', number_format($totals['total_net'] ?: 0, 2), '', '']);
    
    fclose($output);
    
} else {
    // PDF Export
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Allowance Report - <?php echo $start; ?> to <?php echo $end; ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 30px; }
            h1 { color: #6C9F28; text-align: center; }
            h2 { color: #333; text-align: center; margin-bottom: 30px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header img { width: 80px; height: 80px; }
            .period { text-align: center; background: #f0f0f0; padding: 10px; border-radius: 5px; margin: 20px 0; font-size: 18px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
            th { background: #6C9F28; color: white; padding: 8px; text-align: left; }
            td { padding: 6px; border-bottom: 1px solid #ddd; }
            .summary { display: flex; justify-content: space-around; margin: 30px 0; }
            .summary-box { text-align: center; padding: 20px; background: #f5f5f5; border-radius: 5px; flex: 1; margin: 0 10px; }
            .amount { font-size: 20px; font-weight: bold; margin: 10px 0; }
            .deduction { color: #F44336; }
            .net { color: #6C9F28; }
            .footer { text-align: center; margin-top: 50px; color: #666; font-size: 12px; }
            .note { background: #FFF3E0; padding: 15px; border-radius: 5px; margin-top: 30px; font-size: 12px; }
        </style>
    </head>
    <body>

        <!-- Add Back Button with Confirmation -->
        <div style="margin-bottom: 20px; text-align: right; padding: 10px; background: #f8f9fa; border-radius: 5px;">
            <a href="allowance.php" onclick="return confirm('Go back to Allowance page?')"
                style="display: inline-block; padding: 8px 16px; background: #6C9F28; color: white; text-decoration: none; border-radius: 5px; font-size: 14px;">
                ← Back to Allowance
            </a>
            <button onclick="window.print()" style="padding: 8px 16px; background: #2196F3; color: white; border: none; border-radius: 5px; font-size: 14px; margin-left: 10px; cursor: pointer;">
                🖨️ Print/Save PDF
            </button>
        </div>

        <div class="header">
            <img src="images/logo.png" alt="Logo" style="width: 80px; height: 80px;">
            <h1>Barangay Bagong Nayon</h1>
            <h2>Allowance Report</h2>
        </div>
        
        <div class="period">
            Period: <?php echo date('M d, Y', strtotime($start)); ?> - <?php echo date('M d, Y', strtotime($end)); ?>
        </div>
        
        <div class="summary">
            <div class="summary-box">
                <div>Total Gross</div>
                <div class="amount">₱ <?php echo number_format($totals['total_gross'] ?: 0, 2); ?></div>
            </div>
            <div class="summary-box">
                <div>Total Deduction</div>
                <div class="amount deduction">- ₱ <?php echo number_format($totals['total_deduction'] ?: 0, 2); ?></div>
            </div>
            <div class="summary-box">
                <div>Net Allowance</div>
                <div class="amount net">₱ <?php echo number_format($totals['total_net'] ?: 0, 2); ?></div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Daily Rate</th>
                    <th>Present</th>
                    <th>Absent</th>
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
                        <td>₱ <?php echo number_format($row['gross_amount'] - $row['net_amount'], 2); ?></td>
                        <td>₱ <?php echo number_format($row['net_amount'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 30px;">No data for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div class="note">
            <strong>Note:</strong> Calculation: Daily Rate × Days Present. Only absence deductions are processed at Barangay level.
            Government deductions (GSIS, PhilHealth, Pag-IBIG) are handled by City Hall.
        </div>
        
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