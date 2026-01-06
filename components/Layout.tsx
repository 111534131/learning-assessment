
import React from 'react';
import { User, UserRole } from '../types';

interface LayoutProps {
  user: User;
  onLogout: () => void;
  children: React.ReactNode;
  activeTab: string;
  setActiveTab: (tab: string) => void;
}

const Layout: React.FC<LayoutProps> = ({ user, onLogout, children, activeTab, setActiveTab }) => {
  const menuItems = [
    { id: 'dashboard', label: '總覽面板', icon: 'fa-chart-line', roles: [UserRole.ADMIN, UserRole.TEACHER, UserRole.STUDENT] },
    { id: 'bank', label: '題庫管理', icon: 'fa-database', roles: [UserRole.TEACHER, UserRole.ADMIN] },
    { id: 'exams', label: '考卷管理', icon: 'fa-file-invoice', roles: [UserRole.TEACHER, UserRole.ADMIN] },
    { id: 'take-exam', label: '參加測驗', icon: 'fa-pen-to-square', roles: [UserRole.STUDENT] },
    { id: 'history', label: '學習歷程', icon: 'fa-history', roles: [UserRole.STUDENT] },
    { id: 'analytics', label: '成績分析', icon: 'fa-square-poll-vertical', roles: [UserRole.TEACHER, UserRole.ADMIN] },
    { id: 'sql', label: '資料庫結構', icon: 'fa-code', roles: [UserRole.ADMIN, UserRole.TEACHER] },
  ];

  return (
    <div className="flex h-screen bg-slate-50 overflow-hidden">
      {/* Sidebar */}
      <aside className="w-64 bg-slate-900 text-white flex flex-col hidden md:flex">
        <div className="p-6 border-b border-slate-800">
          <h1 className="text-xl font-bold flex items-center gap-2">
            <i className="fas fa-graduation-cap text-indigo-400"></i>
            <span>數位評量系統</span>
          </h1>
        </div>
        <nav className="flex-1 p-4 overflow-y-auto">
          <div className="space-y-1">
            {menuItems.filter(item => item.roles.includes(user.role)).map((item) => (
              <button
                key={item.id}
                onClick={() => setActiveTab(item.id)}
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors ${
                  activeTab === item.id ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white'
                }`}
              >
                <i className={`fas ${item.icon} w-5`}></i>
                <span className="font-medium">{item.label}</span>
              </button>
            ))}
          </div>
        </nav>
        <div className="p-4 border-t border-slate-800 bg-slate-900">
          <div className="flex items-center gap-3 mb-4 px-2">
            <div className="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center font-bold text-white">
              {user.username[0]}
            </div>
            <div>
              <p className="text-sm font-semibold truncate">{user.username}</p>
              <p className="text-xs text-slate-500">{user.role}</p>
            </div>
          </div>
          <button
            onClick={onLogout}
            className="w-full flex items-center gap-3 px-4 py-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition-colors"
          >
            <i className="fas fa-sign-out-alt"></i>
            <span>登出系統</span>
          </button>
        </div>
      </aside>

      {/* Main Content */}
      <main className="flex-1 flex flex-col h-full overflow-hidden">
        {/* Header (Mobile) */}
        <header className="bg-white border-b h-16 flex items-center justify-between px-6 shrink-0 md:hidden">
           <h1 className="text-lg font-bold">數位評量系統</h1>
           <button onClick={onLogout} className="text-slate-400"><i className="fas fa-sign-out-alt"></i></button>
        </header>

        {/* Content Area */}
        <div className="flex-1 overflow-y-auto p-6 lg:p-10">
          {children}
        </div>
      </main>
    </div>
  );
};

export default Layout;
