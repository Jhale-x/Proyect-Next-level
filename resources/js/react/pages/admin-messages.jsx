import React, { useEffect, useRef, useState } from 'react';
import './admin-messages.css';

async function requestJson(url, options = {}) {
    const { headers: extraHeaders, ...fetchOptions } = options;
    const response = await fetch(url, { credentials: 'same-origin', ...fetchOptions, headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...(extraHeaders || {}) } });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'No se pudo completar la solicitud.');
    return data;
}

export default function AdminMessages({ data }) {
    const base = data.messagesEndpoints.base;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const [course, setCourse] = useState(null), [salon, setSalon] = useState(null), [thread, setThread] = useState(null);
    const [salons, setSalons] = useState([]), [threads, setThreads] = useState([]), [messages, setMessages] = useState([]), [users, setUsers] = useState([]);
    const [search, setSearch] = useState(''), [draft, setDraft] = useState(''), [mode, setMode] = useState('closed');
    const [busy, setBusy] = useState(false), [error, setError] = useState('');
    const messageBox = useRef(null);

    useEffect(() => { if (messageBox.current) messageBox.current.scrollTop = messageBox.current.scrollHeight; }, [messages, mode]);

    async function openCourse(item) {
        setCourse(item); setSalon(null); setThread(null); setThreads([]); setError(''); setMode('inbox'); setBusy(true);
        try { setSalons(await requestJson(`${base}/curso/${item.id}/salones`)); }
        catch (e) { setError(e.message); }
        finally { setBusy(false); }
    }
    async function openSalon(item) {
        setSalon(item); setThread(null); setError(''); setMode('inbox'); setBusy(true);
        try { setThreads(await requestJson(`${base}/conversaciones/${item.id_curso_salon}`)); }
        catch (e) { setError(e.message); }
        finally { setBusy(false); }
    }
    async function openThread(item) {
        setThread(item); setError(''); setBusy(true); setMode('chat');
        try { setMessages(await requestJson(`${base}/chat/${salon.id_curso_salon}?${new URLSearchParams({ usuario: item.id, tipo: item.tipo })}`)); }
        catch (e) { setError(e.message); }
        finally { setBusy(false); }
    }
    async function openUsers() {
        setSearch(''); setError(''); setMode('users'); setBusy(true);
        try { setUsers(await requestJson(`${base}/usuarios/${salon.id_curso_salon}`)); }
        catch (e) { setError(e.message); }
        finally { setBusy(false); }
    }
    async function searchUsers(value) {
        setSearch(value);
        try { setUsers(await requestJson(`${base}/usuarios/${salon.id_curso_salon}?${new URLSearchParams({ q: value })}`)); }
        catch (e) { setError(e.message); }
    }
    async function selectUser(user) {
        setBusy(true); setError('');
        try {
            await requestJson(`${base}/iniciar`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ id_usuario: user.id, tipo: user.tipo, id_curso_salon: salon.id_curso_salon }) });
            await openThread(user);
        } catch (e) { setError(e.message); setBusy(false); }
    }
    async function sendMessage(event) {
        event.preventDefault();
        const content = draft.trim();
        if (!content || !thread || busy) return;
        setBusy(true); setError('');
        try {
            await requestJson(data.messagesEndpoints.reply, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ id_usuario: thread.id, tipo: thread.tipo, id_curso: course.id, id_curso_salon: salon.id_curso_salon, contenido: content }) });
            setDraft('');
            setMessages(await requestJson(`${base}/chat/${salon.id_curso_salon}?${new URLSearchParams({ usuario: thread.id, tipo: thread.tipo })}`));
        } catch (e) { setError(e.message); }
        finally { setBusy(false); }
    }
    function closeInbox() { setMode('closed'); setCourse(null); setSalon(null); setThread(null); setError(''); }

    return <div className="nl-messages">
        <header className="nl-messages__heading"><div><span>COMUNICACIÓN INSTITUCIONAL</span><h1>Mensajes</h1><p>Gestión de conversaciones del sistema</p></div></header>
        <section className="nl-messages__courses">{(data.courses || []).map(item => <button key={item.id} onClick={() => openCourse(item)}><span>▤</span><div><strong>{item.name}</strong><small>CURSO-{item.id}</small></div><b>›</b></button>)}{!data.courses?.length && <p>No hay cursos disponibles.</p>}</section>
        {mode !== 'closed' && <div className="nl-messages__overlay" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) closeInbox(); }}>
            <section className={`nl-messages__panel${mode === 'chat' ? ' is-chat' : ''}`} role="dialog" aria-modal="true" aria-label="Conversaciones">
                <header><div><small>{course?.name}{salon ? ` · ${salon.salon?.grado || 'N/A'} ${salon.salon?.seccion || ''}` : ''}</small><h2>{mode === 'users' ? 'Seleccionar usuario' : mode === 'chat' ? `Chat con ${thread?.nombre || `${thread?.tipo} #${thread?.id}`}` : salon ? 'Conversaciones' : 'Seleccionar salón'}</h2></div><button type="button" aria-label="Cerrar" onClick={closeInbox}>×</button></header>
                {error && <div className="nl-messages__error" role="alert">{error}</div>}
                <div className={`nl-messages__body${mode === 'chat' ? ' is-chat' : ''}`} ref={messageBox}>
                    {busy && <p className="nl-messages__empty">Cargando…</p>}
                    {!busy && mode === 'inbox' && !salon && (salons.length ? salons.map(item => <button className="nl-messages__row" key={item.id_curso_salon} onClick={() => openSalon(item)}><strong>{item.salon?.grado || 'N/A'} · {item.salon?.seccion || 'N/A'}</strong><span>Ver conversaciones</span></button>) : <p className="nl-messages__empty">No hay salones para este curso.</p>)}
                    {!busy && mode === 'inbox' && salon && (threads.length ? threads.map(item => <button className="nl-messages__row" key={`${item.tipo}-${item.id}`} onClick={() => openThread(item)}><strong>{item.nombre}</strong><span>{item.contenido}</span><small>{item.fecha}</small></button>) : <p className="nl-messages__empty">Sin conversaciones</p>)}
                    {mode === 'users' && <><input className="nl-messages__search" value={search} onChange={event => searchUsers(event.target.value)} placeholder="Buscar usuario…" aria-label="Buscar usuario" />{!busy && (users.length ? users.map(user => <button className="nl-messages__row" key={`${user.tipo}-${user.id}`} onClick={() => selectUser(user)}><strong>{user.nombre}</strong><span>{user.rol || (user.tipo === 'alumno' ? 'Alumno' : 'Personal')}</span></button>) : <p className="nl-messages__empty">No hay usuarios disponibles.</p>)}</>}
                    {mode === 'chat' && !busy && (messages.length ? messages.map(message => <article key={message.id} className={`nl-messages__bubble${message.emisor?.tipo === 'user' ? ' is-outgoing' : ''}`}><strong>{message.emisor?.name || 'Usuario'}</strong><p>{message.contenido}</p><small>{message.fecha}</small></article>) : <p className="nl-messages__empty">Inicia la conversación con un mensaje.</p>)}
                </div>
                <footer>
                    {mode === 'inbox' && salon && <button className="nl-messages__primary" onClick={openUsers}>＋ Nueva conversación</button>}
                    {mode === 'users' && <button className="nl-messages__secondary" onClick={() => setMode('inbox')}>Volver a conversaciones</button>}
                    {mode === 'chat' && <form onSubmit={sendMessage}><input value={draft} onChange={event => setDraft(event.target.value)} maxLength={2000} placeholder="Escribe un mensaje…" aria-label="Mensaje" /><button className="nl-messages__primary" disabled={!draft.trim() || busy} type="submit">Enviar</button></form>}
                </footer>
            </section>
        </div>}
    </div>;
}
