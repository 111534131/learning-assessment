<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

// 驗證登入
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = Response::getJsonInput();

    // 驗證輸入
    if (empty($data['username'])) {
        Response::error('請輸入姓名');
    }

    $userId = $user['user_id'];
    $newUsername = $data['username'];
    $newPassword = isset($data['password']) && !empty($data['password']) ? $data['password'] : null;

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // 更新姓名
        if ($newPassword) {
            // 如果有新密碼，一起更新
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET Username = ?, Password = ? WHERE UserID = ?");
            $stmt->execute([$newUsername, $hashedPassword, $userId]);
        } else {
            // 只更新姓名
            $stmt = $db->prepare("UPDATE users SET Username = ? WHERE UserID = ?");
            $stmt->execute([$newUsername, $userId]);
        }

        $db->commit();

        // 更新 Session 中的姓名
        $_SESSION['username'] = $newUsername;

        Response::success([], '個人資料更新成功');
    } catch (PDOException $e) {
        $db->rollBack();
        Response::error('更新失敗: ' . $e->getMessage());
    }
} else {
    Response::error('Method Not Allowed', 405);
}
