<?php

/**
 * 使用者登入 API
 * POST /backend/api/auth/login.php
 */

session_start();

require_once '../../config/database.php';
require_once '../../utils/response.php';

Response::setJsonHeader();

// 只接受 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('只接受 POST 請求', 405);
}

try {
    // 取得 POST 資料
    $input = Response::getJsonInput();

    // 驗證必填欄位
    $errors = Response::validateRequired($input, ['user_id', 'password']);
    if (!empty($errors)) {
        Response::validationError($errors);
    }

    $userId = trim($input['user_id']);
    $password = trim($input['password']);

    // 連接資料庫
    $database = new Database();
    $db = $database->getConnection();

    // 查詢使用者
    $query = "SELECT * FROM users WHERE UserID = :user_id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();

    $user = $stmt->fetch();

    // 檢查使用者是否存在
    if (!$user) {
        Response::error('帳號或密碼錯誤', 401);
    }

    // 驗證密碼
    if (!password_verify($password, $user['Password'])) {
        Response::error('帳號或密碼錯誤', 401);
    }

    // 設定 Session
    $_SESSION['user_id'] = $user['UserID'];
    $_SESSION['username'] = $user['Username'];
    $_SESSION['role'] = $user['Role'];
    $_SESSION['login_time'] = time();

    // 回傳使用者資訊（不包含密碼）
    Response::success([
        'user_id' => $user['UserID'],
        'username' => $user['Username'],
        'role' => $user['Role']
    ], '登入成功');
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    Response::serverError('登入失敗，請稍後再試');
}
