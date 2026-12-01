import React from 'react';
import { createRoot } from 'react-dom/client';
import MainLayout from './layouts/MainLayout';
import Courses from './pages/admin/courses';
import './layouts/layout.css';
import './pages/admin/courses.css';

const rootElement = document.getElementById('admin-courses-react-root');
const pageData = window.nextLevelAdminCourses || {};

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <MainLayout data={pageData}>
                <Courses data={pageData} />
            </MainLayout>
        </React.StrictMode>,
    );
}
