import React, { useMemo, useState } from 'react';

const courseIcon = (name = '') => {
    const subject = name.toLocaleLowerCase('es');
    if (subject.includes('matem')) return ['▦', 'blue'];
    if (subject.includes('comuni') || subject.includes('leng') || subject.includes('liter')) return ['▤', 'red'];
    if (subject.includes('cienc') || subject.includes('biol') || subject.includes('quim') || subject.includes('fis')) return ['⚗', 'slate'];
    if (subject.includes('histo') || subject.includes('geog') || subject.includes('social')) return ['◉', 'blue'];
    if (subject.includes('ingl') || subject.includes('idio')) return ['◎', 'slate'];
    if (subject.includes('arte') || subject.includes('musi')) return ['✿', 'purple'];
    if (subject.includes('educ') && subject.includes('fis')) return ['↗', 'slate'];
    if (subject.includes('comput') || subject.includes('tecno') || subject.includes('inform')) return ['▣', 'blue'];
    if (subject.includes('desarrollo')) return ['◈', 'green'];
    if (subject.includes('relig')) return ['✚', 'slate'];
    if (subject.includes('tutor')) return ['◆', 'red'];
    return ['▤', 'navy'];
};

function Modal({ title, onClose, children, wide = false }) {
    return <div className="nl-courses__modal-backdrop" role="presentation" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
        <section className={`nl-courses__modal${wide ? ' is-wide' : ''}`} role="dialog" aria-modal="true" aria-label={title}>
            <header><h2>{title}</h2><button type="button" onClick={onClose} aria-label="Cerrar">×</button></header>
            <div className="nl-courses__modal-body">{children}</div>
        </section>
    </div>;
}

function PostForm({ action, token, children, className = '' }) {
    return <form action={action} method="post" className={className}><input type="hidden" name="_token" value={token} />{children}</form>;
}

function TaxonomyForm({ type, data, onClose }) {
    const config = {
        level: { title: 'Registrar niveles', url: data.urls.levelsStore, field: 'niveles[]', placeholder: 'Nombre del nivel' },
        section: { title: 'Registrar secciones', url: data.urls.sectionsStore, field: 'secciones[]', placeholder: 'Nombre de la sección' },
        grade: { title: 'Registrar grados', url: data.urls.gradesStore, field: 'grado', placeholder: 'Nombre del grado' },
        faculty: { title: 'Registrar facultades', url: data.urls.facultiesStore, field: 'facultades[]', placeholder: 'Nombre de la facultad' },
    }[type];
    const [rows, setRows] = useState([0]);
    const addRow = () => setRows((current) => [...current, current.length]);
    const removeRow = (index) => setRows((current) => current.filter((_, rowIndex) => index !== rowIndex));

    return <Modal title={config.title} onClose={onClose}>
        <PostForm action={config.url} token={data.csrfToken} className="nl-courses__stack-form">
            {rows.map((row, index) => <div className="nl-courses__repeater-row" key={row}>
                {type === 'grade' && <select name={`grados[${index}][id_nivel]`} required defaultValue=""><option value="">Selecciona un nivel</option>{(data.levels || []).map((level) => <option key={level.id} value={level.id}>{level.name}</option>)}</select>}
                <input type="text" name={type === 'grade' ? `grados[${index}][grado]` : config.field} placeholder={config.placeholder} required />
                {rows.length > 1 && <button type="button" className="nl-courses__remove-row" onClick={() => removeRow(index)}>Quitar</button>}
            </div>)}
            <div className="nl-courses__modal-actions"><button type="button" className="nl-courses__button is-light" onClick={addRow}>＋ Agregar otro</button><button type="submit" className="nl-courses__button is-red">Guardar</button></div>
        </PostForm>
    </Modal>;
}

function CourseForm({ data, onClose }) {
    return <Modal title="Registrar curso" onClose={onClose}>
        <PostForm action={data.urls.coursesStore} token={data.csrfToken} className="nl-courses__stack-form">
            <label>Materia<input name="materia" type="text" maxLength="100" placeholder="Nombre del curso" required autoFocus /></label>
            <div className="nl-courses__modal-actions"><button type="button" className="nl-courses__button is-light" onClick={onClose}>Cancelar</button><button type="submit" className="nl-courses__button is-red">Guardar curso</button></div>
        </PostForm>
    </Modal>;
}

function ActivityForm({ mode, data, course, onClose }) {
    const assign = mode === 'assign';
    return <Modal title={assign ? 'Asignar actividad' : 'Registrar actividad'} onClose={onClose}>
        <PostForm action={assign ? data.urls.activitiesAssign : data.urls.activitiesStore} token={data.csrfToken} className="nl-courses__stack-form">
            <input type="hidden" name="id_curso" value={course.id} />
            <p className="nl-courses__selected-course">Curso: <strong>{course.name}</strong></p>
            {assign ? <label>Actividad existente<select name="id_actividad" required defaultValue=""><option value="">Selecciona una actividad</option>{(data.activities || []).map((activity) => <option key={activity.id} value={activity.id}>{activity.name}</option>)}</select></label> : <>
                <label>Nombre<input name="actividad" maxLength="255" required /></label>
                <label>Descripción<textarea name="descripcion" rows="3" /></label>
                <label>Porcentaje (opcional)<input type="number" name="porcentaje" min="0" max="100" step="1" /></label>
            </>}
            <label>Fecha de entrega<input type="date" name="fecha_entrega" required /></label>
            <label>Hora de entrega<input type="time" name="hora_entrega" /></label>
            <div className="nl-courses__modal-actions"><button type="button" className="nl-courses__button is-light" onClick={onClose}>Cancelar</button><button type="submit" className="nl-courses__button is-red">{assign ? 'Asignar' : 'Registrar'}</button></div>
        </PostForm>
    </Modal>;
}

function AssignSalonsForm({ data, course, teacher, existingSalons = [], onClose }) {
    const [selected, setSelected] = useState(() => existingSalons.map((salon) => String(salon.id)));
    const availableIds = data.courseSalons?.[course.id] || data.courseSalons?.[String(course.id)] || [];
    const groups = [['Primaria', data.salons?.primary || []], ['Secundaria', data.salons?.secondary || []], ['Facultades', data.salons?.academy || []]]
        .map(([title, salons]) => [title, salons.filter((salon) => availableIds.includes(Number(salon.id)))]);
    const toggle = (id) => setSelected((current) => current.includes(String(id)) ? current.filter((value) => value !== String(id)) : [...current, String(id)]);
    return <Modal title="Asignar salones al docente" onClose={onClose} wide>
        <PostForm action={data.urls.salonsAssign} token={data.csrfToken} className="nl-courses__stack-form">
            <input type="hidden" name="docente_id" value={teacher.id} /><input type="hidden" name="id_curso" value={course.id} />
            <p className="nl-courses__selected-course">{course.name} · {teacher.nombre}</p>
            {groups.map(([title, salons]) => <section className="nl-courses__salon-group" key={title}><h3>{title}</h3>{salons.length ? <div className="nl-courses__salon-options">{salons.map((salon) => <label key={salon.id}><input type="checkbox" name="salones[]" value={salon.id} checked={selected.includes(String(salon.id))} onChange={() => toggle(salon.id)} />{salon.label || 'Salón'}</label>)}</div> : <p className="nl-courses__empty">No hay salones disponibles.</p>}</section>)}
            <div className="nl-courses__modal-actions"><button type="button" className="nl-courses__button is-light" onClick={onClose}>Cancelar</button><button type="submit" className="nl-courses__button is-red">Guardar asignación</button></div>
        </PostForm>
    </Modal>;
}

export default function Courses({ data = {} }) {
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [screen, setScreen] = useState('courses');
    const [modal, setModal] = useState(null);
    const [course, setCourse] = useState(null);
    const [teacher, setTeacher] = useState(null);
    const [teachers, setTeachers] = useState([]);
    const [salons, setSalons] = useState([]);
    const [gradebook, setGradebook] = useState(null);
    const [notes, setNotes] = useState({});
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [activityEdit, setActivityEdit] = useState(null);
    const [notice, setNotice] = useState(data.flash?.success || data.flash?.warning || data.flash?.error || '');
    const pageSize = 12;
    const filteredCourses = useMemo(() => (data.courses || []).filter((item) => item.name.toLocaleLowerCase('es').includes(search.trim().toLocaleLowerCase('es'))), [data.courses, search]);
    const pageCount = Math.max(1, Math.ceil(filteredCourses.length / pageSize));
    const visibleCourses = filteredCourses.slice((page - 1) * pageSize, page * pageSize);

    const api = async (url, options = {}) => {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...(options.headers || {}) } });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.message || 'No se pudo completar la solicitud.');
        return body;
    };

    const openCourse = async (item) => {
        setCourse(item); setScreen('teachers'); setBusy(true); setError(''); setTeachers([]);
        try { setTeachers(await api(`${data.urls.coursesBase}/${item.id}/docentes`)); }
        catch (requestError) { setError(requestError.message); }
        finally { setBusy(false); }
    };

    const openTeacher = async (item) => {
        setTeacher(item); setScreen('salons'); setBusy(true); setError(''); setSalons([]);
        try { setSalons(await api(`${data.urls.coursesBase}/docente/${item.id}/salones?id_curso=${course.id}`)); }
        catch (requestError) { setError(requestError.message); }
        finally { setBusy(false); }
    };

    const openSalon = async (item) => {
        setBusy(true); setError(''); setScreen('gradebook'); setGradebook(null);
        try {
            const result = await api(`${data.urls.salonsBase}/${item.id}/detalle?id_curso=${course.id}`);
            const grades = {};
            (result.notas || []).forEach((note) => { grades[`${note.id_alumno}-${note.id_curso_actividad}`] = note.nota ?? ''; });
            setNotes(grades); setGradebook({ salon: item, ...result });
        } catch (requestError) { setError(requestError.message); }
        finally { setBusy(false); }
    };

    const backToCourses = () => { setScreen('courses'); setCourse(null); setTeacher(null); setError(''); };
    const backToTeachers = () => { setScreen('teachers'); setTeacher(null); setError(''); };
    const backToSalons = () => { setScreen('salons'); setError(''); };

    const saveNotes = async () => {
        if (!gradebook || busy) return;
        const rows = (gradebook.alumnos || []).flatMap((student) => (gradebook.actividades || []).map((activity) => {
            const value = notes[`${student.id_alumno}-${activity.id_curso_actividad}`];
            return { id_alumno: Number(student.id_alumno), id_curso_actividad: Number(activity.id_curso_actividad), nota: value === '' || value === undefined ? null : Number(value) };
        }));
        setBusy(true); setError('');
        try {
            const response = await api(`${data.urls.salonsBase}/${gradebook.salon.id}/guardar-notas`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.csrfToken }, body: JSON.stringify({ id_curso: course.id, notas: rows }) });
            setGradebook((current) => ({ ...current, promedios: response.promedios || current.promedios }));
            setNotice(response.message || 'Notas guardadas correctamente.');
        } catch (requestError) { setError(requestError.message); }
        finally { setBusy(false); }
    };

    const saveActivity = async (event) => {
        event.preventDefault();
        if (!activityEdit || busy) return;
        const form = new FormData(event.currentTarget);
        const percent = Number(form.get('porcentaje'));
        const payload = { fecha_entrega: form.get('fecha_entrega'), hora_entrega: form.get('hora_entrega') || null, porcentaje: percent };
        setBusy(true); setError('');
        try {
            const response = await api(`${data.urls.activityUpdateBase}/${activityEdit.id_curso_actividad}/fecha`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.csrfToken }, body: JSON.stringify(payload) });
            const refreshed = await api(`${data.urls.salonsBase}/${gradebook.salon.id}/detalle?id_curso=${course.id}`);
            setGradebook((current) => ({ ...current, ...refreshed, salon: current.salon }));
            const refreshedNotes = {};
            (refreshed.notas || []).forEach((note) => { refreshedNotes[`${note.id_alumno}-${note.id_curso_actividad}`] = note.nota ?? ''; });
            setNotes(refreshedNotes);
            setNotice(response.message || 'Actividad actualizada.'); setActivityEdit(null);
        } catch (requestError) { setError(requestError.message); }
        finally { setBusy(false); }
    };

    const average = (student) => gradebook?.promedios?.[student.id_alumno]?.promedio ?? '—';

    const renderBanner = (title, crumb, subtitle) => <section className="nl-courses__hero" style={{ backgroundImage: `linear-gradient(90deg,rgba(5,31,59,.96) 0%,rgba(5,31,59,.90) 34%,rgba(5,31,59,.45) 68%,rgba(5,31,59,.88) 100%),url("${data.assets?.campus || ''}")` }}>
        <div className="nl-courses__breadcrumbs"><a href={data.navigation?.[0]?.url}>⌂ &nbsp;Inicio</a><span>›</span><span>{crumb}</span></div>
        <div className="nl-courses__hero-copy"><span>GESTIÓN ACADÉMICA</span><h1>{title}</h1><p>{subtitle}</p><i /></div>
        <blockquote>“Formamos<br />estudiantes para<br />un mejor futuro.”<i /></blockquote>
    </section>;

    return <div className="nl-courses">
        {screen === 'courses' && <>
            {renderBanner('Cursos', 'Cursos', 'Administra los cursos del sistema académico.')}
            {(notice || data.flash?.error || data.flash?.success || data.flash?.errors?.length || data.flash?.importErrors?.length) && <div className={`nl-courses__notice${data.flash?.error ? ' is-error' : ''}`} role="status">{notice || data.flash?.success || data.flash?.error}{data.flash?.errors?.length > 0 && <ul>{data.flash.errors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}</ul>}{data.flash?.importErrors?.length > 0 && <ul>{data.flash.importErrors.map((item, index) => <li key={`${index}-${item.sheet}-${item.row}-${item.column}`}>{item.sheet}, fila {item.row}, columna {item.column}: {item.message}</li>)}</ul>}</div>}
            <div className="nl-courses__quick-actions">
                <button type="button" className="nl-courses__quick-add" onClick={() => setModal({ type: 'course' })}><span>＋</span>Registrar Curso</button>
                {[
                    ['level', '▤', 'Nivel'], ['grade', '◆', 'Grado'], ['section', '♟', 'Sección'], ['faculty', '♜', 'Facultad'],
                ].map(([type, icon, title]) => <button type="button" className="nl-courses__quick-card" key={type} onClick={() => setModal({ type })}><span className="nl-courses__quick-icon">{icon}</span><span><strong>{title}</strong><small>Registrar y gestionar</small></span></button>)}
            </div>
            <div className="nl-courses__filters"><label><span>⌕</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Buscar curso por nombre..." aria-label="Buscar curso por nombre" /></label><div className="nl-courses__filter-label">Todos los cursos <span>⌄</span></div></div>
            {visibleCourses.length ? <div className="nl-courses__grid">{visibleCourses.map((item) => { const [icon, color] = courseIcon(item.name); return <button type="button" className="nl-courses__course-card" key={item.id} onClick={() => openCourse(item)}><span className={`nl-courses__course-icon is-${color}`}>{icon}</span><strong>{item.name}</strong><span className="nl-courses__arrow">›</span></button>; })}</div> : <div className="nl-courses__empty-panel">{search ? 'No hay cursos que coincidan con la búsqueda.' : 'Aún no hay cursos registrados.'}</div>}
            <footer className="nl-courses__pagination"><span>Mostrando {filteredCourses.length ? (page - 1) * pageSize + 1 : 0} a {Math.min(page * pageSize, filteredCourses.length)} de {filteredCourses.length} cursos</span><div><button type="button" onClick={() => setPage((current) => Math.max(1, current - 1))} disabled={page <= 1} aria-label="Página anterior">‹</button><b>{page}</b><button type="button" onClick={() => setPage((current) => Math.min(pageCount, current + 1))} disabled={page >= pageCount} aria-label="Página siguiente">›</button></div></footer>
        </>}

        {screen === 'teachers' && <>
            {renderBanner(course?.name || 'Curso', 'Cursos / Docentes', 'Selecciona un docente o auxiliar para revisar o reemplazar sus salones asignados.')}
            <button type="button" className="nl-courses__back" onClick={backToCourses}>← Volver a cursos</button>
            <div className="nl-courses__sub-actions"><button className="nl-courses__button is-red" type="button" onClick={() => setModal({ type: 'activity', mode: 'create' })}>＋ Registrar actividad</button><button className="nl-courses__button is-light" type="button" onClick={() => setModal({ type: 'activity', mode: 'assign' })}>Asignar actividad existente</button></div>
            {busy ? <div className="nl-courses__empty-panel">Cargando personal…</div> : error ? <div className="nl-courses__empty-panel is-error">{error}</div> : teachers.length ? <div className="nl-courses__grid nl-courses__grid--teachers">{teachers.map((item) => <button type="button" className="nl-courses__teacher-card" key={item.id} onClick={() => openTeacher(item)}><span className="nl-courses__course-icon is-blue">♙</span><strong>{item.nombre}</strong><small>{item.rol}</small><span className="nl-courses__arrow">›</span></button>)}</div> : <div className="nl-courses__empty-panel">No hay docentes ni auxiliares registrados.</div>}
        </>}

        {screen === 'salons' && <>
            {renderBanner(teacher?.nombre || 'Docente', 'Cursos / Docentes / Salones', `Salones relacionados con ${course?.name || 'el curso'}.`)}
            <button type="button" className="nl-courses__back" onClick={backToTeachers}>← Volver a docentes</button>
            <div className="nl-courses__sub-actions"><button className="nl-courses__button is-red" type="button" onClick={() => setModal({ type: 'salons' })}>＋ Asignar salón</button></div>
            {busy ? <div className="nl-courses__empty-panel">Cargando salones…</div> : error ? <div className="nl-courses__empty-panel is-error">{error}</div> : salons.length ? <div className="nl-courses__grid nl-courses__grid--teachers">{salons.map((item) => <button type="button" className="nl-courses__teacher-card" key={item.id} onClick={() => openSalon(item)}><span className="nl-courses__course-icon is-slate">♟</span><strong>{[item.nivel, item.grado, item.seccion, item.facultad].filter(Boolean).join(' · ')}</strong><span className="nl-courses__arrow">›</span></button>)}</div> : <div className="nl-courses__empty-panel">No hay salones asignados a este docente.</div>}
        </>}

        {screen === 'gradebook' && <>
            {renderBanner(`${course?.name || 'Curso'} · ${gradebook?.salon?.grado || gradebook?.salon?.facultad || ''}`, 'Cursos / Docentes / Salones / Calificaciones', 'Revisa las actividades y las notas del salón.')}
            <button type="button" className="nl-courses__back" onClick={backToSalons}>← Volver a salones</button>
            <div className="nl-courses__grade-actions">
                <a className="nl-courses__button is-light" href={`${data.urls.salonsBase}/${gradebook?.salon?.id}/export/${course?.id}`} onClick={(event) => !gradebook && event.preventDefault()}>↓ Descargar Excel</a>
                {gradebook && <form className="nl-courses__import" action={`${data.urls.salonsBase}/${gradebook.salon.id}/import`} method="post" encType="multipart/form-data"><input type="hidden" name="_token" value={data.csrfToken} /><input type="hidden" name="id_curso" value={course.id} /><input type="file" name="excel" accept=".xlsx,.xls" required /><button className="nl-courses__button is-light">↑ Subir Excel</button></form>}
                <button type="button" className="nl-courses__button is-red" onClick={saveNotes} disabled={busy || !gradebook || !gradebook.alumnos?.length || !gradebook.actividades?.length}>Guardar notas</button>
            </div>
            {error && <div className="nl-courses__notice is-error">{error}</div>}
            {busy && !gradebook ? <div className="nl-courses__empty-panel">Cargando información del salón…</div> : gradebook && <div className="nl-courses__gradebook-wrap"><table className="nl-courses__gradebook"><thead><tr><th>Alumno</th>{gradebook.actividades?.map((activity) => <th key={activity.id_curso_actividad}><strong>{activity.actividad?.actividad}</strong><small>{activity.porcentaje === null || activity.porcentaje === undefined ? 'Inválido' : `${activity.porcentaje}%`} · {activity.fecha_entrega || 'Sin fecha'}{activity.hora_entrega ? ` · ${activity.hora_entrega.slice(0, 5)}` : ''}</small><button type="button" onClick={() => setActivityEdit(activity)}>Editar fecha y porcentaje</button></th>)}<th>Promedio</th></tr></thead><tbody>{gradebook.alumnos?.length ? gradebook.alumnos.map((student) => <tr key={student.id_alumno}><td>{student.nombre} {student.apellido}</td>{gradebook.actividades?.map((activity) => <td key={activity.id_curso_actividad}><input type="number" min="0" max="20" step="0.01" value={notes[`${student.id_alumno}-${activity.id_curso_actividad}`] ?? ''} onChange={(event) => setNotes((current) => ({ ...current, [`${student.id_alumno}-${activity.id_curso_actividad}`]: event.target.value }))} /></td>)}<td><strong>{average(student)}</strong><small className="nl-courses__average-state">{gradebook.promedios?.[student.id_alumno]?.estado_promedio}</small></td></tr>) : <tr><td colSpan={(gradebook.actividades?.length || 0) + 2}>No hay alumnos en este salón.</td></tr>}</tbody></table></div>}
        </>}

        {busy && screen !== 'gradebook' && <div className="nl-courses__loading" role="status">Cargando…</div>}

        {modal?.type === 'course' && <CourseForm data={data} onClose={() => setModal(null)} />}
        {['level', 'grade', 'section', 'faculty'].includes(modal?.type) && <TaxonomyForm type={modal.type} data={data} onClose={() => setModal(null)} />}
        {modal?.type === 'activity' && <ActivityForm mode={modal.mode} data={data} course={course} onClose={() => setModal(null)} />}
        {modal?.type === 'salons' && <AssignSalonsForm data={data} course={course} teacher={teacher} existingSalons={salons} onClose={() => setModal(null)} />}
        {activityEdit && <Modal title="Editar fecha y porcentaje" onClose={() => setActivityEdit(null)}>
            <form className="nl-courses__stack-form" onSubmit={saveActivity}>
                <label>Actividad<input value={activityEdit.actividad?.actividad || ''} readOnly /></label>
                <label>Porcentaje<input type="number" name="porcentaje" min="0" max="100" step="1" defaultValue={activityEdit.porcentaje ?? ''} required /></label>
                <label>Fecha de entrega<input type="date" name="fecha_entrega" defaultValue={activityEdit.fecha_entrega || ''} required /></label>
                <label>Hora de entrega<input type="time" name="hora_entrega" defaultValue={activityEdit.hora_entrega?.slice(0, 5) || ''} /></label>
                <div className="nl-courses__modal-actions"><button type="button" className="nl-courses__button is-light" onClick={() => setActivityEdit(null)}>Cancelar</button><button className="nl-courses__button is-red" disabled={busy}>Guardar</button></div>
            </form>
        </Modal>}
    </div>;
}
