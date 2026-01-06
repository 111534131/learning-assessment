
import React, { useState } from 'react';
import { User, UserRole, Question, Exam, ExamRecord, Difficulty } from './types';
import { MOCK_QUESTIONS, MOCK_USERS, APP_NAME, SQL_SCHEMA } from './constants';
import Layout from './components/Layout';
import Dashboard from './components/Dashboard';
import QuizPlayer from './components/QuizPlayer';
import { GeminiService } from './services/geminiService';
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Cell, PieChart, Pie } from 'recharts';

const App: React.FC = () => {
  const [user, setUser] = useState<User | null>(null);
  const [activeTab, setActiveTab] = useState('dashboard');
  const [loginId, setLoginId] = useState('');
  const [loginPwd, setLoginPwd] = useState('');
  const [loginError, setLoginError] = useState('');
  
  const [questions, setQuestions] = useState<Question[]>(MOCK_QUESTIONS);
  const [exams, setExams] = useState<Exam[]>([
    {
      id: 'e1',
      title: '計算機概論隨機測驗',
      duration: 30,
      attemptLimit: 3,
      randomCount: 5,
      createdBy: 'teacher',
      questions: MOCK_QUESTIONS,
      createdAt: new Date().toISOString()
    }
  ]);
  const [records, setRecords] = useState<ExamRecord[]>([]);
  const [isTakingExam, setIsTakingExam] = useState<Exam | null>(null);
  const [loading, setLoading] = useState(false);
  const [aiAnalysis, setAiAnalysis] = useState<string>("");

  const gemini = new GeminiService();

  const handleLogin = (e: React.FormEvent) => {
    e.preventDefault();
    const foundUser = MOCK_USERS.find(u => u.id === loginId && u.password === loginPwd);
    if (foundUser) {
      setUser(foundUser as User);
      setLoginError('');
      setActiveTab('dashboard');
    } else {
      setLoginError('帳號或密碼錯誤 (學生請用學號，老師用 teacher)');
    }
  };

  const handleLogout = () => {
    setUser(null);
    setLoginId('');
    setLoginPwd('');
    setIsTakingExam(null);
  };

  const handleFileUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files || files.length === 0) return;
    
    setLoading(true);
    // 模擬讀取並解析檔案
    setTimeout(() => {
      const newMockQuestions: Question[] = [
        {
          id: `f-${Date.now()}`,
          content: '這是從上傳檔案中自動解析出的題目範例？',
          options: ['選項1', '正確選項', '選項3', '選項4'],
          correctAnswer: 1,
          category: '匯入題目',
          difficulty: Difficulty.MEDIUM
        }
      ];
      setQuestions(prev => [...prev, ...newMockQuestions]);
      setLoading(false);
      alert(`成功讀取 ${files.length} 個檔案，已自動解析並加入題庫。`);
    }, 1500);
  };

  const handleExamComplete = (studentAnswers: number[]) => {
    if (!isTakingExam || !user) return;

    let correctCount = 0;
    const wrongIds: string[] = [];
    isTakingExam.questions.forEach((q, idx) => {
      if (q.correctAnswer === studentAnswers[idx]) {
        correctCount++;
      } else {
        wrongIds.push(q.id);
      }
    });

    const score = Math.round((correctCount / isTakingExam.questions.length) * 100);
    const newRecord: ExamRecord = {
      id: `rec-${Date.now()}`,
      studentId: user.id,
      studentName: user.username,
      examId: isTakingExam.id,
      examTitle: isTakingExam.title,
      score,
      totalQuestions: isTakingExam.questions.length,
      correctCount,
      answers: studentAnswers,
      timestamp: new Date().toISOString(),
      wrongQuestionIds: wrongIds
    };

    setRecords(prev => [newRecord, ...prev]);
    setIsTakingExam(null);
    setActiveTab('history');
  };

  if (!user) {
    return (
      <div className="min-h-screen bg-slate-900 flex items-center justify-center p-6">
        <div className="bg-white rounded-3xl p-10 w-full max-w-md shadow-2xl space-y-8">
          <div className="text-center space-y-2">
            <div className="inline-flex items-center justify-center w-16 h-16 bg-indigo-100 text-indigo-600 rounded-2xl text-2xl mb-2">
              <i className="fas fa-graduation-cap"></i>
            </div>
            <h1 className="text-2xl font-bold text-slate-800">{APP_NAME}</h1>
            <p className="text-slate-500">數位評量系統登入</p>
          </div>
          
          <form onSubmit={handleLogin} className="space-y-4">
            <div>
              <label className="block text-sm font-bold text-slate-700 mb-1">帳號 (學號/身分)</label>
              <input 
                type="text" 
                value={loginId}
                onChange={e => setLoginId(e.target.value)}
                placeholder="例如: 111534101"
                className="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-600 outline-none"
                required
              />
            </div>
            <div>
              <label className="block text-sm font-bold text-slate-700 mb-1">密碼</label>
              <input 
                type="password" 
                value={loginPwd}
                onChange={e => setLoginPwd(e.target.value)}
                placeholder="密碼"
                className="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-600 outline-none"
                required
              />
            </div>
            {loginError && <p className="text-red-500 text-xs">{loginError}</p>}
            <button 
              type="submit"
              className="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold transition-all shadow-lg"
            >
              登入系統
            </button>
          </form>
        </div>
      </div>
    );
  }

  return (
    <Layout user={user} onLogout={handleLogout} activeTab={activeTab} setActiveTab={setActiveTab}>
      {isTakingExam && (
        <QuizPlayer 
          exam={isTakingExam} 
          onComplete={handleExamComplete} 
          onCancel={() => setIsTakingExam(null)} 
        />
      )}

      {activeTab === 'dashboard' && (
        <Dashboard user={user} records={records} onQuickAction={setActiveTab} />
      )}

      {activeTab === 'bank' && (
        <div className="space-y-6">
          <div className="flex flex-wrap justify-between items-center gap-4">
            <h2 className="text-2xl font-bold text-slate-800">題庫管理中心</h2>
            <div className="flex gap-2">
               <label className="px-4 py-2 bg-emerald-600 text-white rounded-lg flex items-center gap-2 hover:bg-emerald-700 transition-colors cursor-pointer shadow-sm">
                <i className="fas fa-file-upload"></i> 批次匯入 (PDF/Excel/Word)
                <input type="file" multiple className="hidden" accept=".pdf,.xlsx,.xls,.docx,.csv" onChange={handleFileUpload} />
              </label>
              <button 
                onClick={() => gemini.generateQuestions("資訊科技", 5).then(qs => setQuestions(prev => [...prev, ...qs]))}
                className="px-4 py-2 bg-purple-600 text-white rounded-lg flex items-center gap-2 hover:bg-purple-700 transition-colors shadow-sm"
              >
                <i className="fas fa-wand-sparkles"></i> AI 出題助理
              </button>
            </div>
          </div>

          <div className="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <table className="w-full text-left">
              <thead className="bg-slate-50 border-b border-slate-100">
                <tr>
                  <th className="px-6 py-4 text-xs font-bold text-slate-500 uppercase">題目敘述</th>
                  <th className="px-6 py-4 text-xs font-bold text-slate-500 uppercase">分類</th>
                  <th className="px-6 py-4 text-xs font-bold text-slate-500 uppercase">難度</th>
                  <th className="px-6 py-4 text-xs font-bold text-slate-500 uppercase">操作</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {questions.map((q) => (
                  <tr key={q.id} className="hover:bg-slate-50 transition-colors">
                    <td className="px-6 py-4">
                      <p className="text-sm font-medium text-slate-800 truncate max-w-xs">{q.content}</p>
                    </td>
                    <td className="px-6 py-4">
                      <span className="px-2 py-1 bg-slate-100 rounded-md text-xs text-slate-600">{q.category}</span>
                    </td>
                    <td className="px-6 py-4">
                      <span className={`px-2 py-1 rounded-md text-xs font-bold ${
                        q.difficulty === Difficulty.EASY ? 'bg-green-100 text-green-700' :
                        q.difficulty === Difficulty.MEDIUM ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700'
                      }`}>
                        {q.difficulty}
                      </span>
                    </td>
                    <td className="px-6 py-4">
                      <button className="text-slate-300 hover:text-indigo-600 mr-3"><i className="fas fa-edit"></i></button>
                      <button onClick={() => setQuestions(qs => qs.filter(x => x.id !== q.id))} className="text-slate-300 hover:text-red-600"><i className="fas fa-trash"></i></button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {activeTab === 'exams' && (
        <div className="space-y-6">
           <div className="flex justify-between items-center">
            <h2 className="text-2xl font-bold text-slate-800">考卷設定與發布</h2>
            <button className="px-4 py-2 bg-indigo-600 text-white rounded-lg flex items-center gap-2 hover:bg-indigo-700 shadow-sm">
                <i className="fas fa-plus"></i> 新增考卷
            </button>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {exams.map(exam => (
              <div key={exam.id} className="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex flex-col">
                <div className="mb-4">
                  <h3 className="text-lg font-bold text-slate-800">{exam.title}</h3>
                  <div className="mt-4 grid grid-cols-2 gap-2">
                    <div className="text-xs bg-slate-50 p-2 rounded-lg text-slate-500">
                      <i className="fas fa-clock mr-1"></i> 限時: {exam.duration}m
                    </div>
                    <div className="text-xs bg-slate-50 p-2 rounded-lg text-slate-500">
                      <i className="fas fa-rotate-left mr-1"></i> 限次: {exam.attemptLimit}次
                    </div>
                    <div className="text-xs bg-slate-50 p-2 rounded-lg text-slate-500">
                      <i className="fas fa-shuffle mr-1"></i> 隨機: {exam.randomCount > 0 ? `${exam.randomCount}題` : '全部'}
                    </div>
                  </div>
                </div>
                <div className="flex gap-2 mt-auto">
                  <button className="flex-1 py-2 border border-slate-100 rounded-lg text-sm hover:bg-slate-50">設定</button>
                  <button className="flex-1 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold">查看成績</button>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {activeTab === 'take-exam' && (
        <div className="space-y-8">
          <h2 className="text-2xl font-bold text-slate-800">待完成測驗</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {exams.map(exam => {
              const userRecords = records.filter(r => r.examId === exam.id && r.studentId === user.id);
              const attemptsLeft = exam.attemptLimit - userRecords.length;
              
              return (
                <div key={exam.id} className="bg-white rounded-2xl shadow-lg border border-slate-100 overflow-hidden">
                  <div className="bg-indigo-600 p-6 text-white">
                    <h3 className="text-xl font-bold">{exam.title}</h3>
                    <p className="text-indigo-200 text-sm mt-1">目前已考：{userRecords.length} / {exam.attemptLimit} 次</p>
                  </div>
                  <div className="p-6">
                    <div className="flex justify-between mb-6 text-center border-b border-slate-50 pb-4">
                       <div>
                          <p className="font-bold text-slate-800">{exam.duration}</p>
                          <p className="text-[10px] text-slate-400">分鐘</p>
                       </div>
                       <div>
                          <p className="font-bold text-slate-800">{exam.randomCount || exam.questions.length}</p>
                          <p className="text-[10px] text-slate-400">總題數</p>
                       </div>
                       <div>
                          <p className="font-bold text-slate-800">{attemptsLeft}</p>
                          <p className="text-[10px] text-slate-400">剩餘次數</p>
                       </div>
                    </div>
                    <button 
                      disabled={attemptsLeft <= 0}
                      onClick={() => setIsTakingExam(exam)}
                      className={`w-full py-4 rounded-xl font-bold transition-all flex items-center justify-center gap-3 ${
                        attemptsLeft > 0 ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg' : 'bg-slate-100 text-slate-400 cursor-not-allowed'
                      }`}
                    >
                      {attemptsLeft > 0 ? (
                        <><i className="fas fa-play"></i> 進入考試室</>
                      ) : '已達應試次數上限'}
                    </button>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {activeTab === 'history' && (
        <div className="space-y-6">
          <h2 className="text-2xl font-bold text-slate-800">我的學習成績單</h2>
          {records.length > 0 ? (
            <div className="space-y-4">
              {records.map(record => (
                <div key={record.id} className="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between">
                  <div>
                    <h3 className="font-bold text-slate-800">{record.examTitle}</h3>
                    <p className="text-xs text-slate-400">{new Date(record.timestamp).toLocaleString()}</p>
                  </div>
                  <div className="text-right">
                    <p className={`text-2xl font-black ${record.score >= 60 ? 'text-green-500' : 'text-red-500'}`}>{record.score} <span className="text-xs font-normal">分</span></p>
                    <p className="text-[10px] text-slate-400">答對 {record.correctCount} / {record.totalQuestions} 題</p>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="p-20 text-center text-slate-300"><i className="fas fa-file-signature text-6xl mb-4"></i><p>尚未參加過任何測驗</p></div>
          )}
        </div>
      )}

      {activeTab === 'analytics' && (
        <div className="space-y-8">
           <h2 className="text-2xl font-bold text-slate-800">全班成績分析大數據</h2>
           <div className="bg-white p-8 rounded-2xl border border-slate-100 shadow-sm">
             <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={records}>
                    <XAxis dataKey="studentName" />
                    <YAxis />
                    <Tooltip />
                    <Bar dataKey="score" fill="#4f46e5" radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
             </div>
           </div>
        </div>
      )}

      {activeTab === 'sql' && (
        <div className="space-y-6">
          <h2 className="text-2xl font-bold text-slate-800">資管專題 - 資料庫結構定義</h2>
          <div className="bg-slate-900 rounded-2xl p-6 shadow-2xl overflow-x-auto">
            <pre className="text-indigo-300 font-mono text-xs leading-loose">
              <code>{SQL_SCHEMA}</code>
            </pre>
          </div>
        </div>
      )}
    </Layout>
  );
};

export default App;
