<?php
namespace Shuchkin;

/**
 *    SimpleXLSX php class
 *    MS Excel 2007 workbooks reader
 *
 * Copyright (c) 2012 - 2022 SimpleXLSX
 */
class SimpleXLSX
{
    public static $CF = [ // Cell formats
            'GENERAL' => 0,
            'INTEGER' => 1,
            'DECIMAL' => 2,
            'NUMERIC' => 2, // Numbers and fractionals
            'PERCENTAGE' => 9,
            'DATE' => 14,
            'TIME' => 16,
            'DATETIME' => 22,
            'TEXT' => 49
        ];
    const SCHEMA_REL_OFFICEDOCUMENT = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument';
    const SCHEMA_REL_SHAREDSTRINGS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings';
    const SCHEMA_REL_WORKSHEET = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet';
    const SCHEMA_REL_STYLES = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles';

    private $workbook;
    private $sheets;
    private $styles;
    private $hyperlinks;
    private $sharedStrings;
    private $dateMode;
    private $debug;
    private $activeSheet;
    private $cells;
    private $rows;
    private $sheetNames;
    private $sheetFiles;
    private $sheetMeta;
    private $bookStrings;
    private $bookStyles;
    private $bookHyperlinks;
    private $bookSheets;
    private $bookWorkbook;

    /**
     * SimpleXLSX constructor.
     * @param string $filename
     * @param bool $debug
     */
    public function __construct($filename, $debug = false)
    {
        $this->debug = $debug;
        $this->dateMode = false;
        $this->workbook = null;
        $this->sheets = [];
        $this->styles = [];
        $this->hyperlinks = [];
        $this->sharedStrings = null;
        $this->sheetNames = [];
        $this->sheetFiles = [];
        $this->sheetMeta = [];
        $this->bookStrings = null;
        $this->bookStyles = null;
        $this->bookHyperlinks = null;
        $this->bookSheets = null;
        $this->bookWorkbook = null;

        if ($filename && file_exists($filename)) {
            $this->workbook = new ZipArchive();
            if ($this->workbook->open($filename) === true) {
                $this->parse();
                return true;
            }
        }
        return false;
    }

    /**
     * Parse workbook
     */
    private function parse()
    {
        $this->bookWorkbook = $this->getEntryXML('xl/workbook.xml');
        $this->bookStrings = $this->getEntryXML('xl/sharedStrings.xml');
        $this->bookStyles = $this->getEntryXML('xl/styles.xml');

        // read relations
        $rels = $this->getEntryXML('xl/_rels/workbook.xml.rels');
        if ($rels) {
            foreach ($rels->Relationship as $rel) {
                $type = (string)$rel['Type'];
                $target = (string)$rel['Target'];
                $id = (string)$rel['Id'];

                if ($type === self::SCHEMA_REL_WORKSHEET) {
                    $this->sheetFiles['sheet' . $id] = 'xl/' . $target;
                }
            }
        }

        // read sheets
        if ($this->bookWorkbook && $this->bookWorkbook->sheets) {
            $this->bookSheets = $this->bookWorkbook->sheets->sheet;
            foreach ($this->bookSheets as $sheet) {
                $name = (string)$sheet['name'];
                $sheetId = (string)$sheet['sheetId'];
                $relId = (string)$sheet['id'];
                $this->sheetNames[] = $name;
                $this->sheetMeta[$name] = ['id' => $sheetId, 'rel' => $relId];
            }
        }

        // read shared strings
        if ($this->bookStrings && $this->bookStrings->si) {
            $this->sharedStrings = [];
            foreach ($this->bookStrings->si as $si) {
                $this->sharedStrings[] = (string)$si->t;
            }
        }

        // read styles
        if ($this->bookStyles) {
            if ($this->bookStyles->cellXfs && $this->bookStyles->cellXfs->xf) {
                foreach ($this->bookStyles->cellXfs->xf as $xf) {
                    $this->styles[] = [
                        'format' => (string)$xf['numFmtId'],
                        'align' => (string)$xf['applyAlignment']
                    ];
                }
            }
        }
    }

    /**
     * Get entry XML from ZIP
     * @param string $name
     * @return SimpleXMLElement|null
     */
    private function getEntryXML($name)
    {
        $data = $this->workbook->getFromName($name);
        if ($data === false) {
            return null;
        }
        return new SimpleXMLElement($data);
    }

    /**
     * Parse worksheet
     * @param string $sheetName
     * @return bool
     */
    public function parseSheet($sheetName = '')
    {
        if ($sheetName) {
            $index = array_search($sheetName, $this->sheetNames);
        } else {
            $index = 0;
        }

        if ($index === false) {
            return false;
        }

        $sheetId = 'sheet' . $this->sheetMeta[$this->sheetNames[$index]]['rel'];
        if (!isset($this->sheetFiles[$sheetId])) {
            return false;
        }

        $xml = $this->getEntryXML($this->sheetFiles[$sheetId]);
        if (!$xml) {
            return false;
        }

        $this->cells = [];
        $this->rows = [];
        $this->activeSheet = $index;

        // read hyperlinks
        if ($xml->hyperlinks && $xml->hyperlinks->hyperlink) {
            foreach ($xml->hyperlinks->hyperlink as $hyperlink) {
                $ref = (string)$hyperlink['ref'];
                $location = (string)$hyperlink['location'];
                $this->hyperlinks[$ref] = $location;
            }
        }

        // read rows
        if ($xml->sheetData && $xml->sheetData->row) {
            foreach ($xml->sheetData->row as $row) {
                $rowIndex = (int)$row['r'];
                $this->rows[$rowIndex] = [];

                if ($row->c) {
                    foreach ($row->c as $c) {
                        $cellRef = (string)$c['r'];
                        $cellType = (string)$c['t'];
                        $cellStyle = (int)$c['s'];

                        $value = '';
                        if ($c->v) {
                            $value = (string)$c->v;
                        }

                        // parse value
                        if ($cellType === 's' && $this->sharedStrings && isset($this->sharedStrings[(int)$value])) {
                            $value = $this->sharedStrings[(int)$value];
                        } elseif ($cellType === 'b') {
                            $value = (bool)$value;
                        } elseif ($cellType === 'e') {
                            $value = null;
                        } elseif ($cellType === 'str') {
                            // already string
                        } elseif ($cellType === 'inlineStr' && $c->is) {
                            if ($c->is->t) {
                                $value = (string)$c->is->t;
                            }
                        }

                        // format number
                        if (is_numeric($value)) {
                            if (isset($this->styles[$cellStyle])) {
                                $format = $this->styles[$cellStyle]['format'];
                                if ($format == 14 || $format == 15 || $format == 16 || $format == 17 || $format == 22) {
                                    // date format
                                    $date = $this->excel2timestamp($value);
                                    if ($date) {
                                        $value = date('Y-m-d H:i:s', $date);
                                    }
                                }
                            }
                        }

                        // get column and row from cell reference
                        preg_match('/([A-Z]+)(\d+)/', $cellRef, $matches);
                        $col = $matches[1];
                        $row = $matches[2];

                        $this->cells[$row][$col] = $value;
                        $this->rows[$rowIndex][] = $value;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Convert Excel timestamp to Unix timestamp
     * @param int $excelTimestamp
     * @return int|null
     */
    private function excel2timestamp($excelTimestamp)
    {
        if ($excelTimestamp <= 0) {
            return null;
        }
        // Unix timestamp for 1900-01-01
        $date1900 = -2208988800;
        $days = floor($excelTimestamp);
        $seconds = ($excelTimestamp - $days) * 86400;
        return $date1900 + ($days - 25569) * 86400 + $seconds;
    }

    /**
     * Get sheets count
     * @return int
     */
    public function sheetsCount()
    {
        return count($this->sheetNames);
    }

    /**
     * Get sheet names
     * @return array
     */
    public function sheetNames()
    {
        return $this->sheetNames;
    }

    /**
     * Get rows from active sheet
     * @return array
     */
    public function rows()
    {
        return $this->rows;
    }

    /**
     * Get rows from specified sheet
     * @param int $sheetIndex
     * @return array
     */
    public function rowsEx($sheetIndex = 0)
    {
        if ($this->activeSheet !== $sheetIndex) {
            $this->parseSheet($this->sheetNames[$sheetIndex]);
        }
        return $this->rows;
    }

    /**
     * Get value at specified cell
     * @param int $row
     * @param string $col
     * @return mixed|null
     */
    public function value($row, $col)
    {
        if (isset($this->cells[$row][$col])) {
            return $this->cells[$row][$col];
        }
        return null;
    }

    /**
     * Parse error
     * @return string|null
     */
    public static function parseError()
    {
        return 'Error parsing file';
    }

    /**
     * Parse file
     * @param string $filename
     * @param bool $debug
     * @return SimpleXLSX|bool
     */
    public static function parse($filename, $debug = false)
    {
        $xlsx = new self($filename, $debug);
        if ($xlsx->workbook) {
            return $xlsx;
        }
        return false;
    }
}