-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- 主機： 127.0.0.1
-- 產生時間： 2026-01-06 15:31:01
-- 伺服器版本： 10.4.32-MariaDB
-- PHP 版本： 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 資料庫： `assessment_system`
--

-- --------------------------------------------------------

--
-- 資料表結構 `exams`
--

CREATE TABLE `exams` (
  `ExamID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `Duration` int(11) DEFAULT 60,
  `AttemptLimit` int(11) DEFAULT 1,
  `RandomCount` int(11) DEFAULT 0,
  `StartTime` datetime DEFAULT NULL,
  `EndTime` datetime DEFAULT NULL,
  `IsPublished` tinyint(1) DEFAULT 0,
  `CreatedBy` varchar(50) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `IsRandomOrder` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `exams`
--

INSERT INTO `exams` (`ExamID`, `Title`, `Duration`, `AttemptLimit`, `RandomCount`, `StartTime`, `EndTime`, `IsPublished`, `CreatedBy`, `CreatedAt`, `IsRandomOrder`) VALUES
(8, '123', 60, 11, 0, '2026-01-06 20:29:00', '2026-01-06 22:29:00', 1, 'teacher', '2026-01-06 12:29:36', 1);

-- --------------------------------------------------------

--
-- 資料表結構 `exam_questions`
--

CREATE TABLE `exam_questions` (
  `ExamID` int(11) NOT NULL,
  `QuestionID` int(11) NOT NULL,
  `OrderNum` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `exam_questions`
--

INSERT INTO `exam_questions` (`ExamID`, `QuestionID`, `OrderNum`) VALUES
(8, 1014, 1),
(8, 1015, 2);

-- --------------------------------------------------------

--
-- 資料表結構 `exam_records`
--

CREATE TABLE `exam_records` (
  `RecordID` int(11) NOT NULL,
  `UserID` varchar(50) DEFAULT NULL,
  `ExamID` int(11) DEFAULT NULL,
  `Score` decimal(5,2) DEFAULT NULL,
  `TotalPoints` int(11) DEFAULT NULL,
  `AutoScore` decimal(5,2) DEFAULT NULL,
  `ManualScore` decimal(5,2) DEFAULT 0.00,
  `Answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`Answers`)),
  `Scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`Scores`)),
  `ManualGradeRequired` tinyint(1) DEFAULT 0,
  `IsGraded` tinyint(1) DEFAULT 0,
  `GradedBy` varchar(50) DEFAULT NULL,
  `GradedAt` timestamp NULL DEFAULT NULL,
  `StartedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `SubmittedAt` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `exam_records`
--

INSERT INTO `exam_records` (`RecordID`, `UserID`, `ExamID`, `Score`, `TotalPoints`, `AutoScore`, `ManualScore`, `Answers`, `Scores`, `ManualGradeRequired`, `IsGraded`, `GradedBy`, `GradedAt`, `StartedAt`, `SubmittedAt`) VALUES
(1, '111534129', 8, 0.00, 20, 0.00, 0.00, '{\"1014\":\"0\",\"1015\":\"1\"}', NULL, 0, 1, NULL, NULL, '2026-01-06 12:44:43', '2026-01-06 12:44:43');

-- --------------------------------------------------------

--
-- 資料表結構 `hidden_mistakes`
--

CREATE TABLE `hidden_mistakes` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `question_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `hidden_mistakes`
--

INSERT INTO `hidden_mistakes` (`id`, `user_id`, `question_id`, `created_at`) VALUES
(1, '111534129', 1014, '2026-01-06 14:23:14'),
(2, '111534129', 1015, '2026-01-06 14:30:17');

-- --------------------------------------------------------

--
-- 資料表結構 `import_logs`
--

CREATE TABLE `import_logs` (
  `LogID` int(11) NOT NULL,
  `UserID` varchar(50) DEFAULT NULL,
  `FileName` varchar(255) DEFAULT NULL,
  `FileType` varchar(20) DEFAULT NULL,
  `TotalParsed` int(11) DEFAULT NULL,
  `Imported` int(11) DEFAULT NULL,
  `Skipped` int(11) DEFAULT NULL,
  `Failed` int(11) DEFAULT NULL,
  `Strategy` enum('skip_duplicates','overwrite','import_all') DEFAULT NULL,
  `Timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `questions`
--

CREATE TABLE `questions` (
  `QuestionID` int(11) NOT NULL,
  `QuestionType` enum('SINGLE_CHOICE','MULTIPLE_CHOICE','TRUE_FALSE','SHORT_ANSWER') NOT NULL,
  `Content` text NOT NULL,
  `Options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`Options`)),
  `Answer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`Answer`)),
  `Points` int(11) DEFAULT 1,
  `Category` varchar(100) DEFAULT NULL,
  `Difficulty` enum('EASY','MEDIUM','HARD') DEFAULT NULL,
  `CodeSnippet` text DEFAULT NULL,
  `ContentHash` varchar(32) DEFAULT NULL,
  `CreatedBy` varchar(50) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `questions`
--

INSERT INTO `questions` (`QuestionID`, `QuestionType`, `Content`, `Options`, `Answer`, `Points`, `Category`, `Difficulty`, `CodeSnippet`, `ContentHash`, `CreatedBy`, `CreatedAt`) VALUES
(1014, 'SINGLE_CHOICE', '下列敘述何者正確？　', '[\"獨資業主須負無限清償責任，但合夥不用　\",\"公司股東會擔心公司倒閉，須負無限清償責任　\",\"公司若想要永續經營較獨資容易　\"]', '1', 10, '123', NULL, NULL, '865e5b7daa47d7bb549c661e0f17bbbe', 'teacher', '2026-01-06 12:21:34'),
(1015, 'SINGLE_CHOICE', '有關代理問題何者正確？　', '[\"管理人員總是以股東的最佳利益為出發點行事　\",\"股東和債券持有人之間無利益衝突　\",\"若管理當局得到應有薪資獎勵就比較不會發生代理問題　\",\"合夥企業會發生代理問題。\"]', '0', 10, '123', NULL, NULL, 'c9f2a7d7054572b0795f783f171db3a8', 'teacher', '2026-01-06 12:21:34');

-- --------------------------------------------------------

--
-- 資料表結構 `users`
--

CREATE TABLE `users` (
  `UserID` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Username` varchar(100) NOT NULL,
  `Role` enum('ADMIN','TEACHER','STUDENT') NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `users`
--

INSERT INTO `users` (`UserID`, `Password`, `Username`, `Role`, `CreatedAt`) VALUES
('111534101', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生101', 'STUDENT', '2026-01-06 09:55:13'),
('111534102', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生102', 'STUDENT', '2026-01-06 09:55:13'),
('111534104', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生104', 'STUDENT', '2026-01-06 09:55:13'),
('111534105', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生105', 'STUDENT', '2026-01-06 09:55:13'),
('111534106', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生106', 'STUDENT', '2026-01-06 09:55:13'),
('111534107', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生107', 'STUDENT', '2026-01-06 09:55:13'),
('111534109', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生109', 'STUDENT', '2026-01-06 09:55:13'),
('111534110', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生110', 'STUDENT', '2026-01-06 09:55:13'),
('111534111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生111', 'STUDENT', '2026-01-06 09:55:13'),
('111534112', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生112', 'STUDENT', '2026-01-06 09:55:13'),
('111534113', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生113', 'STUDENT', '2026-01-06 09:55:13'),
('111534114', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生114', 'STUDENT', '2026-01-06 09:55:13'),
('111534115', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生115', 'STUDENT', '2026-01-06 09:55:13'),
('111534116', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生116', 'STUDENT', '2026-01-06 09:55:13'),
('111534117', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生117', 'STUDENT', '2026-01-06 09:55:13'),
('111534118', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生118', 'STUDENT', '2026-01-06 09:55:13'),
('111534119', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生119', 'STUDENT', '2026-01-06 09:55:13'),
('111534120', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生120', 'STUDENT', '2026-01-06 09:55:13'),
('111534121', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生121', 'STUDENT', '2026-01-06 09:55:13'),
('111534122', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生122', 'STUDENT', '2026-01-06 09:55:13'),
('111534123', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生123', 'STUDENT', '2026-01-06 09:55:13'),
('111534124', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生124', 'STUDENT', '2026-01-06 09:55:13'),
('111534125', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生125', 'STUDENT', '2026-01-06 09:55:13'),
('111534127', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生127', 'STUDENT', '2026-01-06 09:55:13'),
('111534128', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生128', 'STUDENT', '2026-01-06 09:55:13'),
('111534129', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生129', 'STUDENT', '2026-01-06 09:55:13'),
('111534130', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生130', 'STUDENT', '2026-01-06 09:55:13'),
('111534131', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '學生131', 'STUDENT', '2026-01-06 09:55:13'),
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系統管理員', 'ADMIN', '2026-01-06 09:55:13'),
('teacher', '$2y$10$/WSh1F6zVh.E9cQL3nF24O9jh3vWKv5TIZ1LJx1T5eZyLlHfZF7D.', '授課教師2', 'TEACHER', '2026-01-06 09:55:13');

--
-- 已傾印資料表的索引
--

--
-- 資料表索引 `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`ExamID`),
  ADD KEY `idx_published` (`IsPublished`),
  ADD KEY `idx_created_by` (`CreatedBy`);

--
-- 資料表索引 `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD PRIMARY KEY (`ExamID`,`QuestionID`),
  ADD KEY `QuestionID` (`QuestionID`);

--
-- 資料表索引 `exam_records`
--
ALTER TABLE `exam_records`
  ADD PRIMARY KEY (`RecordID`),
  ADD KEY `ExamID` (`ExamID`),
  ADD KEY `GradedBy` (`GradedBy`),
  ADD KEY `idx_user_exam` (`UserID`,`ExamID`),
  ADD KEY `idx_grading` (`ManualGradeRequired`);

--
-- 資料表索引 `hidden_mistakes`
--
ALTER TABLE `hidden_mistakes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_question` (`user_id`,`question_id`);

--
-- 資料表索引 `import_logs`
--
ALTER TABLE `import_logs`
  ADD PRIMARY KEY (`LogID`),
  ADD KEY `idx_user_time` (`UserID`,`Timestamp`);

--
-- 資料表索引 `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`QuestionID`),
  ADD UNIQUE KEY `ContentHash` (`ContentHash`),
  ADD KEY `CreatedBy` (`CreatedBy`),
  ADD KEY `idx_type` (`QuestionType`),
  ADD KEY `idx_category` (`Category`),
  ADD KEY `idx_difficulty` (`Difficulty`),
  ADD KEY `idx_hash` (`ContentHash`);

--
-- 資料表索引 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD KEY `idx_role` (`Role`);

--
-- 在傾印的資料表使用自動遞增(AUTO_INCREMENT)
--

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `exams`
--
ALTER TABLE `exams`
  MODIFY `ExamID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `exam_records`
--
ALTER TABLE `exam_records`
  MODIFY `RecordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `hidden_mistakes`
--
ALTER TABLE `hidden_mistakes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `import_logs`
--
ALTER TABLE `import_logs`
  MODIFY `LogID` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `questions`
--
ALTER TABLE `questions`
  MODIFY `QuestionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1016;

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`CreatedBy`) REFERENCES `users` (`UserID`) ON DELETE SET NULL;

--
-- 資料表的限制式 `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`ExamID`) REFERENCES `exams` (`ExamID`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_questions_ibfk_2` FOREIGN KEY (`QuestionID`) REFERENCES `questions` (`QuestionID`) ON DELETE CASCADE;

--
-- 資料表的限制式 `exam_records`
--
ALTER TABLE `exam_records`
  ADD CONSTRAINT `exam_records_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_records_ibfk_2` FOREIGN KEY (`ExamID`) REFERENCES `exams` (`ExamID`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_records_ibfk_3` FOREIGN KEY (`GradedBy`) REFERENCES `users` (`UserID`) ON DELETE SET NULL;

--
-- 資料表的限制式 `import_logs`
--
ALTER TABLE `import_logs`
  ADD CONSTRAINT `import_logs_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE SET NULL;

--
-- 資料表的限制式 `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`CreatedBy`) REFERENCES `users` (`UserID`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
