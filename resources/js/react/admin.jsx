import React from 'react';
import { createRoot } from 'react-dom/client';
import MainLayout from './layouts/MainLayout';
import Dashboard from './pages/admin/dashboard';
import './layouts/layout.css';
import './pages/admin/dashboard.css';

const rootElement = document.getElementById('admin-react-root');
const dashboardData = window.nextLevelAdminDashboard || {};

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <MainLayout data={dashboardData}>
                <Dashboard data={dashboardData} />
            </MainLayout>
        </React.StrictMode>,
    );
}
