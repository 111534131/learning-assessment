<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();

// 只有學生可以查看統計
$user = requireRole(['STUDENT']);

try {
    // 1. 已完成測驗數量
    $completedQuery = "SELECT COUNT(*) as count FROM exam_records WHERE UserID = ?";
    $stmt = $db->prepare($completedQuery);
    $stmt->execute([$user['user_id']]);
    $completedCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 2. 待完成測驗數量（已發布但未作答的測驗）
    $pendingQuery = "SELECT COUNT(*) as count 
                     FROM exams e
                     WHERE e.IsPublished = 1
                     AND e.ExamID NOT IN (
                         SELECT DISTINCT ExamID FROM exam_records WHERE UserID = ?
                     )";
    $stmt = $db->prepare($pendingQuery);
    $stmt->execute([$user['user_id']]);
    $pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 3. 平均成績
    $avgQuery = "SELECT AVG(Score) as average FROM exam_records WHERE UserID = ? AND Score IS NOT NULL";
    $stmt = $db->prepare($avgQuery);
    $stmt->execute([$user['user_id']]);
    $avgResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $averageScore = $avgResult['average'] ? round(floatval($avgResult['average']), 1) : 0;

    Response::success([
        'pending_exams' => intval($pendingCount),
        'completed_exams' => intval($completedCount),
        'average_score' => $averageScore
    ]);
} catch (PDOException $e) {
    Response::error('無法獲取統計資料: ' . $e->getMessage());
}
