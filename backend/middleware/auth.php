<?php

/**
 * 權限驗證中介層
 * 檢查使用者登入狀態與角色權限
 */

// 確保 session 已啟動
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * 檢查使用者是否已登入
 */
function requireAuth()
{
    if (!isset($_SESSION['user_id'])) {
        require_once __DIR__ . '/../utils/response.php';
        Response::unauthorized('請先登入');
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role']
    ];
}

/**
 * 檢查使用者角色
 */
function requireRole($allowedRoles)
{
    $user = requireAuth();

    if (!in_array($user['role'], $allowedRoles)) {
        require_once __DIR__ . '/../utils/response.php';
        Response::forbidden('您沒有權限執行此操作');
    }

    return $user;
}

/**
 * 檢查是否為管理員
 */
function requireAdmin()
{
    return requireRole(['ADMIN']);
}

/**
 * 檢查是否為教師
 */
function requireTeacher()
{
    return requireRole(['TEACHER', 'ADMIN']);
}

/**
 * 檢查是否為學生
 */
function requireStudent()
{
    return requireRole(['STUDENT']);
}

/**
 * 取得當前登入使用者資訊
 */
function getCurrentUser()
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role']
    ];
}

/**
 * 設定登入 Session
 */
function setAuthSession($userData)
{
    $_SESSION['user_id'] = $userData['UserID'];
    $_SESSION['username'] = $userData['Username'];
    $_SESSION['role'] = $userData['Role'];
    $_SESSION['login_time'] = time();
}

/**
 * 清除登入 Session
 */
function clearAuthSession()
{
    session_unset();
    session_destroy();
}
