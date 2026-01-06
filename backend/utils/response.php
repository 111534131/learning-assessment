<?php

/**
 * API 回應格式處理工具
 */

class Response
{
    /**
     * 回傳成功訊息
     */
    public static function success($data = null, $message = '操作成功', $code = 200)
    {
        http_response_code($code);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 回傳錯誤訊息
     */
    public static function error($message = '操作失敗', $code = 400, $errors = null)
    {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 回傳未授權錯誤
     */
    public static function unauthorized($message = '未授權訪問')
    {
        self::error($message, 401);
    }

    /**
     * 回傳權限不足錯誤
     */
    public static function forbidden($message = '權限不足')
    {
        self::error($message, 403);
    }

    /**
     * 回傳資源不存在錯誤
     */
    public static function notFound($message = '資源不存在')
    {
        self::error($message, 404);
    }

    /**
     * 回傳驗證錯誤
     */
    public static function validationError($errors, $message = '資料驗證失敗')
    {
        self::error($message, 422, $errors);
    }

    /**
     * 回傳伺服器錯誤
     */
    public static function serverError($message = '伺服器錯誤')
    {
        self::error($message, 500);
    }

    /**
     * 設定 JSON 回應標頭
     */
    public static function setJsonHeader()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');

        // 處理 OPTIONS 請求
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    /**
     * 取得 Request 的 JSON 資料
     */
    public static function getJsonInput()
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    /**
     * 驗證必填欄位
     */
    public static function validateRequired($data, $fields)
    {
        $errors = [];

        foreach ($fields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $errors[$field] = "{$field} 為必填欄位";
            }
        }

        return $errors;
    }
}
