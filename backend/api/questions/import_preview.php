<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE)) {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '系統錯誤: ' . $error['message']]);
        exit;
    }
});

requireRole(['ADMIN', 'TEACHER']);

if (!extension_loaded('simplexml')) Response::error('伺服器未啟用 SimpleXML');
if (!isset($_FILES['file'])) Response::error('未上傳檔案');

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$tempDir = sys_get_temp_dir() . '/exam_import_' . uniqid();
if (!mkdir($tempDir, 0777, true)) Response::error('無法建立臨時目錄');

$zipPath = $tempDir . '/source.zip';
if (!move_uploaded_file($file['tmp_name'], $zipPath)) {
    rmdir_recursive($tempDir);
    Response::error('無法移動上傳檔案');
}

$rows = [];

try {
    if ($ext === 'csv') {
        $rows = parseCsv($zipPath);
    } elseif ($ext === 'xlsx' || $ext === 'docx') {
        if (!extractZip($zipPath, $tempDir)) throw new Exception("解壓縮失敗");

        if ($ext === 'xlsx') {
            $rows = parseXlsxFromDir($tempDir);
        } else {
            $rows = parseDocxFromDir($tempDir);
        }
    } else {
        throw new Exception('不支援的檔案格式');
    }
} catch (Exception $e) {
    rmdir_recursive($tempDir);
    Response::error('解析失敗: ' . $e->getMessage());
}

rmdir_recursive($tempDir);

if (empty($rows)) {
    Response::error("解析失敗: 未識別到題目。\n請確認檔案格式是否包含：\n1. 標準題號 (如 1. 題目...)\n2. 選項或答案 (如 (A)選項... 或 解:...)");
}

$header = $rows[0];
if (isset($header[0]) && (strtolower($header[0]) === 'type' || strpos($header[0], '題型') !== false)) array_shift($rows);

$questions = [];
foreach ($rows as $data) {
    if (empty($data) || empty($data[0])) continue;
    $data = array_pad($data, 8, '');

    $type = strtoupper(trim($data[0]));
    $content = trim($data[1]);
    $points = intval($data[2]);
    $options = [];
    $answer = null;

    if (in_array($type, ['SINGLE_CHOICE', 'MULTIPLE_CHOICE'])) {
        for ($i = 3; $i <= 6; $i++) if (trim($data[$i]) !== '') $options[] = trim($data[$i]);

        // Handle answer string
        $ansStr = trim(is_array($data[7]) ? implode(',', $data[7]) : $data[7]);

        if ($type === 'SINGLE_CHOICE') {
            $answer = intval($ansStr) - 1;
        } else {
            // Mapping for multiple choice "1,2" => [0,1]
            $parts = preg_split('/[,，\s]+/', $ansStr);
            $answer = array_map(function ($val) {
                return intval(trim($val)) - 1;
            }, $parts);
        }
    } elseif ($type === 'TRUE_FALSE') {
        $ansStr = strtolower(trim($data[7] ?? ''));
        $answer = in_array($ansStr, ['true', '1', 't', '正確', 'yes']) ? 'True' : 'False';
    } else {
        $answer = trim($data[7]);
    }

    $questions[] = [
        'type' => $type,
        'content' => $content,
        'points' => $points,
        'options' => $options,
        'answer' => $answer
    ];
}

Response::success($questions, '解析成功');

// --- Helper Functions ---

function extractZip($source, $dest)
{
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive;
        if ($zip->open($source) === TRUE) {
            $zip->extractTo($dest);
            $zip->close();
            return true;
        }
    }
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $cmd = "powershell -NoProfile -Command \"Expand-Archive -Path '$source' -DestinationPath '$dest' -Force\"";
        exec($cmd, $output, $returnVar);
        return $returnVar === 0;
    }
    return false;
}

function parseCsv($filepath)
{
    $rows = [];
    $handle = fopen($filepath, "r");
    if (!$handle) return [];
    $isFirst = true;
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if ($isFirst && isset($data[0]) && substr($data[0], 0, 3) === pack('CCC', 0xef, 0xbb, 0xbf)) $data[0] = substr($data[0], 3);
        $rows[] = $data;
    }
    fclose($handle);
    return $rows;
}

function parseXlsxFromDir($dir)
{
    $shared = [];
    if (file_exists($dir . '/xl/sharedStrings.xml')) {
        $xml = simplexml_load_file($dir . '/xl/sharedStrings.xml');
        foreach ($xml->si as $si) $shared[] = (string)$si->t;
    }
    if (!file_exists($dir . '/xl/worksheets/sheet1.xml')) throw new Exception("找不到工作表");
    $xml = simplexml_load_file($dir . '/xl/worksheets/sheet1.xml');
    $rows = [];
    foreach ($xml->sheetData->row as $row) {
        $rowData = [];
        foreach ($row->c as $cell) {
            $attr = (string)$cell['r'];
            $col = preg_replace('/[0-9]+/', '', $attr);
            $colIdx = 0;
            for ($i = 0; $i < strlen($col); $i++) $colIdx = $colIdx * 26 + (ord($col[$i]) - 64);
            $colIdx -= 1;
            while (count($rowData) < $colIdx) $rowData[] = '';
            $val = (string)$cell->v;
            if ((string)$cell['t'] === 's') $val = $shared[intval($val)] ?? '';
            $rowData[] = $val;
        }
        $rows[] = $rowData;
    }
    return $rows;
}

function parseDocxFromDir($dir)
{
    if (!file_exists($dir . '/word/document.xml')) throw new Exception("無法讀取 Word");
    $xml = simplexml_load_file($dir . '/word/document.xml');
    $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    // 1. Table Template Logic
    $trs = $xml->xpath('//w:tbl/w:tr');
    if (!empty($trs)) {
        $tempRows = [];
        $validMsg = false;
        foreach ($trs as $tr) {
            $r = [];
            foreach ($tr->xpath('w:tc') as $tc) {
                $t = '';
                foreach ($tc->xpath('.//w:t') as $tx) $t .= (string)$tx;
                $r[] = trim($t);
            }
            if (!empty(array_filter($r))) {
                if (in_array(strtoupper(trim($r[0] ?? '')), ['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER', 'TYPE', '題型'])) $validMsg = true;
                $tempRows[] = $r;
            }
        }
        if ($validMsg) return $tempRows;
    }

    // 2. Paragraph Parsing with Robust Regex
    $lines = [];
    foreach ($xml->xpath('//w:p') as $p) {
        $t = '';
        foreach ($p->xpath('.//w:t') as $tx) $t .= (string)$tx;
        $t = trim($t);
        if ($t !== '') $lines[] = $t;
    }
    if (empty($lines)) throw new Exception("文件內容為空");

    $questions = [];
    $currentQ = null;

    $reNum = '(?:\d+|[０-９]+)';
    $reSep = '[\.、．\s\。]';
    $reAlpha = '[A-Za-zＡ-Ｚａ-ｚ]';
    $reO = '[\(（\[\{\【]';
    $reC = '[\)）\]\}\】]';

    foreach ($lines as $line) {
        if (preg_match('/^(Chapter|Ch|Unit)\s*\d+/i', $line)) continue;
        if (preg_match('/^[一二三四五六七八九十]+、/', $line)) continue;
        if (preg_match('/(選擇題解答|簡答題解答)/u', $line)) continue;

        // Skip purely numeric lines but keep Question Number patterns
        // e.g. "1." is interesting, but "1" (page number) is not.
        if (preg_match('/^' . $reNum . '(\.' . $reNum . ')?$/u', trim($line))) continue;

        $newQ = null;

        // Type A: (C) 1. Question
        if (preg_match('/^\s*' . $reO . '\s*(' . $reAlpha . '+)\s*' . $reC . '\s*' . $reNum . $reSep . '\s*(.+)/u', $line, $matches)) {
            $newQ = [
                'type' => 'SINGLE_CHOICE',
                'content' => trim($matches[2]),
                'points' => 10,
                'options' => [],
                'answerRaw' => $matches[1]
            ];
        }
        // Type B: 1. Question
        elseif (preg_match('/^(' . $reNum . ')' . $reSep . '\s*(.+)/u', $line, $matches)) {
            if (!preg_match('/^' . $reNum . '[\.．]' . $reNum . '/', $line)) {
                $content = trim($matches[2]);
                $ansRaw = null;
                if (extractInlineAnswer($content, $cleaned, $extractedAns)) {
                    $content = $cleaned;
                    $ansRaw = $extractedAns;
                }
                $newQ = [
                    'type' => 'SINGLE_CHOICE',
                    'content' => $content,
                    'points' => 10,
                    'options' => [],
                    'answerRaw' => $ansRaw
                ];
            }
        }
        // Type C: (1) Question
        elseif (preg_match('/^' . $reO . '(' . $reNum . ')' . $reC . '\s*(.+)/u', $line, $matches)) {
            $content = trim($matches[2]);
            $ansRaw = null;
            if (extractInlineAnswer($content, $cleaned, $extractedAns)) {
                $content = $cleaned;
                $ansRaw = $extractedAns;
            }
            $newQ = [
                'type' => 'SINGLE_CHOICE',
                'content' => $content,
                'points' => 10,
                'options' => [],
                'answerRaw' => $ansRaw
            ];
        }

        if ($newQ) {
            if ($currentQ && isValidQuestion($currentQ)) $questions[] = finalizeQuestion($currentQ);
            $currentQ = $newQ;
            continue;
        }

        if (!$currentQ) continue;

        // Options
        if (preg_match('/^' . $reO . '?(' . $reAlpha . ')' . $reC . '?' . $reSep . '?(.+)/u', $line, $matches)) {
            $currentQ['options'][] = trim($matches[2]);
            continue;
        }

        // Answer Line
        if (preg_match('/(Answer|答案|Ans|解|解析)[:：\s]*(.*)/ui', $line, $matches)) {
            $ansContent = trim($matches[2]);
            if ($ansContent === '') $ansContent = '請見詳解';
            $currentQ['answerRaw'] = $ansContent;
            continue;
        }

        // Points
        if (preg_match('/(Points|Score|分數)[:：\s]*(\d+)/ui', $line, $matches)) {
            $currentQ['points'] = intval($matches[2]);
            continue;
        }

        // Continuation
        if (empty($currentQ['options']) && !isset($currentQ['answerRaw'])) {
            $currentQ['content'] .= "\n" . $line;
            if (extractInlineAnswer($currentQ['content'], $c, $a)) {
                $currentQ['content'] = $c;
                $currentQ['answerRaw'] = $a;
            }
        }
    }

    if ($currentQ && isValidQuestion($currentQ)) $questions[] = finalizeQuestion($currentQ);

    if (empty($questions)) {
        Response::error("解析失敗: 未識別到題目。\n請確認檔案格式是否包含：\n1. 標準題號 (如 1. 題目...)\n2. 選項或答案 (如 (A)選項... 或 解:...)");
    }

    foreach ($questions as $q) {
        $row = [$q['type'], $q['content'], $q['points']];
        for ($i = 0; $i < 4; $i++) $row[] = $q['options'][$i] ?? '';
        $row[] = $q['answer'];
        $rows[] = $row;
    }
    return $rows;
}

function extractInlineAnswer($text, &$cleaned, &$answer)
{
    if (preg_match('/^(.+?)\s*(?:Answer|答案|Ans|解|解析)[:：\s]+(.+)$/ui', $text, $matches)) {
        $cleaned = trim($matches[1]);
        $answer = trim($matches[2]);
        return true;
    }
    return false;
}

function isValidQuestion($q)
{
    if (!empty($q['options'])) return true;
    if (isset($q['answerRaw']) && trim($q['answerRaw']) !== '') return true;
    return false;
}

function finalizeQuestion($q)
{
    $q['points'] = $q['points'] ?? 10;
    $ans = $q['answerRaw'] ?? '';

    // Normalize Fullwidth Chars (Ａ->A)
    if (function_exists('mb_convert_kana')) {
        $ans = mb_convert_kana($ans, 'rn');
    } else {
        // Simple fallback
        $fw = ['Ａ', 'Ｂ', 'Ｃ', 'Ｄ', 'ａ', 'ｂ', 'ｃ', 'ｄ', '１', '２', '３', '４'];
        $hw = ['A', 'B', 'C', 'D', 'a', 'b', 'c', 'd', '1', '2', '3', '4'];
        $ans = str_replace($fw, $hw, $ans);
    }

    if (count($q['options']) > 0) {
        // Check for multiple chars "AC"
        if (preg_match('/^[A-Za-z]+$/', $ans) && strlen($ans) > 1) {
            $q['type'] = 'MULTIPLE_CHOICE';
        } else {
            $q['type'] = 'SINGLE_CHOICE';
        }

        $map = ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];

        if ($q['type'] === 'SINGLE_CHOICE') {
            if (isset($map[$ans])) $q['answer'] = $map[$ans];
            else $q['answer'] = intval($ans) > 0 ? intval($ans) : 0;
        } else {
            // Multiple choice
            $arr = [];
            for ($i = 0; $i < strlen($ans); $i++) {
                $char = strtoupper($ans[$i]);
                if (isset($map[$char])) $arr[] = $map[$char];
            }
            // ERROR FIX: Return string "1,2" not array
            $q['answer'] = implode(',', $arr);
        }
    } else {
        if (preg_match('/^(True|False|T|F|正確|錯誤|O|X)$/i', $ans)) {
            $q['type'] = 'TRUE_FALSE';
            $q['answer'] = $ans;
        } else {
            $q['type'] = 'SHORT_ANSWER';
            $q['answer'] = $ans;
        }
    }
    return $q;
}

function rmdir_recursive($dir)
{
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? rmdir_recursive("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}
