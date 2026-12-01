import React from 'react';
import { createRoot } from 'react-dom/client';
import MainLayout from './layouts/MainLayout';
import AdminInstitutional from './pages/admin/institucional';
import './layouts/layout.css';
import './pages/admin/institucional.css';

const rootElement = document.getElementById('admin-institutional-root');
const pageData = window.nextLevelAdminInstitutional || {};

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <MainLayout data={pageData}>
                <AdminInstitutional data={pageData} />
            </MainLayout>
        </React.StrictMode>,
    );
}
