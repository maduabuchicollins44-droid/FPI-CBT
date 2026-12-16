<?php
// Minimal Excel (.xlsx) writer and reader. Needs the PHP "zip" extension (on in XAMPP).

function xlsx_col_letter($i) {            // 0 -> A, 25 -> Z, 26 -> AA
    $s = '';
    $i = (int) $i;
    while ($i >= 0) {
        $s = chr(65 + ($i % 26)) . $s;
        $i = intdiv($i, 26) - 1;
    }
    return $s;
}

function xlsx_col_index($ref) {            // "C5" -> 2
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
    $n = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $n = $n * 26 + (ord($letters[$i]) - 64);
    }
    return $n - 1;
}

function xlsx_clean($s) {
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s);
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

class XlsxWriter {
    private $sheets = array();

    // $rows: list of lists. $styleByRow: rowIndex (0-based) => 1 bold, 2 header (white on navy), 3 title
    public function addSheet($name, $rows, $widths = array(), $styleByRow = array()) {
        $name = preg_replace('/[\[\]\:\*\?\/\\\\]/', '', $name);
        $this->sheets[] = array('name' => substr($name, 0, 31), 'rows' => $rows, 'widths' => $widths, 'styles' => $styleByRow);
    }

    private function sheetXml($sh) {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        if ($sh['widths']) {
            $x .= '<cols>';
            foreach ($sh['widths'] as $i => $w) {
                $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) $w . '" customWidth="1"/>';
            }
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        foreach ($sh['rows'] as $ri => $row) {
            $x .= '<row r="' . ($ri + 1) . '">';
            $style = isset($sh['styles'][$ri]) ? (int) $sh['styles'][$ri] : 0;
            foreach (array_values($row) as $ci => $val) {
                if ($val === null || $val === '') {
                    if ($style === 2) {
                        $x .= '<c r="' . xlsx_col_letter($ci) . ($ri + 1) . '" s="2"/>';
                    }
                    continue;
                }
                $ref = xlsx_col_letter($ci) . ($ri + 1);
                $s = $style ? ' s="' . $style . '"' : '';
                if (is_int($val) || is_float($val)) {
                    $x .= '<c r="' . $ref . '"' . $s . '><v>' . $val . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . xlsx_clean($val) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData></worksheet>';
        return $x;
    }

    public function download($filename) {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            die('Could not create the Excel file (zip extension missing?).');
        }
        $n = count($this->sheets);
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $ct .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $ct .= '<Default Extension="xml" ContentType="application/xml"/>';
        $ct .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $ct .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rel = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 0; $i < $n; $i++) {
            $k = $i + 1;
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wb .= '<sheet name="' . xlsx_clean($this->sheets[$i]['name']) . '" sheetId="' . $k . '" r:id="rId' . $k . '"/>';
            $rel .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>';
            $zip->addFromString('xl/worksheets/sheet' . $k . '.xml', $this->sheetXml($this->sheets[$i]));
        }
        $ct .= '</Types>';
        $wb .= '</sheets></workbook>';
        $rel .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF2D2B65"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $root = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $zip->addFromString('[Content_Types].xml', $ct);
        $zip->addFromString('_rels/.rels', $root);
        $zip->addFromString('xl/workbook.xml', $wb);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rel);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->close();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-store');
        readfile($tmp);
        unlink($tmp);
        exit;
    }
}

// Reads the first sheet of an .xlsx file into a list of rows (list of strings). Returns null on failure.
function xlsx_read_rows($path) {
    if (!class_exists('ZipArchive')) {
        return null;
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }
    $shared = array();
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $sx = @simplexml_load_string($ss);
        if ($sx) {
            foreach ($sx->si as $si) {
                $t = '';
                if (isset($si->t)) {
                    $t = (string) $si->t;
                } else {
                    foreach ($si->r as $run) {
                        $t .= (string) $run->t;
                    }
                }
                $shared[] = $t;
            }
        }
    }
    $sheetXml = false;
    for ($i = 1; $i <= 10 && $sheetXml === false; $i++) {
        $sheetXml = $zip->getFromName('xl/worksheets/sheet' . $i . '.xml');
    }
    $zip->close();
    if ($sheetXml === false) {
        return null;
    }
    $x = @simplexml_load_string($sheetXml);
    if (!$x || !isset($x->sheetData)) {
        return null;
    }
    $rows = array();
    foreach ($x->sheetData->row as $row) {
        $cells = array();
        $max = -1;
        foreach ($row->c as $c) {
            $idx = xlsx_col_index((string) $c['r']);
            $type = (string) $c['t'];
            if ($type === 's') {
                $idxS = (int) $c->v;
                $v = isset($shared[$idxS]) ? $shared[$idxS] : '';
            } elseif ($type === 'inlineStr') {
                $v = '';
                if (isset($c->is->t)) {
                    $v = (string) $c->is->t;
                } elseif (isset($c->is->r)) {
                    foreach ($c->is->r as $run) {
                        $v .= (string) $run->t;
                    }
                }
            } else {
                $v = (string) $c->v;
            }
            $cells[$idx] = $v;
            $max = max($max, $idx);
        }
        $line = array();
        for ($k = 0; $k <= $max; $k++) {
            $line[] = isset($cells[$k]) ? $cells[$k] : '';
        }
        $rows[] = $line;
    }
    return $rows;
}

// Reads an uploaded .csv or .xlsx into a list of associative rows keyed by lowercase header names.
function read_table_upload($file) {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return array(null, 'The file could not be uploaded.');
    }
    $name = strtolower($file['name']);
    $lines = null;
    if (substr($name, -4) === '.csv') {
        $lines = array();
        $fh = fopen($file['tmp_name'], 'r');
        $first = true;
        while (($r = fgetcsv($fh)) !== false) {
            if ($first && isset($r[0])) {
                $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]);
                $first = false;
            }
            $lines[] = $r;
        }
        fclose($fh);
    } elseif (substr($name, -5) === '.xlsx') {
        $lines = xlsx_read_rows($file['tmp_name']);
        if ($lines === null) {
            return array(null, 'Could not read that Excel file. Save it as .xlsx or .csv and try again.');
        }
    } else {
        return array(null, 'Upload a .csv or .xlsx file.');
    }
    if (count($lines) < 2) {
        return array(null, 'The file has no data rows.');
    }
    $head = array();
    foreach ($lines[0] as $h) {
        $head[] = strtolower(trim((string) $h));
    }
    $out = array();
    for ($i = 1; $i < count($lines); $i++) {
        $assoc = array();
        $empty = true;
        foreach ($head as $k => $name2) {
            $val = isset($lines[$i][$k]) ? trim((string) $lines[$i][$k]) : '';
            if ($val !== '') {
                $empty = false;
            }
            if ($name2 !== '') {
                $assoc[$name2] = $val;
            }
        }
        if (!$empty) {
            $out[] = $assoc;
        }
    }
    return array($out, null);
}

function send_csv($filename, $rows) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}
