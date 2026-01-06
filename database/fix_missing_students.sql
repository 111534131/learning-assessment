-- 補上缺少的學生帳號 (129, 130, 131)
-- 在 phpMyAdmin 的 SQL 頁籤中執行此腳本

USE assessment_system;

-- 新增缺少的三個學生帳號
INSERT INTO users (UserID, Password, Username, Role) VALUES
('111534129', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生129', 'STUDENT'),
('111534130', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生130', 'STUDENT'),
('111534131', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生131', 'STUDENT');

-- 驗證結果
SELECT '新增完成！' AS Message;
SELECT COUNT(*) AS TotalStudents FROM users WHERE Role = 'STUDENT';
SELECT UserID, Username FROM users WHERE UserID IN ('111534129', '111534130', '111534131');
