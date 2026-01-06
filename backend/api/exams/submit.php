<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();
$user = requireRole(['STUDENT']); // 只有學生能提交

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method Not Allowed', 405);
}

// 獲取 JSON 輸入
$data = Response::getJsonInput();

// 驗證必要欄位
$errors = Response::validateRequired($data, ['exam_id', 'answers']);
if ($errors) Response::validationError($errors);

$examId = $data['exam_id'];
$studentAnswers = $data['answers']; // 格式: { "QuestionID": "UserAnswer" }

try {
    $db->beginTransaction();

    // 1. 檢查測驗有效性
    $stmt = $db->prepare("SELECT * FROM exams WHERE ExamID = ? AND IsPublished = 1");
    $stmt->execute([$examId]);
    $exam = $stmt->fetch();

    if (!$exam) Response::error('測驗不存在或未發布');

    // 檢查作答次數限制
    $attemptQuery = "SELECT COUNT(*) as AttemptCount FROM exam_records WHERE UserID = ? AND ExamID = ?";
    $attemptStmt = $db->prepare($attemptQuery);
    $attemptStmt->execute([$user['user_id'], $examId]);
    $attemptData = $attemptStmt->fetch(PDO::FETCH_ASSOC);
    $currentAttempts = $attemptData['AttemptCount'];

    if ($currentAttempts >= $exam['AttemptLimit']) {
        Response::error('已達作答次數上限 (' . $exam['AttemptLimit'] . ' 次)');
    }

    // 檢查時間限制 - 使用資料庫時間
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
        Response::error('測驗尚未開始');
    }
    if ($timeCheck['exam_status'] === 'ENDED') {
        Response::error('測驗已結束');
    }

    // 2. 獲取測驗的所有題目與標準答案
    $stmt = $db->prepare("
        SELECT q.QuestionID, q.QuestionType, q.Answer, q.Points 
        FROM exam_questions eq
        JOIN questions q ON eq.QuestionID = q.QuestionID
        WHERE eq.ExamID = ?
    ");
    $stmt->execute([$examId]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalScore = 0;
    $autoScore = 0;
    $totalPoints = 0;
    $manualGradeRequired = false;

    // 3. 評分邏輯
    foreach ($questions as $q) {
        $qid = $q['QuestionID'];
        $type = $q['QuestionType'];
        $points = floatval($q['Points']);
        $totalPoints += $points;

        // 學生該題的答案 (如果沒答則為 null)
        $userAns = isset($studentAnswers[$qid]) ? $studentAnswers[$qid] : null;

        // 簡答題 -> 需人工評分
        if ($type === 'SHORT_ANSWER') {
            $manualGradeRequired = true;
            continue;
        }

        // 客觀題 -> 自動評分
        $correctAnswer = json_decode($q['Answer'], true); // 資料庫存的是 JSON

        $isCorrect = false;

        if ($type === 'SINGLE_CHOICE' || $type === 'TRUE_FALSE') {
            // 單選/是非：直接比對字串或數值
            $isCorrect = ($userAns == $correctAnswer);
        } elseif ($type === 'MULTIPLE_CHOICE') {
            // 多選：比較陣列 (需排序後比較)
            if (is_array($userAns) && is_array($correctAnswer)) {
                sort($userAns);
                sort($correctAnswer);
                $isCorrect = ($userAns == $correctAnswer);
            }
        }

        if ($isCorrect) {
            $autoScore += $points;
        }
    }

    $totalScore = $autoScore; // 暫時總分等於自動評分，人工評分後會加上

    // 4. 儲存作答記錄
    $answersJson = json_encode($studentAnswers, JSON_UNESCAPED_UNICODE);

    // 檢查是否為作弊提交
    $isCheating = isset($data['is_cheating']) && $data['is_cheating'] === true;
    if ($isCheating) {
        $totalScore = 0; // 作弊直接給 0 分
    }

    $sql = "INSERT INTO exam_records 
            (UserID, ExamID, Score, TotalPoints, AutoScore, ManualScore, Answers, ManualGradeRequired, SubmittedAt) 
            VALUES (?, ?, ?, ?, ?, 0, ?, ?, NOW())";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        $user['user_id'],
        $examId,
        $totalScore,
        $totalPoints,
        $autoScore,
        $answersJson,
        $manualGradeRequired ? 1 : 0
    ]);

    $db->commit();

    Response::success([
        'score' => $totalScore,
        'auto_score' => $autoScore,
        'manual_grade_required' => $manualGradeRequired,
        'is_cheating' => $isCheating
    ], $isCheating ? '測驗提交成功（檢測到異常行為，分數為 0）' : '測驗提交成功');
} catch (Exception $e) {
    $db->rollBack();
    error_log("Submit Exam Error: " . $e->getMessage());
    Response::error('提交失敗: ' . $e->getMessage());
}
