import React from 'react';
import { createRoot } from 'react-dom/client';
import InstitutionalPage from './pages/institucional/institucional';
import './pages/institucional/institucional.css';

const rootElement = document.getElementById('public-institutional-root');
const pageData = window.nextLevelPublicInstitutional || {};

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <InstitutionalPage data={pageData} />
        </React.StrictMode>,
    );
}
