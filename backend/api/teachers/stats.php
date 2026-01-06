<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();

// 只有教師可以查看統計
$user = requireRole(['TEACHER', 'ADMIN']);

try {
    // 1. 題庫總數
    $questionsQuery = "SELECT COUNT(*) as count FROM questions WHERE CreatedBy = ?";
    $stmt = $db->prepare($questionsQuery);
    $stmt->execute([$user['user_id']]);
    $questionsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 2. 測驗總數
    $examsQuery = "SELECT COUNT(*) as count FROM exams WHERE CreatedBy = ?";
    $stmt = $db->prepare($examsQuery);
    $stmt->execute([$user['user_id']]);
    $examsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 3. 待批改數量（需要人工評分且尚未評分的）
    $pendingQuery = "SELECT COUNT(*) as count 
                     FROM exam_records r
                     JOIN exams e ON r.ExamID = e.ExamID
                     WHERE e.CreatedBy = ? 
                     AND r.ManualGradeRequired = 1 
                     AND r.GradedBy IS NULL";
    $stmt = $db->prepare($pendingQuery);
    $stmt->execute([$user['user_id']]);
    $pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 4. 學生總數
    $studentsQuery = "SELECT COUNT(*) as count FROM users WHERE Role = 'STUDENT'";
    $stmt = $db->prepare($studentsQuery);
    $stmt->execute();
    $studentsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    Response::success([
        'total_questions' => intval($questionsCount),
        'total_exams' => intval($examsCount),
        'pending_grades' => intval($pendingCount),
        'total_students' => intval($studentsCount)
    ]);
} catch (PDOException $e) {
    Response::error('無法獲取統計資料: ' . $e->getMessage());
}
