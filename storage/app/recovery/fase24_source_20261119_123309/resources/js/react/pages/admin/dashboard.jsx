import React from 'react';

function CardTitle({ icon, children, action }) {
    return <div className="nl-card-title"><span className="nl-card-title__icon">{icon}</span><h2>{children}</h2>{action}</div>;
}

function AcademicChart({ values }) {
    const hasValues = values?.some((item) => item.conNotas || item.conAsistencia);
    if (!hasValues) return <p className="nl-empty">Todavía no hay calificaciones o asistencias registradas para mostrar una tendencia.</p>;

    const points = (key, availabilityKey) => {
        const series = values.map((item, index) => ({ index, value: Number(item[key] || 0), available: item[availabilityKey] })).filter((item) => item.available);
        if (!series.length) return '';
        const min = Math.min(...series.map((item) => item.value));
        const max = Math.max(...series.map((item) => item.value));
        const span = max - min || 1;
        return series.map(({ index, value }) => `${30 + index * 56},${120 - ((value - min) / span) * 82}`).join(' ');
    };

    return <div className="nl-chart-wrap">
        <svg className="nl-line-chart" viewBox="0 0 320 150" role="img" aria-label="Tendencia mensual del promedio de notas y asistencia">
            {[25, 55, 85, 115].map((y) => <line key={y} x1="20" y1={y} x2="300" y2={y} className="nl-chart-grid" />)}
            <polyline points={points('promedio', 'conNotas')} className="nl-chart-line nl-chart-line--blue" />
            <polyline points={points('asistencia', 'conAsistencia')} className="nl-chart-line nl-chart-line--red" />
            {values.map((item, index) => <g key={item.mes}>
                <text x={30 + index * 56} y="143" textAnchor="middle" className="nl-chart-label">{item.mes}</text>
            </g>)}
        </svg>
        <div className="nl-chart-legend"><span><i className="is-blue" />Promedio de notas / 20</span><span><i className="is-red" />Asistencia (%)</span></div>
        <div className="nl-chart-values">{values.map((item) => <span key={item.mes}><b>{item.mes}:</b> {item.conNotas ? `${item.promedio} pts` : 'sin notas'} · {item.conAsistencia ? `${item.asistencia}%` : 'sin asistencia'}</span>)}</div>
    </div>;
}

function Distribution({ items = [] }) {
    const total = items.reduce((sum, item) => sum + Number(item.cantidad), 0);
    if (!total) return <p className="nl-empty">No hay estudiantes asignados a niveles todavía.</p>;
    const palette = ['#0f2749', '#2688df', '#b01030', '#78a9d9'];
    let cumulative = 0;
    const stops = items.map((item, index) => {
        const start = cumulative;
        cumulative += Number(item.cantidad) / total * 100;
        return `${palette[index % palette.length]} ${start}% ${cumulative}%`;
    }).join(', ');

    return <div className="nl-distribution">
        <div className="nl-donut" style={{ '--nl-donut-stops': stops }}>
            <div><strong>{total}</strong><span>Estudiantes</span></div>
        </div>
        <ul className="nl-distribution__legend">{items.map((item, index) => <li key={item.nombre}>
            <i style={{ backgroundColor: palette[index % palette.length] }} />
            <span>{item.nombre}</span><b>{item.cantidad}</b><small>{Math.round(Number(item.cantidad) / total * 100)}%</small>
        </li>)}</ul>
    </div>;
}

function CalendarCard({ data }) {
    const now = new Date();
    const year = now.getFullYear();
    const month = now.getMonth();
    const leading = (new Date(year, month, 1).getDay() + 6) % 7;
    const days = new Date(year, month + 1, 0).getDate();
    const previousDays = new Date(year, month, 0).getDate();
    const activityDays = new Set((data.diasConActividad || []).map(Number));
    const cells = Array.from({ length: 42 }, (_, index) => {
        const day = index - leading + 1;
        if (day < 1) return { day: previousDays + day, outside: true, key: `p${index}` };
        if (day > days) return { day: day - days, outside: true, key: `n${index}` };
        return { day, outside: false, key: `d${day}` };
    });

    return <>
        <div className="nl-calendar-heading"><a href={data.links?.calendar}>‹</a><strong>{data.mesCalendario}</strong><a href={data.links?.calendar}>›</a></div>
        <div className="nl-calendar-grid nl-calendar-grid--labels">{['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'].map((day) => <span key={day}>{day}</span>)}</div>
        <div className="nl-calendar-grid">{cells.map((cell) => {
            const actualDay = cell.outside ? null : cell.day;
            const isToday = actualDay === now.getDate();
            const hasActivity = actualDay && activityDays.has(actualDay);
            return <span key={cell.key} className={`${cell.outside ? 'is-outside' : ''}${isToday ? ' is-today' : ''}${hasActivity ? ' has-activity' : ''}`}>{cell.day}</span>;
        })}</div>
    </>;
}

export default function Dashboard({ data = {} }) {
    return <div className="nl-dashboard">
        <section className="nl-hero" style={{ backgroundImage: `linear-gradient(90deg,rgba(4,30,58,.97) 0%,rgba(4,30,58,.91) 35%,rgba(4,30,58,.2) 73%,rgba(4,30,58,.83) 100%),url("${data.assets?.campus || ''}")` }}>
            <div className="nl-hero__copy"><span>BIENVENIDO</span><h1>Next Level <em>School</em></h1><p><i /> Disciplina&nbsp; · &nbsp;Conocimiento&nbsp; · &nbsp;Oportunidades</p></div>
            <blockquote>“Formamos<br />estudiantes para<br />un mejor futuro.”<i /></blockquote>
        </section>

        <section className="nl-stat-grid" aria-label="Resumen institucional">
            {(data.stats || []).map((stat) => <article className="nl-stat-card" key={stat.label}>
                <div className={`nl-stat-card__icon is-${stat.tone}`} aria-hidden="true">{stat.label === 'Estudiantes' ? '♟' : stat.label === 'Cursos' ? '▤' : stat.label === 'Docentes' ? '♙' : '▦'}</div>
                <div className="nl-stat-card__copy"><span>{stat.label}</span><strong>{stat.value}</strong><small>{stat.detail}</small></div>
            </article>)}
        </section>

        <section className="nl-dashboard-grid nl-dashboard-grid--middle">
            <article className="nl-card nl-card--performance"><CardTitle icon="▥">Rendimiento académico</CardTitle><p className="nl-card-subtitle">Promedio de notas y asistencia por mes</p><AcademicChart values={data.rendimiento || []} /></article>
            <article className="nl-card nl-card--distribution"><CardTitle icon="◕">Distribución de estudiantes</CardTitle><Distribution items={data.distribucion || []} /></article>
            <article className="nl-card nl-card--calendar"><CardTitle icon="▦" action={<a href={data.links?.calendar}>Ver todo</a>}>Calendario</CardTitle><CalendarCard data={data} /></article>
        </section>

        <section className="nl-dashboard-grid nl-dashboard-grid--bottom">
            <article className="nl-card nl-card--announcements"><CardTitle icon="⚑" action={<a href={data.links?.announcements}>Ver todos</a>}>Últimos anuncios</CardTitle>
                {(data.anuncios || []).length ? <ul className="nl-announcements">{data.anuncios.map((item) => <li key={item.id}>
                    <span className="nl-announcements__icon">▤</span><div><strong>{item.titulo}</strong><p>{item.descripcion}</p></div><time>{new Date(item.fecha_publicacion).toLocaleDateString('es-PE', { day: 'numeric', month: 'short' })}</time>
                </li>)}</ul> : <p className="nl-empty">No hay anuncios publicados.</p>}
            </article>
            <article className="nl-card nl-card--quick"><CardTitle icon="ϟ">Accesos rápidos</CardTitle><div className="nl-quick-links">
                {(data.quickLinks || []).map((link) => <a className={`nl-quick-link is-${link.tone}`} href={link.url} key={link.label}><span aria-hidden="true">{link.label === 'Gestionar estudiantes' ? '♟' : link.label === 'Registrar calificaciones' ? '▤' : link.label === 'Crear actividad' ? '▦' : '▣'}</span>{link.label}<b>›</b></a>)}
            </div></article>
            <article className="nl-card nl-card--upcoming"><CardTitle icon="◷" action={<a href={data.links?.calendar}>Ver todos</a>}>Próximas actividades</CardTitle>
                {(data.proximasActividades || []).length ? <ul className="nl-upcoming">{data.proximasActividades.map((item, index) => <li key={`${item.titulo}-${index}`}><i /><time>{new Date(`${item.fecha_entrega}T00:00:00`).toLocaleDateString('es-PE', { day: '2-digit', month: 'short' })}</time><span><strong>{item.titulo}</strong><small>{item.curso}</small></span><small>{item.hora_entrega ? item.hora_entrega.slice(0, 5) : 'Sin hora'}</small></li>)}</ul> : <p className="nl-empty">No hay actividades próximas.</p>}
            </article>
        </section>
    </div>;
}
