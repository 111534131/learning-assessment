<?php

/**
 * 檢查登入狀態 API
 * GET /backend/api/auth/session.php
 */

session_start();

require_once '../../utils/response.php';

Response::setJsonHeader();

// 檢查是否已登入
if (!isset($_SESSION['user_id'])) {
    Response::error('未登入', 401);
}

// 回傳當前使用者資訊
Response::success([
    'user_id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'role' => $_SESSION['role'],
    'login_time' => $_SESSION['login_time'] ?? null
]);
