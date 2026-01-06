<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$user = requireRole(['TEACHER', 'ADMIN']);
$method = $_SERVER['REQUEST_METHOD'];
$database = new Database();
$db = $database->getConnection();

if ($method === 'GET') {
    if (isset($_GET['record_id'])) {
        // 獲取單一提交詳情
        getRecordDetails($db, $_GET['record_id']);
    } elseif (isset($_GET['exam_id'])) {
        // 獲取測驗成績列表
        getExamGrades($db, $_GET['exam_id']);
    } else {
        Response::error('缺少參數');
    }
} elseif ($method === 'POST') {
    // 更新評分
    updateGrades($db, $user);
} else {
    Response::error('不支援的方法', 405);
}

function getExamGrades($db, $examId)
{
    try {
        $query = "SELECT r.RecordID, r.UserID, u.Username, r.Score, r.IsGraded, r.SubmittedAt
                  FROM exam_records r
                  JOIN users u ON r.UserID = u.UserID
                  WHERE r.ExamID = ?
                  ORDER BY r.SubmittedAt DESC";

        $stmt = $db->prepare($query);
        $stmt->execute([$examId]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::success($data);
    } catch (PDOException $e) {
        Response::error('資料庫錯誤: ' . $e->getMessage());
    }
}

function getRecordDetails($db, $recordId)
{
    try {
        // 1. 取得記錄基本資料
        $query = "SELECT r.*, e.Title as ExamTitle, u.Username 
                  FROM exam_records r
                  JOIN exams e ON r.ExamID = e.ExamID
                  JOIN users u ON r.UserID = u.UserID
                  WHERE r.RecordID = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$recordId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            Response::error('找不到記錄', 404);
        }

        // 解析 Answers JSON
        $userAnswers = json_decode($record['Answers'], true) ?? [];
        // 解析 Scores JSON (如有)
        $scores = isset($record['Scores']) ? json_decode($record['Scores'], true) : [];

        // 2. 取得題目詳細資料
        $qQuery = "SELECT q.QuestionID, q.QuestionType, q.Content, q.Points, q.Options, q.Answer, eq.OrderNum
                   FROM exam_questions eq
                   JOIN questions q ON eq.QuestionID = q.QuestionID
                   WHERE eq.ExamID = ?
                   ORDER BY eq.OrderNum ASC";
        $qStmt = $db->prepare($qQuery);
        $qStmt->execute([$record['ExamID']]);
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

        $details = [];
        foreach ($questions as $q) {
            $qid = $q['QuestionID'];
            $details[] = [
                'QuestionID' => $qid,
                'QuestionType' => $q['QuestionType'],
                'Content' => $q['Content'],
                'MaxPoints' => floatval($q['Points']),
                'UserAnswer' => $userAnswers[$qid] ?? null,
                'Score' => floatval($scores[$qid] ?? 0),
                'CorrectAnswer' => json_decode($q['Answer'], true),
                'Options' => json_decode($q['Options'], true)
            ];
        }

        Response::success([
            'record' => [
                'RecordID' => $record['RecordID'],
                'StudentName' => $record['Username'],
                'ExamTitle' => $record['ExamTitle'],
                'TotalScore' => $record['Score']
            ],
            'details' => $details
        ]);
    } catch (PDOException $e) {
        Response::error('資料庫錯誤: ' . $e->getMessage());
    }
}

function updateGrades($db, $user)
{
    $input = Response::getJsonInput();

    // 驗證
    if (!isset($input['record_id']) || !isset($input['grades'])) {
        Response::error('參數錯誤');
    }

    $recordId = $input['record_id'];
    $newGrades = $input['grades']; // Array of { question_id, score }

    try {
        $db->beginTransaction();

        // 1. 取得原始記錄
        $stmt = $db->prepare("SELECT Scores, Score FROM exam_records WHERE RecordID = ? FOR UPDATE");
        $stmt->execute([$recordId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            throw new Exception('找不到記錄');
        }

        $currentScores = json_decode($record['Scores'], true) ?? [];
        $totalScore = floatval($record['Score']);

        // 2. 更新分數
        foreach ($newGrades as $g) {
            $qid = $g['question_id'];
            $newScore = floatval($g['score']);

            // 扣除舊分，加上新分
            $oldScore = floatval($currentScores[$qid] ?? 0);
            $totalScore = $totalScore - $oldScore + $newScore;

            // 更新詳細分數
            $currentScores[$qid] = $newScore;
        }

        // 3. 寫回資料庫
        $updateStmt = $db->prepare("UPDATE exam_records 
                                    SET Scores = ?, Score = ?, IsGraded = TRUE, ManualGradeRequired = FALSE 
                                    WHERE RecordID = ?");
        $updateStmt->execute([
            json_encode($currentScores),
            $totalScore,
            $recordId
        ]);

        $db->commit();
        Response::success(['new_total' => $totalScore], '評分更新成功');
    } catch (Exception $e) {
        $db->rollBack();
        Response::error('更新失敗: ' . $e->getMessage());
    }
}
