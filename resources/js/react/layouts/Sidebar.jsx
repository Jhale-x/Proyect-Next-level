import React from 'react';

const iconPaths = {
    house: 'M3 10.8 12 3l9 7.8v9.7a.5.5 0 0 1-.5.5h-6v-6h-5v6h-6a.5.5 0 0 1-.5-.5v-9.7Z',
    people: 'M8.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7-1a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM1 19a7.5 7.5 0 0 1 15 0v1H1v-1Zm14.7-5.7a6.3 6.3 0 0 1 7.3 6.2V20h-5v-1a9 9 0 0 0-2.3-5.7Z',
    book: 'M4 3h7a3 3 0 0 1 3 3v15a3 3 0 0 0-3-2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm16 0h-4v16h4a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Z',
    person: 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9a8 8 0 0 1 16 0H4Z',
    calendar: 'M7 2h2v3h6V2h2v3h3a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h3V2Zm13 8H4v10h16V10Zm-11 2h3v3H9v-3Z',
    mail: 'M2 5.5A2.5 2.5 0 0 1 4.5 3h15A2.5 2.5 0 0 1 22 5.5v13a2.5 2.5 0 0 1-2.5 2.5h-15A2.5 2.5 0 0 1 2 18.5v-13Zm2 .4 8 6.2 8-6.2H4Zm16 2.5-8 6.2-8-6.2v10.1h16V8.4Z',
    settings: 'M19.4 13a7.8 7.8 0 0 0 0-2l2-1.5-2-3.5-2.4 1a8.2 8.2 0 0 0-1.7-1L15 3h-4l-.4 3a8.2 8.2 0 0 0-1.7 1l-2.4-1-2 3.5L6.5 11a7.8 7.8 0 0 0 0 2l-2 1.5 2 3.5 2.4-1c.5.4 1.1.7 1.7 1l.4 3h4l.4-3c.6-.3 1.2-.6 1.7-1l2.4 1 2-3.5-2.1-1.5ZM13 15.5A3.5 3.5 0 1 1 13 8a3.5 3.5 0 0 1 0 7.5Z',
};

function Icon({ name }) {
    return <svg viewBox="0 0 24 24" aria-hidden="true"><path d={iconPaths[name] || iconPaths.house} /></svg>;
}

export default function Sidebar({ items = [], logo, navigationLabel = 'Navegación administrativa', open, onNavigate }) {
    const currentPath = window.location.pathname;
    const allItems = items.flatMap((item) => [item, ...(item.children || [])]);
    const activePath = allItems
        .map((item) => new URL(item.url, window.location.origin).pathname)
        .filter((path) => currentPath === path || currentPath.startsWith(`${path}/`))
        .sort((left, right) => right.length - left.length)[0];

    return (
        <aside className={`nl-sidebar${open ? ' is-open' : ''}`}>
            <a className="nl-sidebar__brand" href={items[0]?.url || '/admin/dashboard'} onClick={onNavigate}>
                <img src={logo} alt="Next Level School" />
                <strong>NEXT LEVEL SCHOOL</strong>
                <span>PUCALLPA</span>
            </a>
            <nav className="nl-sidebar__nav" aria-label={navigationLabel}>
                {items.map((item) => {
                    const itemPath = new URL(item.url, window.location.origin).pathname;
                    const active = itemPath === activePath;
                    const hasActiveChild = (item.children || []).some((child) => new URL(child.url, window.location.origin).pathname === activePath);
                    return (
                        <div key={item.label} className={`nl-sidebar__group${active || hasActiveChild ? ' is-active' : ''}`}>
                            <a href={item.url} onClick={onNavigate} className={`nl-sidebar__link${active ? ' is-active' : ''}`}>
                                <Icon name={item.icon} />
                                <span>{item.label}</span>
                                {(active || hasActiveChild) && <span className="nl-sidebar__chevron" aria-hidden="true">›</span>}
                            </a>
                            {item.children?.length > 0 && (active || hasActiveChild) && (
                                <div className="nl-sidebar__children">
                                    {item.children.map((child) => {
                                        const childPath = new URL(child.url, window.location.origin).pathname;
                                        return <a key={child.label} href={child.url} onClick={onNavigate} className={childPath === activePath ? 'is-active' : ''}>{child.label}</a>;
                                    })}
                                </div>
                            )}
                        </div>
                    );
                })}
            </nav>
            <div className="nl-sidebar__motto">
                <span className="nl-sidebar__mortar" aria-hidden="true">◆</span>
                <strong>EDUCACIÓN<br />EN EL PRÓXIMO NIVEL</strong>
                <i />
            </div>
        </aside>
    );
}
