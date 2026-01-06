
export enum UserRole {
  ADMIN = 'ADMIN',
  TEACHER = 'TEACHER',
  STUDENT = 'STUDENT'
}

export interface User {
  id: string;
  username: string;
  role: UserRole;
  password?: string;
  avatar?: string;
}

export enum Difficulty {
  EASY = 'EASY',
  MEDIUM = 'MEDIUM',
  HARD = 'HARD'
}

export interface Question {
  id: string;
  content: string;
  options: string[];
  correctAnswer: number;
  category: string;
  difficulty: Difficulty;
  codeSnippet?: string;
}

export interface Exam {
  id: string;
  title: string;
  duration: number;
  attemptLimit: number;
  randomCount: number; // 0 means all questions
  createdBy: string;
  questions: Question[];
  createdAt: string;
}

export interface ExamRecord {
  id: string;
  studentId: string;
  studentName: string;
  examId: string;
  examTitle: string;
  score: number;
  totalQuestions: number;
  correctCount: number;
  answers: number[];
  timestamp: string;
  wrongQuestionIds: string[];
}
