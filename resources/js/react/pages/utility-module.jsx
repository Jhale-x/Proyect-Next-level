import React, { useMemo, useState } from 'react';
import './utility-module.css';
import { StudentList, StudentDetail, StudentEdit, StaffList, StaffDetail, StaffEdit } from './admin-records';
import Qualifications from './qualifications';
import AdminMessages from './admin-messages';

const contacts = [
    ['Manuel Antonio Garay Rivera', '945412863'],
    ['Adel Brayan Macahuachi Zamudio', '944069117'],
    ['Sol Korianca Dávila Cruz', '985545461'],
    ['Alejandro Maldonado Perez', '994278446'],
    ['Gianmarco Garbozo Obregon', '931157445'],
];

function Icon({ kind }) {
    const paths = {
        support: <><path d="M4 13v-2a8 8 0 0 1 16 0v2" /><path d="M4 12H3a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h2v-6H4Zm16 0h1a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2v-6h1ZM8 20h5" /></>,
        book: <><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v17H6.5A2.5 2.5 0 0 0 4 21.5v-17Z" /><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20M8 6h8M8 10h8" /></>,
        building: <><path d="M3 21h18M5 21V5l7-3 7 3v16M9 8h1m4 0h1m-6 4h1m4 0h1m-6 4h1m4 0h1" /></>,
        search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    };
    return <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round">{paths[kind] || paths.book}</svg>;
}

function PageHeading({ eyebrow, title, description, action }) {
    return <header className="nl-utility__heading">
        <div><span>{eyebrow}</span><h1>{title}</h1>{description && <p>{description}</p>}</div>
        {action}
    </header>;
}

function Tools({ data }) {
    const admin = data.role === 'admin';
    return <div className="nl-utility">
        <PageHeading eyebrow="RECURSOS DEL SISTEMA" title="Herramientas" description={admin ? 'Gestión de recursos y utilitarios del sistema.' : null} />
        <section className="nl-utility__tool-grid" aria-label="Herramientas disponibles">
            <a className="nl-utility__tool-card nl-utility__tool-card--linked" href={data.links.support}>
                <span className="nl-utility__icon nl-utility__icon--red"><Icon kind="support" /></span>
                <span className="nl-utility__tool-copy"><strong>{admin ? 'Soporte Técnico' : 'Soporte'}</strong>{admin && <small>Enviar tickets o consultas</small>}</span>
                <span className="nl-utility__arrow" aria-hidden="true">›</span>
            </a>
            <div className="nl-utility__tool-card nl-utility__tool-card--muted">
                <span className="nl-utility__icon"><Icon kind="book" /></span>
                <span className="nl-utility__tool-copy"><strong>Documentación</strong>{admin && <small>Manuales de usuario (Próximamente)</small>}</span>
            </div>
        </section>
    </div>;
}

function Support({ data }) {
    return <div className="nl-utility">
        <PageHeading eyebrow="CENTRO DE AYUDA" title="Desarrolladores" action={<a className="nl-utility__back" href={data.links.supportBack}><span aria-hidden="true">←</span> Volver a herramientas</a>} />
        <section className="nl-utility__contact-grid" aria-label="Contactos de soporte">
            {contacts.map(([name, phone]) => <article className="nl-utility__contact-card" key={phone}>
                <img src="https://images.unsplash.com/photo-1500530855697-b586d89ba3ee" alt="" loading="lazy" />
                <div className="nl-utility__contact-body">
                    <span className="nl-utility__eyebrow">Soporte · Contacto</span>
                    <h2>{name}</h2>
                    <p><span className="nl-utility__availability" />Disponible</p>
                    <span className="nl-utility__phone"><span aria-hidden="true">☎</span>{phone}</span>
                </div>
            </article>)}
        </section>
    </div>;
}

function StudentDashboard({ data }) {
    const courses = data.courses || [];
    return <div className="nl-utility nl-dashboard">
        <PageHeading eyebrow="RESUMEN ACADÉMICO" title={`¡Bienvenido, ${data.studentName || data.user?.name || 'Alumno'}!`} description="Consulta tus cursos asignados." />
        <section className="nl-utility__panel">
            <div className="nl-utility__panel-heading"><div><h2>Mis cursos</h2><p>{courses.length} cursos asignados</p></div></div>
            {courses.length ? <div className="nl-dashboard__courses">{courses.map(course => <article className="nl-dashboard__course" key={course.id}>
                <span className="nl-utility__icon nl-utility__icon--red"><Icon kind="book" /></span>
                <div><h3>{course.name}</h3><p>Docente: {course.teacher || 'No asignado'}</p></div>
                <a href={data.links.courses}>Ver curso</a>
            </article>)}</div> : <div className="nl-utility__empty"><span className="nl-utility__empty-icon"><Icon kind="book" /></span><h3>Aún no tienes cursos</h3><p>Cuando se asignen cursos, aparecerán aquí.</p></div>}
        </section>
    </div>;
}

function TeacherDashboard({ data }) {
    const metrics = data.metrics || [];
    const courses = data.courses || [];
    const activities = data.recentActivities || [];
    return <div className="nl-utility nl-dashboard">
        <PageHeading eyebrow="PANEL DOCENTE" title="Dashboard Docente" description={`Bienvenido, ${data.user?.name || 'Docente'}. Aquí está el estado de tus cursos y actividades.`} action={<div className="nl-dashboard__actions"><a href={data.links.qualifications}>Calificaciones</a><a href={data.links.activity}>Actividades</a></div>} />
        <section className="nl-dashboard__metrics">{metrics.map(metric => <article className="nl-dashboard__metric" key={metric.label}><span>{metric.label}</span><strong>{metric.value}</strong></article>)}</section>
        <div className="nl-dashboard__columns">
            <section className="nl-utility__panel"><div className="nl-utility__panel-heading"><div><h2>Últimas actividades</h2><p>Actualizado</p></div></div>
                {activities.length ? <ul className="nl-dashboard__activity-list">{activities.map((activity, index) => <li key={`${activity.name}-${index}`}><div><strong>{activity.name}</strong><span>Curso: {activity.course}</span></div><time>{activity.date}</time></li>)}</ul> : <div className="nl-utility__empty"><p>No hay actividades recientes.</p></div>}
            </section>
            <section className="nl-utility__panel"><div className="nl-utility__panel-heading"><div><h2>Cursos asignados</h2><p>{courses.length} cursos</p></div></div>
                {courses.length ? <div className="nl-dashboard__course-list">{courses.map(course => <a key={course.id} href={data.links.courses}><span><strong>{course.name}</strong><small>ID {course.id}</small></span><b aria-hidden="true">›</b></a>)}</div> : <div className="nl-utility__empty"><p>No hay cursos asignados.</p></div>}
            </section>
        </div>
    </div>;
}

function Announcements({ data }) {
    const announcements = data.announcements || [];
    return <div className="nl-utility">
        <PageHeading eyebrow="COMUNICACIÓN INSTITUCIONAL" title="Página institucional" description={data.description} action={<span className="nl-utility__count">{announcements.length} anuncios</span>} />
        {announcements.length ? <section className="nl-utility__announcement-grid" aria-label="Anuncios institucionales">
            {announcements.map((announcement, index) => <article className="nl-utility__announcement-card" key={`${announcement.title}-${index}`}>
                {announcement.imageUrl && <img className="nl-utility__announcement-image" src={announcement.imageUrl} alt={announcement.title} loading="lazy" />}
                <div className="nl-utility__announcement-body">
                    <div className="nl-utility__announcement-meta"><span className="nl-utility__status"><span />{announcement.status}</span><time>{announcement.publishedAt}</time></div>
                    <h2>{announcement.title}</h2>
                    <p>{announcement.description}</p>
                    {announcement.content && <div className={`nl-utility__announcement-content${data.preserveContentLines ? ' is-multiline' : ''}`}>{announcement.content}</div>}
                </div>
            </article>)}
        </section> : <section className="nl-utility__panel nl-utility__empty"><span className="nl-utility__empty-icon">▤</span><h3>No hay anuncios disponibles</h3><p>{data.emptyMessage}</p></section>}
    </div>;
}

function localDate(dateString) {
    const [year, month, day] = dateString.split('-').map(Number);
    return new Date(year, month - 1, day);
}

function dateKey(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function courseColor(course = '') {
    const value = course.toLocaleLowerCase('es');
    const palette = [
        ['comunicaci', '#0d6efd'], ['matem', '#198754'], ['ciencia', '#0ea5e9'], ['social', '#f59e0b'],
        ['historia', '#d97706'], ['ética', '#7c3aed'], ['etica', '#7c3aed'], ['arte', '#ec4899'],
        ['ingl', '#06b6d4'], ['físic', '#ef4444'], ['fisic', '#ef4444'],
    ];
    return palette.find(([key]) => value.includes(key))?.[1] || '#6c757d';
}

function Calendar({ data }) {
    const selected = useMemo(() => localDate(data.selectedDate), [data.selectedDate]);
    const weekStart = new Date(selected);
    weekStart.setDate(weekStart.getDate() - ((weekStart.getDay() + 6) % 7));
    const week = Array.from({ length: 7 }, (_, index) => {
        const date = new Date(weekStart);
        date.setDate(weekStart.getDate() + index);
        return date;
    });
    const selectedKey = dateKey(selected);
    const activities = data.activities || [];
    const daily = activities.filter((activity) => activity.date === selectedKey);
    const untimed = daily.filter((activity) => !activity.time);
    const [view, setView] = useState('day');
    const moveDate = (date) => `${data.calendarUrl}?fecha=${dateKey(date)}`;
    const dateLabel = new Intl.DateTimeFormat('es-PE', { day: 'numeric', month: 'short', year: 'numeric' }).format(selected);
    const dayNames = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    const hourRows = Array.from({ length: 24 }, (_, hour) => daily.filter((activity) => Number(activity.time?.slice(0, 2)) === hour));

    const Event = ({ activity, weekItem = false }) => <div className={weekItem ? 'nl-calendar__week-event' : 'nl-calendar__event'} style={{ '--event-color': courseColor(activity.course) }} title={`${activity.course} · ${activity.title}`}>
        <strong>{activity.course}</strong><span>{activity.title}</span>{activity.time && !weekItem && <small>{activity.time.slice(0, 5)}</small>}
    </div>;

    return <div className="nl-utility nl-calendar">
        <PageHeading eyebrow="AGENDA ACADÉMICA" title="Calendario" />
        <section className="nl-utility__panel nl-calendar__panel">
            <div className="nl-calendar__toolbar">
                {data.newActivityUrl && <a className="nl-utility__back" href={data.newActivityUrl}>＋ Nueva actividad</a>}
                <strong className="nl-calendar__date-title">{dateLabel}</strong>
                <div className="nl-calendar__controls">
                    <div className="nl-calendar__toggle" role="group" aria-label="Vista del calendario">
                        <button type="button" className={view === 'day' ? 'is-active' : ''} onClick={() => setView('day')}>Día</button>
                        <button type="button" className={view === 'week' ? 'is-active' : ''} onClick={() => setView('week')}>Semana</button>
                    </div>
                    <a className="nl-calendar__step" href={moveDate(new Date(selected.getFullYear(), selected.getMonth(), selected.getDate() - 1))} aria-label="Día anterior">‹</a>
                    <a className="nl-calendar__today" href={moveDate(localDate(data.todayDate))}>Hoy</a>
                    <a className="nl-calendar__step" href={moveDate(new Date(selected.getFullYear(), selected.getMonth(), selected.getDate() + 1))} aria-label="Día siguiente">›</a>
                </div>
            </div>
            <nav className="nl-calendar__weekdays" aria-label="Días de la semana">
                {week.map((date, index) => <a key={dateKey(date)} href={moveDate(date)} className={dateKey(date) === selectedKey ? 'is-selected' : ''}>
                    <span>{dayNames[index]}</span><strong>{date.getDate()}</strong>
                </a>)}
            </nav>
            {view === 'day' ? <div className="nl-calendar__day-view">
                {untimed.length > 0 && <section className="nl-calendar__untimed"><h2>Actividades sin hora definida</h2>{untimed.map((activity, index) => <Event key={`${activity.title}-${index}`} activity={activity} />)}</section>}
                {hourRows.map((items, hour) => <div className="nl-calendar__hour-row" key={hour}><time>{String(hour).padStart(2, '0')}:00</time><div>{items.length ? items.map((activity, index) => <Event key={`${activity.title}-${index}`} activity={activity} />) : <small>Sin actividades</small>}</div></div>)}
            </div> : <div className="nl-calendar__week-view">{week.map((date, index) => {
                const items = activities.filter((activity) => activity.date === dateKey(date));
                return <section key={dateKey(date)}><a href={moveDate(date)} className={dateKey(date) === selectedKey ? 'is-selected' : ''}><span>{dayNames[index]}</span><strong>{date.getDate()}</strong></a><div>{items.length ? items.map((activity, itemIndex) => <Event key={`${activity.title}-${itemIndex}`} activity={activity} weekItem />) : <small>—</small>}</div></section>;
            })}</div>}
        </section>
    </div>;
}

function activityKind(activity) {
    const text = `${activity.title || ''} ${activity.description || ''}`.toLocaleLowerCase('es');
    if (['tarea', 'trabajo', 'proyecto', 'entrega'].some((word) => text.includes(word))) return { key: 'tarea', label: 'TAREA', tone: 'purple', icon: '📝' };
    if (['anuncio', 'comunicado', 'aviso'].some((word) => text.includes(word))) return { key: 'anuncio', label: 'ANUNCIO', tone: 'orange', icon: '📢' };
    return { key: 'comunicacion', label: 'COMUNICACION', tone: 'blue', icon: '💬' };
}

function Activities({ data }) {
    const [type, setType] = useState('all');
    const [period, setPeriod] = useState('all');
    const now = new Date();
    const filtered = useMemo(() => (data.activities || []).filter((activity) => {
        const kind = activityKind(activity).key;
        if (type !== 'all' && kind !== type) return false;
        if (period === 'all') return true;
        const [year, month, day] = activity.date.split('-').map(Number);
        const date = new Date(year, month - 1, day);
        if (period === 'today') return date.toDateString() === now.toDateString();
        if (period === 'week') {
            const last = new Date();
            last.setDate(now.getDate() - 7);
            return date >= last && date <= now;
        }
        return date.getMonth() === now.getMonth() && date.getFullYear() === now.getFullYear();
    }), [data.activities, type, period, now.toDateString()]);

    return <div className="nl-utility nl-activity">
        <PageHeading eyebrow="AGENDA ACADÉMICA" title={data.pageTitle} />
        <section className="nl-utility__panel">
            <div className="nl-activity__filters">
                <label><span>Tipo de actividad</span><select value={type} onChange={(event) => setType(event.target.value)}><option value="all">Todas las actividades</option><option value="tarea">Tareas</option><option value="anuncio">Anuncios</option><option value="comunicacion">Comunicación</option></select></label>
                <label><span>Fecha</span><select value={period} onChange={(event) => setPeriod(event.target.value)}><option value="all">Todas las fechas</option><option value="today">Hoy</option><option value="week">Últimos 7 días</option><option value="month">Último mes</option></select></label>
            </div>
            <div className="nl-activity__timeline">
                {(data.activities || []).length === 0 ? <article className="nl-activity__empty"><span>💬</span><div><strong>SIN ACTIVIDADES</strong><h2>No hay actividades registradas</h2><p>{data.emptyMessage}</p></div></article> : filtered.map((activity, index) => {
                    const kind = activityKind(activity);
                    const [year, month, day] = activity.date.split('-').map(Number);
                    const activityDate = new Date(year, month - 1, day);
                    const dateText = new Intl.DateTimeFormat('es-PE', { day: '2-digit', month: 'short', year: 'numeric' }).format(activityDate);
                    const timeText = activity.time ? new Intl.DateTimeFormat('es-PE', { hour: '2-digit', minute: '2-digit', hour12: true }).format(new Date(`2000-01-01T${activity.time}`)) : 'Sin hora';
                    return <article className="nl-activity__item" key={`${activity.title}-${activity.date}-${index}`}>
                        <time className="nl-activity__date"><strong>{dateText}</strong><span>{timeText}</span></time>
                        <div className={`nl-activity__card is-${kind.tone}`}>
                            <span className="nl-activity__icon" aria-hidden="true">{kind.icon}</span>
                            <span className="nl-activity__dot" />
                            <strong className="nl-activity__kind">{kind.label}</strong>
                            <h2>{activity.course} - {activity.title}</h2>
                            <p>{activity.description || 'Sin descripción registrada.'}</p>
                            {data.showSalon && <p className="nl-activity__salon"><strong>Salón:</strong> {activity.salon}</p>}
                            {data.showViewButton && <button className="nl-activity__view-button" type="button"><span aria-hidden="true">◉</span> Ver actividad</button>}
                        </div>
                    </article>;
                })}
            </div>
        </section>
    </div>;
}

function OrganizationFilters({ role }) {
    return <div className="nl-utility__filters">
        <label className="nl-utility__field"><span>Buscador</span><div className="nl-utility__search"><Icon kind="search" /><input type="search" placeholder="Buscador" aria-label="Buscador" /></div></label>
        <label className="nl-utility__field"><span>Filtros</span><select defaultValue="Docentes y auxiliares"><option>Docentes y auxiliares</option><option>General</option></select></label>
        <label className="nl-utility__field nl-utility__field--page"><span>Página</span><div><select defaultValue="100" aria-label="Elementos por página"><option>100</option><option>50</option><option>25</option></select><small>elementos por página</small></div></label>
    </div>;
}

function Organizations({ data }) {
    const organizations = data.organizations || [];
    const teacherView = data.role === 'docente';
    return <div className="nl-utility">
        <PageHeading eyebrow="COMUNIDAD INSTITUCIONAL" title="Organizaciones" description={teacherView ? 'Listado de organizaciones registradas en el sistema.' : null} action={teacherView ? <span className="nl-utility__count"><Icon kind="building" />{organizations.length} organizaci{organizations.length === 1 ? 'ón' : 'ones'}</span> : <a className="nl-utility__catalog" href="#"><Icon kind="building" />Catálogo de organizaciones</a>} />
        <section className="nl-utility__panel">
            <div className="nl-utility__panel-heading"><div><h2>Directorio</h2><p>Consulta de organizaciones</p></div></div>
            <OrganizationFilters role={data.role} />
            {teacherView ? organizations.length === 0 ? <div className="nl-utility__empty"><span className="nl-utility__empty-icon"><Icon kind="building" /></span><h3>Sin organizaciones</h3><p>No hay organizaciones registradas.</p></div> : <div className="nl-utility__organization-grid">{organizations.map((organization) => <article className="nl-utility__organization-card" key={organization.id}><span className="nl-utility__icon"><Icon kind="building" /></span><div><h3>{organization.nombre}</h3><p>{organization.descripcion}</p><small>ID: {organization.id}</small></div></article>)}</div> : <div className="nl-utility__empty"><span className="nl-utility__empty-icon"><Icon kind="building" /></span><p>No hay listado</p></div>}
        </section>
    </div>;
}

export default function UtilityModule({ data = {} }) {
    if (data.module === 'admin-messages') return <AdminMessages data={data} />;
    if (data.module === 'admin-qualifications') return <Qualifications data={data} />;
    if (data.module === 'admin-student-list') return <StudentList data={data} />;
    if (data.module === 'admin-student-detail') return <StudentDetail data={data} />;
    if (data.module === 'admin-student-edit') return <StudentEdit data={data} />;
    if (data.module === 'admin-staff-list') return <StaffList data={data} />;
    if (data.module === 'admin-staff-detail') return <StaffDetail data={data} />;
    if (data.module === 'admin-staff-edit') return <StaffEdit data={data} />;
    if (data.module === 'dashboard' && data.role === 'alumno') return <StudentDashboard data={data} />;
    if (data.module === 'dashboard' && data.role === 'docente') return <TeacherDashboard data={data} />;
    if (data.module === 'tools') return <Tools data={data} />;
    if (data.module === 'support') return <Support data={data} />;
    if (data.module === 'institutional') return <Announcements data={data} />;
    if (data.module === 'calendar') return <Calendar data={data} />;
    if (data.module === 'activity') return <Activities data={data} />;
    return <Organizations data={data} />;
}
