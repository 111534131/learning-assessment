<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

// 驗證登入 (學生也可以看老師列表)
requireAuth();

$database = new Database();
$db = $database->getConnection();

try {
    // 取得所有身分是 TEACHER 的使用者
    $query = "SELECT UserID, Username FROM users WHERE Role = 'TEACHER' ORDER BY Username ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    Response::success($teachers);
} catch (PDOException $e) {
    Response::error('無法取得教師列表: ' . $e->getMessage());
}
