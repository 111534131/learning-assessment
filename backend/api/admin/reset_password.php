<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

// 驗證管理員權限
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = Response::getJsonInput();

    if (empty($data['user_id']) || empty($data['new_password'])) {
        Response::error('缺少必要參數');
    }

    $targetUserId = $data['user_id'];
    $newPassword = $data['new_password'];

    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "UPDATE users SET Password = :password WHERE UserID = :user_id";
        $stmt = $db->prepare($query);
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':user_id', $targetUserId);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                Response::success([], '密碼重置成功');
            } else {
                Response::error('找不到該使用者或密碼無變更');
            }
        } else {
            Response::error('密碼重置失敗');
        }
    } catch (PDOException $e) {
        Response::error('資料庫錯誤: ' . $e->getMessage());
    }
} else {
    Response::error('Method Not Allowed', 405);
}
