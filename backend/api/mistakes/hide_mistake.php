<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$user = requireRole(['STUDENT']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = Response::getJsonInput();

    if (empty($data['question_id'])) {
        Response::error('缺少必要參數');
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "INSERT IGNORE INTO hidden_mistakes (user_id, question_id) VALUES (:user_id, :question_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['user_id']);
        $stmt->bindParam(':question_id', $data['question_id']);

        if ($stmt->execute()) {
            Response::success([], '已成功移除題目');
        } else {
            Response::error('操作失敗');
        }
    } catch (PDOException $e) {
        Response::error('資料庫錯誤: ' . $e->getMessage());
    }
} else {
    Response::error('Method Not Allowed', 405);
}
