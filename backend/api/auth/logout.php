<?php

/**
 * 使用者登出 API
 * POST /backend/api/auth/logout.php
 */

session_start();

require_once '../../utils/response.php';

Response::setJsonHeader();

// 清除 Session
session_unset();
session_destroy();

Response::success(null, '登出成功');
