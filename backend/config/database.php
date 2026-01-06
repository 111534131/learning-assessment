<?php

/**
 * 資料庫連接配置類別
 * 提供 PDO 連接實例
 */

class Database
{
    private $host = 'localhost';
    private $db_name = 'assessment_system';
    private $username = 'root';
    private $password = ''; // XAMPP 預設無密碼，請根據實際情況修改
    private $charset = 'utf8mb4';

    public $conn;

    /**
     * 取得資料庫連接
     */
    public function getConnection()
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE utf8mb4_unicode_ci"
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            throw new Exception("資料庫連接失敗");
        }

        return $this->conn;
    }

    /**
     * 關閉連接
     */
    public function closeConnection()
    {
        $this->conn = null;
    }
}
