import React from 'react';
import { createRoot } from 'react-dom/client';
import MainLayout from './layouts/MainLayout';
import UserRegistration from './pages/admin/users';
import './layouts/layout.css';
import './pages/admin/users.css';

const rootElement = document.getElementById('admin-users-react-root');
const pageData = window.nextLevelAdminUsers || {};

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <MainLayout data={pageData}>
                <UserRegistration data={pageData} />
            </MainLayout>
        </React.StrictMode>,
    );
}
