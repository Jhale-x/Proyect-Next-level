import React, { useState } from 'react';
import Sidebar from './Sidebar';
import Topbar from './Topbar';

export default function MainLayout({ data, children }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const toggleMenu = () => {
        if (window.innerWidth <= 850) setMenuOpen((open) => !open);
        else setSidebarCollapsed((collapsed) => !collapsed);
    };

    return (
        <div className={`nl-admin${sidebarCollapsed ? ' nl-admin--sidebar-collapsed' : ''}`}>
            <Sidebar items={data.navigation || []} logo={data.assets?.logo} navigationLabel={data.navigationLabel} open={menuOpen} onNavigate={() => setMenuOpen(false)} />
            {menuOpen && <button className="nl-admin__overlay" aria-label="Cerrar menú" onClick={() => setMenuOpen(false)} />}
            <div className="nl-admin__main">
                <Topbar user={data.user || {}} messagesUrl={data.links?.messages || data.navigation?.find((item) => item.label === 'Comunicaciones')?.url} searchPlaceholder={data.searchPlaceholder} logoutUrl={data.links?.logout} notificationsEnabled={data.notificationsEnabled !== false} onMenu={toggleMenu} />
                <main className="nl-admin__content">{children}</main>
            </div>
        </div>
    );
}
