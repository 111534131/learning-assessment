
import { UserRole, Question, Difficulty } from './types';

export const APP_NAME = "數位學習評量系統";

// 生成學生清單
const generateStudents = () => {
  const students = [];
  const excluded = [103, 108, 126];
  for (let i = 101; i <= 131; i++) {
    if (!excluded.includes(i)) {
      const id = `111534${i}`;
      students.push({ id, username: `學生 ${id}`, role: UserRole.STUDENT, password: id });
    }
  }
  return students;
};

export const MOCK_USERS = [
  { id: 'admin', username: '管理員', role: UserRole.ADMIN, password: 'admin' },
  { id: 'teacher', username: '林老師', role: UserRole.TEACHER, password: 'teacher' },
  ...generateStudents()
];

export const MOCK_QUESTIONS: Question[] = [
  {
    id: 'q1',
    content: '下列哪一個是程式語言中的「迴圈」關鍵字？',
    options: ['if', 'while', 'return', 'const'],
    correctAnswer: 1,
    category: '程式設計',
    difficulty: Difficulty.EASY,
    codeSnippet: 'for(int i=0; i<10; i++) { ... }'
  },
  {
    id: 'q2',
    content: '在資料庫設計中，Primary Key 的主要作用是什麼？',
    options: ['節省空間', '唯一識別每一筆紀錄', '加密資料', '連結外鍵'],
    correctAnswer: 1,
    category: '資料庫',
    difficulty: Difficulty.MEDIUM
  }
];

export const SQL_SCHEMA = `
-- 數位學習評量系統 完整 SQL 建表指令
CREATE DATABASE IF NOT EXISTS assessment_system;
USE assessment_system;

CREATE TABLE users (
    UserID VARCHAR(50) PRIMARY KEY,
    Password VARCHAR(255) NOT NULL,
    Username VARCHAR(100) NOT NULL,
    Role ENUM('ADMIN', 'TEACHER', 'STUDENT') NOT NULL
);

INSERT INTO users (UserID, Password, Username, Role) VALUES 
('admin', 'admin', '系統管理員', 'ADMIN'),
('teacher', 'teacher', '授課教師', 'TEACHER');

-- 學生帳號 (111534101-111534131, 排除 103, 108, 126)
-- 您可以使用迴圈在資料庫工具中執行以下：
${MOCK_USERS.filter(u => u.role === 'STUDENT').map(u => `INSERT INTO users (UserID, Password, Username, Role) VALUES ('${u.id}', '${u.id}', '${u.username}', 'STUDENT');`).join('\n')}

CREATE TABLE questions (
    QuestionID INT AUTO_INCREMENT PRIMARY KEY,
    Content TEXT NOT NULL,
    Options JSON NOT NULL,
    Answer INT NOT NULL,
    Category VARCHAR(100),
    Difficulty ENUM('EASY', 'MEDIUM', 'HARD')
);

CREATE TABLE exams (
    ExamID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(255) NOT NULL,
    Duration INT DEFAULT 60,
    AttemptLimit INT DEFAULT 1,
    RandomCount INT DEFAULT 0,
    CreatedBy VARCHAR(50)
);

CREATE TABLE exam_records (
    RecordID INT AUTO_INCREMENT PRIMARY KEY,
    UserID VARCHAR(50),
    ExamID INT,
    Score DECIMAL(5, 2),
    Timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
`;
