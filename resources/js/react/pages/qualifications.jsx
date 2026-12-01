import React, { useEffect, useState } from 'react';
import './qualifications.css';

async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!response.ok) throw new Error('No se pudo cargar la información. Intenta nuevamente.');
    return response.json();
}

export default function Qualifications({ data }) {
    const [courses, setCourses] = useState([]);
    const [salons, setSalons] = useState([]);
    const [gradebook, setGradebook] = useState(null);
    const [selectedCourse, setSelectedCourse] = useState(null);
    const [selectedSalon, setSelectedSalon] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        getJson(data.endpoints.courses).then(items => { if (active) setCourses(items); }).catch(e => { if (active) setError(e.message); }).finally(() => { if (active) setLoading(false); });
        return () => { active = false; };
    }, [data.endpoints.courses]);

    async function chooseCourse(course) {
        setSelectedCourse(course); setSelectedSalon(null); setGradebook(null); setError(''); setLoading(true);
        try { setSalons(await getJson(`${data.endpoints.salonsBase}/${course.id_curso}/salones`)); }
        catch (e) { setError(e.message); }
        finally { setLoading(false); }
    }

    async function chooseSalon(salon) {
        setSelectedSalon(salon); setGradebook(null); setError(''); setLoading(true);
        try { setGradebook(await getJson(`${data.endpoints.salonsBase}/${selectedCourse.id_curso}/salones/${salon.id_salon}/notas`)); }
        catch (e) { setError(e.message); }
        finally { setLoading(false); }
    }

    function resetToCourses() { setSelectedCourse(null); setSelectedSalon(null); setGradebook(null); setSalons([]); setError(''); }
    function resetToSalons() { setSelectedSalon(null); setGradebook(null); setError(''); }
    const notes = new Map((gradebook?.notas || []).map(note => [`${note.id_alumno}-${note.id_curso_actividad}`, note.nota]));

    return <div className="nl-qualifications">
        <header className="nl-qualifications__heading"><div><span>GESTIÓN ACADÉMICA</span><h1>Calificaciones</h1><p>Consulta las notas y promedios por curso y salón.</p></div></header>
        {error && <div className="nl-qualifications__alert" role="alert">{error}</div>}
        <div className="nl-qualifications__steps"><span className={!selectedCourse ? 'is-active' : ''}>1. Cursos</span><span className={selectedCourse && !selectedSalon ? 'is-active' : ''}>2. Salones</span><span className={selectedSalon ? 'is-active' : ''}>3. Notas</span></div>
        {!selectedCourse && <section className="nl-qualifications__section"><h2>Cursos</h2>{loading ? <p className="nl-qualifications__muted">Cargando cursos…</p> : courses.length ? <div className="nl-qualifications__cards">{courses.map(course => <button key={course.id_curso} onClick={() => chooseCourse(course)}><span>▤</span><strong>{course.materia}</strong><b>›</b></button>)}</div> : <p className="nl-qualifications__muted">No hay cursos con calificaciones.</p>}</section>}
        {selectedCourse && !selectedSalon && <section className="nl-qualifications__section"><div className="nl-qualifications__section-head"><div><h2>Salones</h2><p>Curso seleccionado: {selectedCourse.materia}</p></div><button className="nl-qualifications__back" onClick={resetToCourses}>Volver a cursos</button></div>{loading ? <p className="nl-qualifications__muted">Cargando salones…</p> : salons.length ? <div className="nl-qualifications__cards">{salons.map(salon => <button key={salon.id_salon} onClick={() => chooseSalon(salon)}><span>♟</span><strong>{salon.salon}</strong><b>›</b></button>)}</div> : <p className="nl-qualifications__muted">No hay salones para este curso.</p>}</section>}
        {selectedSalon && <section className="nl-qualifications__section"><div className="nl-qualifications__section-head"><div><h2>Notas</h2><p>Curso: {selectedCourse.materia} · Salón: {selectedSalon.salon}</p></div><button className="nl-qualifications__back" onClick={resetToSalons}>Volver a salones</button></div>
            {loading ? <p className="nl-qualifications__muted">Cargando notas…</p> : gradebook && <div className="nl-qualifications__table-wrap"><table><thead><tr><th>Alumno</th>{(gradebook.actividades || []).map(activity => <th key={activity.id_curso_actividad}>{activity.titulo}<small>{activity.porcentaje == null ? 'Inválido' : `${activity.porcentaje}%`}</small></th>)}<th>Promedio</th></tr></thead><tbody>
                {(gradebook.alumnos || []).map(student => { const avg = gradebook.promedios?.[student.id_alumno] || {}; return <tr key={student.id_alumno}><td>{student.apellido} {student.nombre}</td>{(gradebook.actividades || []).map(activity => <td key={activity.id_curso_actividad}>{notes.get(`${student.id_alumno}-${activity.id_curso_actividad}`) ?? '-'}</td>)}<td><strong>{avg.promedio ?? '—'}</strong><small className="nl-qualifications__status">{avg.estado_promedio || ''}</small></td></tr>; })}
                {!gradebook.alumnos?.length && <tr><td colSpan={(gradebook.actividades?.length || 0) + 2} className="nl-qualifications__muted">No hay alumnos para este salón.</td></tr>}
            </tbody></table></div>}
        </section>}
    </div>;
}
