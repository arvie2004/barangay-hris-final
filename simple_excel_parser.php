<?php
/**
 * simple_excel_parser.php
 * Pure PHP .xlsx parser — no ZipArchive, no external libraries.
 * Uses regex on raw XML to avoid all SimpleXML namespace issues.
 */

function parseDeliExcel($filepath) {
    if (!file_exists($filepath)) return [];

    $entries = purePhpZipRead($filepath);
    if (empty($entries)) return [];

    // --- Load shared strings via regex (avoids namespace issues) ---
    $sharedStrings = [];
    if (isset($entries['xl/sharedStrings.xml'])) {
        $xml = $entries['xl/sharedStrings.xml'];
        // Each <si> block contains one string (possibly with multiple <t> segments)
        preg_match_all('/<si>(.*?)<\/si>/s', $xml, $siMatches);
        foreach ($siMatches[1] as $siContent) {
            preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $siContent, $tMatches);
            $text = implode('', array_map('htmlspecialchars_decode', $tMatches[1]));
            $sharedStrings[] = $text;
        }
    }

    // --- Find sheet files ---
    $sheetPaths = [];
    foreach (array_keys($entries) as $name) {
        if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
            $sheetPaths[] = $name;
        }
    }
    sort($sheetPaths);
    if (empty($sheetPaths)) return [];

    $result = [];
    foreach ($sheetPaths as $sheetPath) {
        $xml  = $entries[$sheetPath];
        $rows = [];

        // Extract each <row ...> block
        preg_match_all('/<row[^>]+r="(\d+)"[^>]*>(.*?)<\/row>/s', $xml, $rowMatches, PREG_SET_ORDER);

        foreach ($rowMatches as $rowMatch) {
            $rowIndex = (int)$rowMatch[1] - 1; // 0-based
            $rowXml   = $rowMatch[2];
            $cells    = [];

            // Extract each <c ...> cell
            preg_match_all('/<c\s([^>]*)>(.*?)<\/c>/s', $rowXml, $cellMatches, PREG_SET_ORDER);

            foreach ($cellMatches as $cellMatch) {
                $attrs    = $cellMatch[1];
                $cellBody = $cellMatch[2];

                // Get cell reference (e.g. r="B5")
                preg_match('/\br="([A-Z]+)(\d+)"/', $attrs, $refM);
                if (!$refM) continue;
                $colIndex = xlColIndex($refM[1]);

                // Get type
                $type = '';
                if (preg_match('/\bt="([^"]*)"/', $attrs, $typeM)) {
                    $type = $typeM[1];
                }

                // Get value
                $value = null;
                if ($type === 's') {
                    // Shared string index
                    if (preg_match('/<v[^>]*>(\d+)<\/v>/', $cellBody, $vM)) {
                        $idx   = (int)$vM[1];
                        $value = $sharedStrings[$idx] ?? '';
                    }
                } elseif ($type === 'inlineStr') {
                    if (preg_match('/<t[^>]*>(.*?)<\/t>/s', $cellBody, $tM)) {
                        $value = htmlspecialchars_decode($tM[1]);
                    }
                } else {
                    if (preg_match('/<v[^>]*>(.*?)<\/v>/', $cellBody, $vM)) {
                        $raw   = $vM[1];
                        $value = is_numeric($raw)
                               ? ($raw == (int)$raw ? (int)$raw : (float)$raw)
                               : $raw;
                    }
                }

                $cells[$colIndex] = $value;
            }

            if (!empty($cells)) {
                $maxCol = max(array_keys($cells));
                $rowArr = array_fill(0, $maxCol + 1, null);
                foreach ($cells as $ci => $v) $rowArr[$ci] = $v;
                $rows[$rowIndex] = $rowArr;
            }
        }

        ksort($rows);
        $result[] = array_values($rows);
    }

    return $result;
}

/** Convert column letters to 0-based index. A=0, B=1, Z=25, AA=26 ... */
function xlColIndex($letters) {
    $letters = strtoupper($letters);
    $idx = 0;
    for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return $idx - 1;
}

/**
 * Pure-PHP ZIP reader — no ZipArchive needed.
 * Returns [ 'filename' => 'uncompressed_content', ... ]
 */
function purePhpZipRead($filepath) {
    $data = file_get_contents($filepath);
    if ($data === false) return [];

    $len     = strlen($data);
    $entries = [];

    // Find End of Central Directory (signature PK\x05\x06)
    $eocdPos = false;
    for ($i = $len - 22; $i >= max(0, $len - 65557); $i--) {
        if (substr($data, $i, 4) === "\x50\x4b\x05\x06") {
            $eocdPos = $i;
            break;
        }
    }
    if ($eocdPos === false) return [];

    $cdOffset = unpack('V', substr($data, $eocdPos + 16, 4))[1];
    $cdCount  = unpack('v', substr($data, $eocdPos + 10, 2))[1];

    $pos = $cdOffset;
    for ($i = 0; $i < $cdCount; $i++) {
        if (substr($data, $pos, 4) !== "\x50\x4b\x01\x02") break;

        $compression = unpack('v', substr($data, $pos + 10, 2))[1];
        $compSize    = unpack('V', substr($data, $pos + 20, 4))[1];
        $nameLen     = unpack('v', substr($data, $pos + 28, 2))[1];
        $extraLen    = unpack('v', substr($data, $pos + 30, 2))[1];
        $commentLen  = unpack('v', substr($data, $pos + 32, 2))[1];
        $localOffset = unpack('V', substr($data, $pos + 42, 4))[1];
        $name        = substr($data, $pos + 46, $nameLen);

        $pos += 46 + $nameLen + $extraLen + $commentLen;

        // Local file header
        $lPos      = $localOffset;
        if (substr($data, $lPos, 4) !== "\x50\x4b\x03\x04") continue;
        $lNameLen  = unpack('v', substr($data, $lPos + 26, 2))[1];
        $lExtraLen = unpack('v', substr($data, $lPos + 28, 2))[1];
        $dataStart = $lPos + 30 + $lNameLen + $lExtraLen;

        $compressed = substr($data, $dataStart, $compSize);

        if ($compression === 0) {
            $entries[$name] = $compressed;
        } elseif ($compression === 8) {
            $uncompressed = @gzinflate($compressed);
            if ($uncompressed !== false) {
                $entries[$name] = $uncompressed;
            }
        }
    }

    return $entries;
}
?>