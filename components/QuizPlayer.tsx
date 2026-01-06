
import React, { useState, useEffect, useCallback } from 'react';
import { Question, Exam } from '../types';

interface QuizPlayerProps {
  exam: Exam;
  onComplete: (answers: number[]) => void;
  onCancel: () => void;
}

const QuizPlayer: React.FC<QuizPlayerProps> = ({ exam, onComplete, onCancel }) => {
  const [currentIdx, setCurrentIdx] = useState(0);
  const [answers, setAnswers] = useState<number[]>(new Array(exam.questions.length).fill(-1));
  const [timeLeft, setTimeLeft] = useState(exam.duration * 60);
  const [isCheatDetected, setIsCheatDetected] = useState(false);

  useEffect(() => {
    const timer = setInterval(() => {
      setTimeLeft(prev => {
        if (prev <= 1) {
          clearInterval(timer);
          handleSubmit();
          return 0;
        }
        return prev - 1;
      });
    }, 1000);

    const handleVisibilityChange = () => {
      if (document.hidden) {
        setIsCheatDetected(true);
      }
    };

    document.addEventListener('visibilitychange', handleVisibilityChange);
    return () => {
      clearInterval(timer);
      document.removeEventListener('visibilitychange', handleVisibilityChange);
    };
  }, []);

  const handleSubmit = useCallback(() => {
    onComplete(answers);
  }, [answers, onComplete]);

  const handleSelect = (optionIdx: number) => {
    const newAnswers = [...answers];
    newAnswers[currentIdx] = optionIdx;
    setAnswers(newAnswers);
  };

  const formatTime = (seconds: number) => {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return `${m}:${s.toString().padStart(2, '0')}`;
  };

  const currentQuestion = exam.questions[currentIdx];
  const progress = ((currentIdx + 1) / exam.questions.length) * 100;

  return (
    <div className="fixed inset-0 bg-slate-900 z-50 flex flex-col p-4 md:p-10">
      {/* Header */}
      <header className="flex items-center justify-between mb-8 max-w-4xl mx-auto w-full">
        <div className="flex items-center gap-4">
          <button onClick={onCancel} className="text-slate-400 hover:text-white transition-colors">
            <i className="fas fa-times text-xl"></i>
          </button>
          <h2 className="text-white text-xl font-bold">{exam.title}</h2>
        </div>
        <div className={`flex items-center gap-2 px-4 py-2 rounded-full font-mono text-lg ${timeLeft < 60 ? 'bg-red-500 text-white animate-pulse' : 'bg-slate-800 text-indigo-400'}`}>
          <i className="far fa-clock"></i>
          {formatTime(timeLeft)}
        </div>
      </header>

      {/* Main content */}
      <div className="flex-1 flex flex-col items-center justify-center max-w-4xl mx-auto w-full overflow-y-auto">
        <div className="w-full bg-white rounded-3xl p-8 shadow-2xl space-y-8">
          {/* Progress bar */}
          <div className="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
            <div className="bg-indigo-600 h-full transition-all duration-300" style={{ width: `${progress}%` }}></div>
          </div>

          {isCheatDetected && (
            <div className="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm flex gap-3">
              <i className="fas fa-triangle-exclamation text-lg"></i>
              <span>系統偵測到您切換視窗，這可能被視為作弊行為，請維持在測驗頁面。</span>
            </div>
          )}

          <div className="space-y-6">
            <div className="flex justify-between items-start">
              <span className="text-sm font-bold text-indigo-600 uppercase tracking-widest bg-indigo-50 px-3 py-1 rounded-full">
                問題 {currentIdx + 1} / {exam.questions.length}
              </span>
              <span className="text-sm text-slate-400">
                難度：{currentQuestion.difficulty}
              </span>
            </div>
            
            <h3 className="text-xl font-bold text-slate-800 leading-relaxed">
              {currentQuestion.content}
            </h3>

            {currentQuestion.codeSnippet && (
              <pre className="bg-slate-900 text-indigo-300 p-4 rounded-xl text-sm font-mono overflow-x-auto">
                <code>{currentQuestion.codeSnippet}</code>
              </pre>
            )}

            <div className="grid grid-cols-1 gap-4">
              {currentQuestion.options.map((opt, idx) => (
                <button
                  key={idx}
                  onClick={() => handleSelect(idx)}
                  className={`flex items-center gap-4 p-5 rounded-2xl border-2 transition-all text-left ${
                    answers[currentIdx] === idx 
                      ? 'border-indigo-600 bg-indigo-50 text-indigo-900 shadow-sm' 
                      : 'border-slate-100 bg-white text-slate-700 hover:border-slate-200 hover:bg-slate-50'
                  }`}
                >
                  <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold ${
                    answers[currentIdx] === idx ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'
                  }`}>
                    {String.fromCharCode(65 + idx)}
                  </div>
                  <span className="text-lg font-medium">{opt}</span>
                </button>
              ))}
            </div>
          </div>
        </div>

        {/* Footer controls */}
        <div className="w-full flex justify-between mt-8 pt-4">
          <button
            disabled={currentIdx === 0}
            onClick={() => setCurrentIdx(prev => prev - 1)}
            className="px-6 py-3 text-slate-400 hover:text-white disabled:opacity-30 disabled:cursor-not-allowed transition-colors flex items-center gap-2 font-bold"
          >
            <i className="fas fa-chevron-left"></i> 上一題
          </button>
          
          {currentIdx === exam.questions.length - 1 ? (
            <button
              onClick={handleSubmit}
              className="px-10 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-900/50 font-bold transition-all transform hover:scale-105"
            >
              完成並提交
            </button>
          ) : (
            <button
              onClick={() => setCurrentIdx(prev => prev + 1)}
              className="px-10 py-3 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-bold transition-all flex items-center gap-2"
            >
              下一題 <i className="fas fa-chevron-right"></i>
            </button>
          )}
        </div>
      </div>
    </div>
  );
};

export default QuizPlayer;
