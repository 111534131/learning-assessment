<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();
$user = requireRole(['STUDENT', 'TEACHER', 'ADMIN']);

if (!isset($_GET['exam_id'])) {
    Response::error('缺少 exam_id');
}

$examId = $_GET['exam_id'];

// 1. 獲取測驗資訊
$stmt = $db->prepare("SELECT * FROM exams WHERE ExamID = ?");
$stmt->execute([$examId]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    Response::error('找不到測驗', 404);
}

// 學生需要檢查測驗時間
if ($user['role'] === 'STUDENT') {
    // 檢查是否已發布
    if (!$exam['IsPublished']) {
        Response::error('測驗尚未發布', 403);
    }

    // 使用資料庫時間檢查，避免時區問題
    $timeCheckQuery = "SELECT 
        CASE 
            WHEN ? IS NOT NULL AND ? > NOW() THEN 'NOT_STARTED'
            WHEN ? IS NOT NULL AND ? < NOW() THEN 'ENDED'
            ELSE 'OPEN'
        END as exam_status";
    $timeStmt = $db->prepare($timeCheckQuery);
    $timeStmt->execute([
        $exam['StartTime'],
        $exam['StartTime'],
        $exam['EndTime'],
        $exam['EndTime']
    ]);
    $timeCheck = $timeStmt->fetch(PDO::FETCH_ASSOC);

    if ($timeCheck['exam_status'] === 'NOT_STARTED') {
        Response::error('測驗尚未開始', 403);
    }
    if ($timeCheck['exam_status'] === 'ENDED') {
        Response::error('測驗已結束', 403);
    }
}

// 2. 獲取題目列表
// 注意：學生端不應該回傳 Answer 欄位！
$fields = "q.QuestionID, q.QuestionType, q.Content, q.Options, q.Points, q.Category, q.CodeSnippet";
// 如果是老師或管理員預覽，可以回傳答案
if (in_array($user['role'], ['ADMIN', 'TEACHER'])) {
    $fields .= ", q.Answer";
}

$query = "
    SELECT $fields, eq.OrderNum
    FROM exam_questions eq
    JOIN questions q ON eq.QuestionID = q.QuestionID
    WHERE eq.ExamID = ?
    ORDER BY eq.OrderNum ASC
";

$stmt = $db->prepare($query);
$stmt->execute([$examId]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 解析 Options JSON
foreach ($questions as &$q) {
    if ($q['Options']) {
        $q['Options'] = json_decode($q['Options'], true);
    }
    // 如果有 Answer (老師端)，也解析
    if (isset($q['Answer']) && $q['Answer']) {
        $q['Answer'] = json_decode($q['Answer'], true);
    }

    // 確保 Points 是數字
    $q['Points'] = floatval($q['Points']);
}

Response::success([
    'exam' => [
        'title' => $exam['Title'],
        'duration' => intval($exam['Duration']),
        'start_time' => $exam['StartTime'],
        'end_time' => $exam['EndTime']
    ],
    'questions' => $questions
]);
