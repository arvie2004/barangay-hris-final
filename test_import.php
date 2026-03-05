<?php
require_once 'simplexlsx/SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

echo "<h1>Deli S151 File Analyzer</h1>";

$file = '1_(March)Attendance Report.xls'; // Change to your actual file name

if (file_exists($file)) {
    echo "File found: $file<br><br>";
    
    if ($xlsx = SimpleXLSX::parse($file)) {
        echo "Sheets found: " . $xlsx->sheetsCount() . "<br>";
        echo "<hr>";
        
        foreach ($xlsx->sheetNames() as $index => $name) {
            echo "<h3>Sheet $index: $name</h3>";
            
            $rows = $xlsx->rowsEx($index);
            echo "Total rows: " . count($rows) . "<br>";
            
            // Show first 20 rows to see structure
            echo "<table border='1' cellpadding='5'>";
            $row_count = 0;
            foreach ($rows as $row) {
                if ($row_count > 20) break;
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars(substr((string)$cell, 0, 50)) . "</td>";
                }
                echo "</tr>";
                $row_count++;
            }
            echo "</table>";
            echo "<hr>";
        }
    } else {
        echo "Error: " . SimpleXLSX::parseError();
    }
} else {
    echo "File not found. Please upload your Deli export file to this folder.";
}
?>