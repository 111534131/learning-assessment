<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

// 驗證管理員權限
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $database = new Database();
    $db = $database->getConnection();

    try {
        // 取得所有使用者，排除密碼欄位
        $query = "SELECT UserID, Username, Role, CreatedAt FROM users ORDER BY Role ASC, UserID ASC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::success($users);
    } catch (PDOException $e) {
        Response::error('無法取得使用者列表: ' . $e->getMessage());
    }
} else {
    Response::error('Method Not Allowed', 405);
}
