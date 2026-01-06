
import React from 'react';
import { User, UserRole, ExamRecord } from '../types';

interface DashboardProps {
  user: User;
  records: ExamRecord[];
  onQuickAction: (tab: string) => void;
}

const Dashboard: React.FC<DashboardProps> = ({ user, records, onQuickAction }) => {
  const stats = [
    { label: '已完成測驗', value: records.length, icon: 'fa-check-circle', color: 'text-green-500', bg: 'bg-green-100' },
    { label: '平均分數', value: records.length > 0 ? (records.reduce((acc, r) => acc + r.score, 0) / records.length).toFixed(1) : 0, icon: 'fa-star', color: 'text-amber-500', bg: 'bg-amber-100' },
    { label: '最高分數', value: records.length > 0 ? Math.max(...records.map(r => r.score)) : 0, icon: 'fa-trophy', color: 'text-indigo-500', bg: 'bg-indigo-100' },
  ];

  return (
    <div className="space-y-8 animate-fadeIn">
      <header>
        <h2 className="text-2xl font-bold text-slate-800">歡迎回來，{user.username}</h2>
        <p className="text-slate-500 mt-1">
          {user.role === UserRole.STUDENT 
            ? '今天準備好迎接新的挑戰了嗎？檢查你的學習進度。' 
            : '系統運行正常，隨時可以管理題庫與學生表現。'}
        </p>
      </header>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {stats.map((stat, idx) => (
          <div key={idx} className="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
            <div className="flex items-center gap-4">
              <div className={`${stat.bg} ${stat.color} w-12 h-12 rounded-xl flex items-center justify-center text-xl`}>
                <i className={`fas ${stat.icon}`}></i>
              </div>
              <div>
                <p className="text-sm font-medium text-slate-500 uppercase tracking-wider">{stat.label}</p>
                <p className="text-2xl font-bold text-slate-900">{stat.value}</p>
              </div>
            </div>
          </div>
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div className="bg-white p-8 rounded-2xl shadow-sm border border-slate-100">
          <h3 className="text-lg font-bold text-slate-800 mb-6">快速捷徑</h3>
          <div className="grid grid-cols-2 gap-4">
            {user.role === UserRole.STUDENT ? (
              <>
                <button onClick={() => onQuickAction('take-exam')} className="p-4 bg-indigo-50 text-indigo-700 rounded-xl hover:bg-indigo-100 transition-colors text-left flex flex-col gap-2">
                  <i className="fas fa-pen-to-square text-lg"></i>
                  <span className="font-semibold">參加新的測驗</span>
                </button>
                <button onClick={() => onQuickAction('history')} className="p-4 bg-emerald-50 text-emerald-700 rounded-xl hover:bg-emerald-100 transition-colors text-left flex flex-col gap-2">
                  <i className="fas fa-book-open text-lg"></i>
                  <span className="font-semibold">查看錯題本</span>
                </button>
              </>
            ) : (
              <>
                <button onClick={() => onQuickAction('bank')} className="p-4 bg-indigo-50 text-indigo-700 rounded-xl hover:bg-indigo-100 transition-colors text-left flex flex-col gap-2">
                  <i className="fas fa-plus text-lg"></i>
                  <span className="font-semibold">新增測驗題目</span>
                </button>
                <button onClick={() => onQuickAction('analytics')} className="p-4 bg-amber-50 text-amber-700 rounded-xl hover:bg-amber-100 transition-colors text-left flex flex-col gap-2">
                  <i className="fas fa-chart-bar text-lg"></i>
                  <span className="font-semibold">學生成績分析</span>
                </button>
              </>
            )}
          </div>
        </div>

        <div className="bg-white p-8 rounded-2xl shadow-sm border border-slate-100">
          <h3 className="text-lg font-bold text-slate-800 mb-6">最近活動</h3>
          <div className="space-y-4">
            {records.length > 0 ? (
              records.slice(0, 3).map((record, idx) => (
                <div key={idx} className="flex items-center justify-between p-3 rounded-lg hover:bg-slate-50 transition-colors">
                  <div className="flex items-center gap-4">
                    <div className="w-2 h-2 rounded-full bg-indigo-500"></div>
                    <div>
                      <p className="text-sm font-semibold text-slate-800">{record.examTitle}</p>
                      <p className="text-xs text-slate-400">{new Date(record.timestamp).toLocaleDateString()}</p>
                    </div>
                  </div>
                  <span className={`text-sm font-bold ${record.score >= 60 ? 'text-green-600' : 'text-red-600'}`}>
                    {record.score} 分
                  </span>
                </div>
              ))
            ) : (
              <p className="text-slate-400 text-sm italic py-4">目前尚無測驗紀錄。</p>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default Dashboard;
