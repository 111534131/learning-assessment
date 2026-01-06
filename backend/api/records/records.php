<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();

// 驗證登入
$user = requireAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // 獲取當前使用者的所有測驗記錄
    try {
        $query = "SELECT r.RecordID, r.ExamID, r.SubmittedAt, r.Score, r.TotalPoints, r.ManualGradeRequired, e.Title as ExamTitle, e.Duration
                  FROM exam_records r
                  JOIN exams e ON r.ExamID = e.ExamID
                  WHERE r.UserID = :user_id
                  ORDER BY r.SubmittedAt DESC";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['user_id']);
        $stmt->execute();

        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::success($records);
    } catch (PDOException $e) {
        Response::error('無法獲取成績記錄: ' . $e->getMessage());
    }
} else {
    Response::error('不支援的請求方法', 405);
}
