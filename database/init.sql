-- 數位學習評量系統 - 資料庫初始化腳本
-- 建立資料庫與所有資料表

CREATE DATABASE IF NOT EXISTS assessment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE assessment_system;

-- ============================================
-- 1. 使用者資料表
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    UserID VARCHAR(50) PRIMARY KEY,
    Password VARCHAR(255) NOT NULL,
    Username VARCHAR(100) NOT NULL,
    Role ENUM('ADMIN', 'TEACHER', 'STUDENT') NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (Role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. 題庫表（支援四種題型）
-- ============================================
CREATE TABLE IF NOT EXISTS questions (
    QuestionID INT AUTO_INCREMENT PRIMARY KEY,
    QuestionType ENUM('SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER') NOT NULL,
    Content TEXT NOT NULL,
    Options JSON, -- 選擇/是非題：['A','B','C','D']，簡答題：null
    Answer JSON NOT NULL, -- 格式依題型而異，詳見文件
    Points INT DEFAULT 1, -- 題目配分
    Category VARCHAR(100),
    Difficulty ENUM('EASY', 'MEDIUM', 'HARD'),
    CodeSnippet TEXT, -- 程式碼片段（選填）
    ContentHash VARCHAR(32) UNIQUE, -- 用於去重檢查
    CreatedBy VARCHAR(50), -- 建立者
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (CreatedBy) REFERENCES users(UserID) ON DELETE SET NULL,
    INDEX idx_type (QuestionType),
    INDEX idx_category (Category),
    INDEX idx_difficulty (Difficulty),
    INDEX idx_hash (ContentHash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. 測驗設定表
-- ============================================
CREATE TABLE IF NOT EXISTS exams (
    ExamID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(255) NOT NULL,
    Duration INT DEFAULT 60, -- 測驗時長（分鐘）
    AttemptLimit INT DEFAULT 1, -- 可考次數
    RandomCount INT DEFAULT 0, -- 隨機抽題數量（0表示全部）
    StartTime DATETIME, -- 開始時間（選填）
    EndTime DATETIME, -- 結束時間（選填）
    IsPublished BOOLEAN DEFAULT FALSE, -- 是否發布
    CreatedBy VARCHAR(50),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (CreatedBy) REFERENCES users(UserID) ON DELETE SET NULL,
    INDEX idx_published (IsPublished),
    INDEX idx_created_by (CreatedBy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. 測驗題目關聯表
-- ============================================
CREATE TABLE IF NOT EXISTS exam_questions (
    ExamID INT,
    QuestionID INT,
    OrderNum INT, -- 題目順序
    PRIMARY KEY (ExamID, QuestionID),
    FOREIGN KEY (ExamID) REFERENCES exams(ExamID) ON DELETE CASCADE,
    FOREIGN KEY (QuestionID) REFERENCES questions(QuestionID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. 測驗成績記錄表
-- ============================================
CREATE TABLE IF NOT EXISTS exam_records (
    RecordID INT AUTO_INCREMENT PRIMARY KEY,
    UserID VARCHAR(50),
    ExamID INT,
    Score DECIMAL(5, 2), -- 總成績
    TotalPoints INT, -- 總配分
    AutoScore DECIMAL(5, 2), -- 客觀題自動評分
    ManualScore DECIMAL(5, 2) DEFAULT 0, -- 簡答題人工評分
    Answers JSON, -- 學生作答內容
    ManualGradeRequired BOOLEAN DEFAULT FALSE, -- 是否需要人工評分
    GradedBy VARCHAR(50), -- 評分教師
    GradedAt TIMESTAMP NULL, -- 評分時間
    StartedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- 開始作答時間
    SubmittedAt TIMESTAMP NULL, -- 提交時間
    FOREIGN KEY (UserID) REFERENCES users(UserID) ON DELETE CASCADE,
    FOREIGN KEY (ExamID) REFERENCES exams(ExamID) ON DELETE CASCADE,
    FOREIGN KEY (GradedBy) REFERENCES users(UserID) ON DELETE SET NULL,
    INDEX idx_user_exam (UserID, ExamID),
    INDEX idx_grading (ManualGradeRequired)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. 匯入記錄表（追蹤題目匯入歷史）
-- ============================================
CREATE TABLE IF NOT EXISTS import_logs (
    LogID INT AUTO_INCREMENT PRIMARY KEY,
    UserID VARCHAR(50),
    FileName VARCHAR(255),
    FileType VARCHAR(20),
    TotalParsed INT,
    Imported INT,
    Skipped INT,
    Failed INT,
    Strategy ENUM('skip_duplicates', 'overwrite', 'import_all'),
    Timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES users(UserID) ON DELETE SET NULL,
    INDEX idx_user_time (UserID, Timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. 預設帳號 - 管理員與教師
-- ============================================
INSERT INTO users (UserID, Password, Username, Role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系統管理員', 'ADMIN'),
('teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '授課教師', 'TEACHER');
-- 預設密碼都是 'password'（使用 password_hash() 加密）
-- 實際使用時請修改為安全密碼！

-- ============================================
-- 8. 批次建立學生帳號
-- ============================================
-- 學號：111534101-111534131（排除 103, 108, 126）
-- 直接使用 INSERT 語句，確保所有學生帳號都能建立

INSERT INTO users (UserID, Password, Username, Role) VALUES
('111534101', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生101', 'STUDENT'),
('111534102', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生102', 'STUDENT'),
-- 排除 103
('111534104', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生104', 'STUDENT'),
('111534105', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生105', 'STUDENT'),
('111534106', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生106', 'STUDENT'),
('111534107', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生107', 'STUDENT'),
-- 排除 108
('111534109', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生109', 'STUDENT'),
('111534110', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生110', 'STUDENT'),
('111534111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生111', 'STUDENT'),
('111534112', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生112', 'STUDENT'),
('111534113', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生113', 'STUDENT'),
('111534114', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生114', 'STUDENT'),
('111534115', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生115', 'STUDENT'),
('111534116', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生116', 'STUDENT'),
('111534117', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生117', 'STUDENT'),
('111534118', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生118', 'STUDENT'),
('111534119', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生119', 'STUDENT'),
('111534120', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生120', 'STUDENT'),
('111534121', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生121', 'STUDENT'),
('111534122', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生122', 'STUDENT'),
('111534123', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生123', 'STUDENT'),
('111534124', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生124', 'STUDENT'),
('111534125', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生125', 'STUDENT'),
-- 排除 126
('111534127', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生127', 'STUDENT'),
('111534128', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生128', 'STUDENT'),
('111534129', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生129', 'STUDENT'),
('111534130', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生130', 'STUDENT'),
('111534131', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生131', 'STUDENT');

-- 預設密碼都是 'password'

-- ============================================
-- 完成訊息
-- ============================================
SELECT '資料庫初始化完成！' AS Message;
SELECT COUNT(*) AS TotalUsers FROM users;
SELECT Role, COUNT(*) AS Count FROM users GROUP BY Role;

