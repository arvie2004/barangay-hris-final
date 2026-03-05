<?php
require_once 'simplexlsx/SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

echo "Testing SimpleXLSX...<br>";

if ($xlsx = SimpleXLSX::parse('1_(March)Attendance Report.xls')) {
    echo "File loaded successfully!<br>";
    echo "Sheets: " . $xlsx->sheetsCount() . "<br>";
    echo "Sheet names: <pre>" . print_r($xlsx->sheetNames(), true) . "</pre>";
    
    // Get first sheet rows
    $rows = $xlsx->rows();
    echo "First sheet has " . count($rows) . " rows<br>";
    echo "First 5 rows: <pre>" . print_r(array_slice($rows, 0, 5), true) . "</pre>";
} else {
    echo "Error: " . SimpleXLSX::parseError();
}