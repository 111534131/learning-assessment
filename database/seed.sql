-- 數位學習評量系統 - 測試資料
-- 建立範例題目、測驗與成績記錄

USE assessment_system;

-- ============================================
-- 1. 範例題目（涵蓋四種題型）
-- ============================================

-- 單選題範例
INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, ContentHash, CreatedBy) VALUES
('SINGLE_CHOICE', '以下何者是資料結構中的線性結構？', 
 '["陣列 (Array)", "樹狀結構 (Tree)", "圖 (Graph)", "雜湊表 (Hash Table)"]',
 '0', 1, '資料結構', 'EASY', MD5('線性結構陣列'), 'teacher'),

('SINGLE_CHOICE', '在物件導向程式設計中，何者是封裝 (Encapsulation) 的主要目的？',
 '["隱藏實作細節", "提高程式執行速度", "減少程式碼行數", "增加程式複雜度"]',
 '0', 1, '物件導向', 'MEDIUM', MD5('封裝目的'), 'teacher'),

('SINGLE_CHOICE', 'SQL 中的 SELECT DISTINCT 指令用途為何？',
 '["去除重複資料", "選擇特定欄位", "排序資料", "計算總和"]',
 '0', 1, '資料庫', 'EASY', MD5('SELECT DISTINCT'), 'teacher');

-- 複選題範例
INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, ContentHash, CreatedBy) VALUES
('MULTIPLE_CHOICE', '以下哪些是常見的排序演算法？（複選）',
 '["氣泡排序 (Bubble Sort)", "二元搜尋 (Binary Search)", "快速排序 (Quick Sort)", "合併排序 (Merge Sort)"]',
 '[0, 2, 3]', 2, '演算法', 'MEDIUM', MD5('排序演算法'), 'teacher'),

('MULTIPLE_CHOICE', '關於關聯式資料庫的正規化，以下敘述何者正確？（複選）',
 '["可以減少資料重複", "可以提高查詢效率", "第一正規化要求消除重複群組", "正規化層級越高越好"]',
 '[0, 2]', 2, '資料庫', 'HARD', MD5('正規化'), 'teacher');

-- 是非題範例
INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, ContentHash, CreatedBy) VALUES
('TRUE_FALSE', 'Stack 是一種「先進先出」(FIFO) 的資料結構。',
 '["對", "錯"]', '1', 1, '資料結構', 'EASY', MD5('Stack FIFO'), 'teacher'),

('TRUE_FALSE', 'Python 是一種編譯式程式語言。',
 '["對", "錯"]', '1', 1, '程式語言', 'EASY', MD5('Python 編譯'), 'teacher'),

('TRUE_FALSE', 'NoSQL 資料庫都不支援 JOIN 操作。',
 '["對", "錯"]', '1', 1, '資料庫', 'MEDIUM', MD5('NoSQL JOIN'), 'teacher');

-- 簡答題範例
INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, ContentHash, CreatedBy) VALUES
('SHORT_ANSWER', '請說明「Big O Notation」的意義，並舉例說明 O(n) 和 O(1) 的差異。',
 NULL,
 '{
   "referenceAnswer": "Big O Notation 用於描述演算法的時間複雜度。O(1) 代表常數時間，無論輸入大小如何，執行時間都是固定的，例如陣列的隨機存取。O(n) 代表線性時間，執行時間與輸入大小成正比，例如線性搜尋需要遍歷所有元素。",
   "keywords": ["時間複雜度", "演算法效率", "常數時間", "線性時間", "輸入大小"],
   "gradingCriteria": "需提及時間複雜度概念(2分)、正確解釋O(1)和O(n)(2分)、舉出適當例子(1分)"
 }',
 5, '演算法', 'HARD', MD5('Big O Notation'), 'teacher'),

('SHORT_ANSWER', '請解釋資料庫交易 (Transaction) 的 ACID 特性。',
 NULL,
 '{
   "referenceAnswer": "ACID 是資料庫交易必須滿足的四個特性：Atomicity (原子性) 確保交易完全執行或完全不執行、Consistency (一致性) 確保資料庫從一個一致狀態轉換到另一個一致狀態、Isolation (隔離性) 確保並發交易不會互相干擾、Durability (持久性) 確保已提交的交易永久保存。",
   "keywords": ["ACID", "原子性", "一致性", "隔離性", "持久性", "交易"],
   "gradingCriteria": "正確說明四個特性各1分，共4分；整體表達流暢度1分"
 }',
 5, '資料庫', 'HARD', MD5('ACID'), 'teacher');

-- 帶程式碼片段的題目
INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, CodeSnippet, ContentHash, CreatedBy) VALUES
('SINGLE_CHOICE', '以下 Python 程式碼的輸出結果為何？',
 '["[1, 2, 3, 4]", "[4, 3, 2, 1]", "[1, 4, 3, 2]", "錯誤"]',
 '1', 1, '程式語言', 'MEDIUM',
 'arr = [1, 2, 3, 4]\narr.reverse()\nprint(arr)',
 MD5('Python reverse'), 'teacher');

-- ============================================
-- 2. 範例測驗
-- ============================================
INSERT INTO exams (Title, Duration, AttemptLimit, RandomCount, IsPublished, CreatedBy) VALUES
('第一次平時測驗', 30, 2, 0, TRUE, 'teacher'),
('期中考試', 60, 1, 0, TRUE, 'teacher'),
('隨機練習測驗', 20, 99, 5, TRUE, 'teacher');

-- ============================================
-- 3. 測驗題目關聯
-- ============================================
-- 第一次平時測驗（包含單選、是非）
INSERT INTO exam_questions (ExamID, QuestionID, OrderNum) VALUES
(1, 1, 1), (1, 2, 2), (1, 6, 3), (1, 7, 4), (1, 10, 5);

-- 期中考試（包含所有題型）
INSERT INTO exam_questions (ExamID, QuestionID, OrderNum)
SELECT 2, QuestionID, QuestionID
FROM questions
WHERE QuestionID <= 9;

-- 隨機練習測驗會從題庫隨機抽取，不需要預先設定

-- ============================================
-- 4. 範例成績記錄（學生已完成的測驗）
-- ============================================
-- 學生 111534101 完成第一次平時測驗（純客觀題）
INSERT INTO exam_records (UserID, ExamID, Score, TotalPoints, AutoScore, ManualScore, Answers, ManualGradeRequired, SubmittedAt) VALUES
('111534101', 1, 4, 5, 4, 0,
 '{
   "1": 0,
   "2": 0,
   "6": 1,
   "7": 0,
   "10": 0
 }',
 FALSE, NOW());

-- 學生 111534102 完成期中考（含簡答題，待評分）
INSERT INTO exam_records (UserID, ExamID, Score, TotalPoints, AutoScore, ManualScore, Answers, ManualGradeRequired, SubmittedAt) VALUES
('111534102', 2, NULL, 20, 10, 0,
 '{
   "1": 0,
   "2": 1,
   "3": 0,
   "4": [0, 2, 3],
   "5": [0],
   "6": 1,
   "7": 1,
   "8": 1,
   "9": "Big O 是用來表示時間複雜度的符號。O(1) 表示常數時間，像是讀取陣列某個位置。O(n) 表示線性時間，像是搜尋陣列。",
   "10": "ACID 是 Atomicity、Consistency、Isolation、Durability 的縮寫，分別代表原子性、一致性、隔離性和持久性。"
 }',
 TRUE, NOW());

-- ============================================
-- 5. 匯入記錄範例
-- ============================================
INSERT INTO import_logs (UserID, FileName, FileType, TotalParsed, Imported, Skipped, Failed, Strategy) VALUES
('teacher', 'questions_ch1.csv', 'CSV', 10, 10, 0, 0, 'skip_duplicates'),
('teacher', 'questions_ch2.xlsx', 'Excel', 20, 15, 5, 0, 'skip_duplicates');

-- ============================================
-- 完成訊息
-- ============================================
SELECT '測試資料建立完成！' AS Message;
SELECT '題目總數：' AS Info, COUNT(*) AS Count FROM questions;
SELECT '測驗總數：' AS Info, COUNT(*) AS Count FROM exams;
SELECT '成績記錄：' AS Info, COUNT(*) AS Count FROM exam_records;
