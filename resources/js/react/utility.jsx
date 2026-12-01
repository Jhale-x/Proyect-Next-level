import React from 'react';
import { createRoot } from 'react-dom/client';
import './layouts/layout.css';
import MainLayout from './layouts/MainLayout';
import UtilityModule from './pages/utility-module';

const data = window.nextLevelUtilityModule || {};
const root = document.getElementById('next-level-utility-root');

if (root) createRoot(root).render(<MainLayout data={data}><UtilityModule data={data} /></MainLayout>);
