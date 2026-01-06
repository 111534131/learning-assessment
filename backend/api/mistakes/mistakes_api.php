<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();

// 只有學生可以查看錯題
$user = requireRole(['STUDENT']);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // 獲取該學生所有答錯的題目
        $query = "SELECT DISTINCT
                    q.QuestionID,
                    q.QuestionType,
                    q.Content,
                    q.Options,
                    q.Answer,
                    q.Points,
                    q.Category,
                    e.Title as ExamTitle,
                    r.Answers as StudentAnswer,
                    r.SubmittedAt
                  FROM exam_records r
                  JOIN exams e ON r.ExamID = e.ExamID
                  JOIN exam_questions eq ON e.ExamID = eq.ExamID
                  JOIN questions q ON eq.QuestionID = q.QuestionID
                  LEFT JOIN hidden_mistakes hm ON r.UserID = hm.user_id AND q.QuestionID = hm.question_id
                  WHERE r.UserID = :user_id AND hm.id IS NULL
                  ORDER BY r.SubmittedAt DESC, q.QuestionID";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['user_id']);
        $stmt->execute();
        $allQuestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $mistakes = [];

        foreach ($allQuestions as $item) {
            $userAnswers = json_decode($item['StudentAnswer'], true) ?? [];
            $qid = $item['QuestionID'];

            // 檢查該題是否答錯
            if (isset($userAnswers[$qid])) {
                $userAns = $userAnswers[$qid];
                $correctAns = json_decode($item['Answer'], true);
                $isCorrect = false;

                if ($item['QuestionType'] === 'SINGLE_CHOICE' || $item['QuestionType'] === 'TRUE_FALSE') {
                    $isCorrect = ($userAns == $correctAns);
                } elseif ($item['QuestionType'] === 'MULTIPLE_CHOICE') {
                    if (is_array($userAns) && is_array($correctAns)) {
                        sort($userAns);
                        sort($correctAns);
                        $isCorrect = ($userAns == $correctAns);
                    }
                }
                // 簡答題不納入錯題本（需要人工評分）

                if (!$isCorrect && $item['QuestionType'] !== 'SHORT_ANSWER') {
                    $mistakes[] = [
                        'QuestionID' => $item['QuestionID'],
                        'QuestionType' => $item['QuestionType'],
                        'Content' => $item['Content'],
                        'Options' => json_decode($item['Options'], true),
                        'CorrectAnswer' => $correctAns,
                        'UserAnswer' => $userAns,
                        'Points' => $item['Points'],
                        'Category' => $item['Category'],
                        'ExamTitle' => $item['ExamTitle'],
                        'SubmittedAt' => $item['SubmittedAt']
                    ];
                }
            }
        }

        Response::success($mistakes);
    } catch (PDOException $e) {
        Response::error('無法獲取錯題記錄: ' . $e->getMessage());
    }
} else {
    Response::error('不支援的請求方法', 405);
}
