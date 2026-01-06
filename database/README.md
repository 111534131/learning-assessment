# 資料庫說明文件

## 資料庫架構

本系統使用 MySQL 8.0+ 資料庫，名稱為 `assessment_system`。

## 安裝步驟

### 方法1：使用 phpMyAdmin

1. 開啟 XAMPP，啟動 Apache 和 MySQL
2. 瀏覽器開啟 `http://localhost/phpmyadmin`
3. 點選「匯入」頁籤
4. 選擇 `init.sql` 檔案並執行
5. （選填）匯入 `seed.sql` 建立測試資料

### 方法2：使用 MySQL 指令列

```bash
# 進入 MySQL
mysql -u root -p

# 執行初始化腳本
source C:/Users/chenggg/Desktop/self-learning-assessment-system/database/init.sql

# （選填）執行測試資料腳本
source C:/Users/chenggg/Desktop/self-learning-assessment-system/database/seed.sql
```

## 預設帳號

執行 `init.sql` 後會建立以下預設帳號：

| 角色 | 帳號 | 密碼 | 用戶名稱 |
|------|------|------|---------|
| 管理員 | admin | password | 系統管理員 |
| 教師 | teacher | password | 授課教師 |
| 學生 | 111534101-111534131 | password | 學生XXX |

> ⚠️ **安全提醒**：實際部署時請務必修改預設密碼！

## 資料表說明

### 1. users - 使用者資料表
儲存所有使用者的帳號資訊。

### 2. questions - 題庫表
儲存所有題目，支援四種題型：
- `SINGLE_CHOICE` - 單選題
- `MULTIPLE_CHOICE` - 複選題
- `TRUE_FALSE` - 是非題
- `SHORT_ANSWER` - 簡答題

### 3. exams - 測驗設定表
儲存測驗的基本設定（標題、時長、次數限制等）。

### 4. exam_questions - 測驗題目關聯表
記錄每個測驗包含哪些題目。

### 5. exam_records - 測驗成績記錄表
儲存學生的作答記錄與成績。

### 6. import_logs - 匯入記錄表
追蹤題目匯入的歷史記錄。

## 資料格式說明

### 題目 Answer 欄位格式

根據題型不同，`Answer` 欄位的 JSON 格式也不同：

**單選題 / 是非題：**
```json
0
```
（整數，代表正確選項索引）

**複選題：**
```json
[0, 2, 3]
```
（陣列，包含所有正確選項索引）

**簡答題：**
```json
{
  "referenceAnswer": "完整參考答案...",
  "keywords": ["關鍵字1", "關鍵字2"],
  "gradingCriteria": "評分標準說明"
}
```

### 成績記錄 Answers 欄位格式

```json
{
  "1": 0,              // 單選題：選項索引
  "2": [0, 2],         // 複選題：選項索引陣列
  "3": 1,              // 是非題：0或1
  "4": "學生的文字回答..." // 簡答題：文字
}
```
（key 為題目 ID，value 為學生的答案）

## 維護指令

### 查看資料庫使用狀況
```sql
SELECT 
    table_name AS '資料表',
    table_rows AS '記錄數',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS '大小(MB)'
FROM information_schema.TABLES
WHERE table_schema = 'assessment_system'
ORDER BY (data_length + index_length) DESC;
```

### 清空測試資料（保留結構）
```sql
TRUNCATE TABLE exam_records;
TRUNCATE TABLE exam_questions;
TRUNCATE TABLE import_logs;
DELETE FROM exams WHERE ExamID > 0;
DELETE FROM questions WHERE QuestionID > 0;
-- 重設 AUTO_INCREMENT
ALTER TABLE exams AUTO_INCREMENT = 1;
ALTER TABLE questions AUTO_INCREMENT = 1;
```

### 備份資料庫
```bash
mysqldump -u root -p assessment_system > backup_$(date +%Y%m%d).sql
```

## 效能優化建議

1. **定期分析資料表**
   ```sql
   ANALYZE TABLE questions, exams, exam_records;
   ```

2. **清理舊的匯入記錄**
   ```sql
   DELETE FROM import_logs WHERE Timestamp < DATE_SUB(NOW(), INTERVAL 3 MONTH);
   ```

3. **監控慢查詢**
   - 啟用 MySQL 慢查詢日誌
   - 定期檢查並優化慢查詢

## 疑難排解

### 匯入失敗
- 確認 MySQL 版本 >= 8.0
- 檢查字元編碼設定為 utf8mb4
- 確認有足夠的權限

### 學生帳號未建立
- 檢查 Stored Procedure 是否成功執行
- 手動執行 `CALL CreateStudentAccounts();`

### JSON 欄位錯誤
- 確認 MySQL 版本支援 JSON 資料型態
- 檢查 JSON 格式是否正確
