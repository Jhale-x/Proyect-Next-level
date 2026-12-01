import React from 'react';

export default function Topbar({ user = {}, messagesUrl, searchPlaceholder, logoutUrl, notificationsEnabled = true, onMenu }) {
    const initials = (user.name || 'Administrador')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();

    return (
        <header className="nl-topbar">
            <button className="nl-topbar__menu" type="button" onClick={onMenu} aria-label="Abrir menú">
                <span /><span /><span />
            </button>
            <label className="nl-topbar__search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></svg>
                <input type="search" placeholder={searchPlaceholder || 'Buscar estudiantes, cursos, actividades...'} readOnly aria-label="Búsqueda disponible en los módulos" />
            </label>
            <div className="nl-topbar__right">
                {notificationsEnabled && messagesUrl ? <a className="nl-topbar__notification" href={messagesUrl} aria-label="Ir a comunicaciones">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" /></svg>
                </a> : <span className="nl-topbar__notification" role="img" aria-label="Notificaciones"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" /></svg></span>}
                <span className={`nl-topbar__divider${!notificationsEnabled || !messagesUrl ? ' is-muted' : ''}`} />
                <div className="nl-topbar__profile">
                    <span className="nl-topbar__avatar" aria-hidden="true">{initials}</span>
                    <span className="nl-topbar__identity"><strong>{user.name || 'Administrador'}</strong><small>{user.role || 'Administrador'}</small></span>
                    <details className="nl-topbar__menu-popover">
                        <summary aria-label="Opciones de cuenta">⌄</summary>
                        <form action={logoutUrl} method="post">
                            <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content || ''} />
                            <button type="submit">Cerrar sesión</button>
                        </form>
                    </details>
                </div>
            </div>
        </header>
    );
}
