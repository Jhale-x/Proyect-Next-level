import React from 'react';
import './admin-records.css';

function Heading({ title, subtitle, action }) {
    return <header className="nl-records__heading"><div><span>GESTIÓN ADMINISTRATIVA</span><h1>{title}</h1><p>{subtitle}</p></div>{action}</header>;
}

function Panel({ children }) { return <section className="nl-records__panel">{children}</section>; }

export function StudentList({ data }) {
    const filters = data.filters || {};
    return <div className="nl-records">
        <Heading title="Gestión de Alumnos" subtitle="Busca y consulta la información de los alumnos." action={<a className="nl-records__primary" href={data.links.createStudent}>Registrar alumno</a>} />
        <Panel><form className="nl-records__filters" method="GET" action={data.links.students}>
            <input name="search" defaultValue={filters.search} placeholder="Buscar por nombre o DNI…" aria-label="Buscar por nombre o DNI" />
            <select name="nivel" defaultValue={filters.nivel} aria-label="Nivel"><option value="">Todos los niveles</option>{(filters.levels || []).map(item => <option value={item.id} key={item.id}>{item.name}</option>)}</select>
            <select name="grado" defaultValue={filters.grado} aria-label="Grado"><option value="">Todos los grados</option>{(filters.grades || []).map(item => <option value={item.id} key={item.id}>{item.name}</option>)}</select>
            <button className="nl-records__primary" type="submit">Buscar</button><a className="nl-records__secondary" href={data.links.students}>Limpiar</a>
        </form></Panel>
        <Panel><div className="nl-records__table-wrap"><table><thead><tr><th>DNI</th><th>Alumno</th><th>Nivel / Grado / Sección</th><th>Usuario</th><th>Acciones</th></tr></thead><tbody>
            {(data.students || []).map(student => <tr key={student.id}><td>{student.dni}</td><td>{student.name}</td><td>{[student.level, student.grade, student.section].filter((value, index) => value && (index === 0 || value !== 'N/A')).join(' · ')}</td><td>{student.username}</td><td><a className="nl-records__small-action" href={`${data.links.studentShowBase}/${student.id}`}>Ver detalle</a></td></tr>)}
            {!data.students?.length && <tr><td colSpan="5" className="nl-records__empty">No se encontraron alumnos con esos filtros.</td></tr>}
        </tbody></table></div></Panel>
    </div>;
}

function Details({ title, fields, back, edit }) {
    return <div className="nl-records"><Heading title={title} subtitle="Información completa del registro seleccionado." action={<div className="nl-records__actions"><a className="nl-records__primary" href={edit}>Editar</a><a className="nl-records__secondary" href={back}>Volver al listado</a></div>} />
        <Panel><dl className="nl-records__details">{fields.map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value || 'N/A'}</dd></div>)}</dl></Panel>
    </div>;
}

export function StudentDetail({ data }) {
    const s = data.student || {};
    return <Details title="Detalle del Alumno" back={data.links.students} edit={data.links.studentEdit} fields={[
        ['DNI', s.dni], ['Alumno', s.name], ['Usuario', s.username], ['Nivel', s.level], ['Grado', s.grade], ['Sección', s.section], ['Fecha de nacimiento', s.birthDate],
    ]} />;
}

export function StaffList({ data }) {
    const f = data.filters || {};
    return <div className="nl-records"><Heading title="Gestión de Personal" subtitle="Busca personal por nombre, DNI o cargo." />
        <Panel><form className="nl-records__filters nl-records__filters--staff" method="GET" action={data.links.staff}>
            <input name="search" defaultValue={f.search} placeholder="Buscar por nombre o DNI…" aria-label="Buscar por nombre o DNI" />
            <select name="rol" defaultValue={f.role} aria-label="Cargo"><option value="">Todos los cargos</option><option value="administrador">Administrador</option><option value="docente">Docente</option><option value="auxiliar">Auxiliar</option></select>
            <button className="nl-records__primary" type="submit">Buscar</button><a className="nl-records__secondary" href={data.links.staff}>Limpiar</a>
        </form></Panel>
        <Panel><div className="nl-records__table-wrap"><table><thead><tr><th>DNI</th><th>Personal</th><th>Rol</th><th>Curso</th><th>Usuario</th><th>Acciones</th></tr></thead><tbody>
            {(data.staff || []).map(person => <tr key={person.id}><td>{person.dni}</td><td>{person.name}</td><td>{person.role}</td><td>{person.course}</td><td>{person.username}</td><td><a className="nl-records__small-action" href={`${data.links.staffShowBase}/${person.id}`}>Ver detalle</a></td></tr>)}
            {!data.staff?.length && <tr><td colSpan="6" className="nl-records__empty">No se encontró personal con esos filtros.</td></tr>}
        </tbody></table></div></Panel>
    </div>;
}

export function StaffDetail({ data }) {
    const s = data.staffMember || {};
    return <Details title="Detalle del Personal" back={data.links.staff} edit={data.links.staffEdit} fields={[
        ['DNI', s.dni], ['Nombre', s.name], ['Usuario', `${s.username || ''}@NextLevelAcademy.pe`], ['Rol', s.role], ['Curso', s.course], ['Fecha de nacimiento', s.birthDate],
    ]} />;
}

function Field({ label, name, type = 'text', value, required, placeholder }) {
    return <label className="nl-records__field"><span>{label}</span><input name={name} type={type} defaultValue={value ?? ''} required={required} placeholder={placeholder} /></label>;
}

function SelectField({ label, name, value, items, required }) {
    return <label className="nl-records__field"><span>{label}</span><select name={name} defaultValue={value ?? ''} required={required}><option value="">Selecciona {label.toLowerCase()}</option>{items.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}</select></label>;
}

export function StudentEdit({ data }) {
    const s = data.student || {}, old = data.old || {};
    return <div className="nl-records"><Heading title="Editar Alumno" subtitle="Modifica los datos del alumno y actualiza su salón." action={<a className="nl-records__secondary" href={data.links.studentShow}>Cancelar</a>} />
        <Panel>{data.errors?.length > 0 && <ul className="nl-records__errors">{data.errors.map((error, i) => <li key={i}>{error}</li>)}</ul>}
            <form className="nl-records__form" method="POST" action={data.form.action}><input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content || ''} /><input type="hidden" name="_method" value="PUT" />
                <Field label="DNI" name="dni" value={old.dni ?? s.dni} required /><Field label="Nombre" name="nombre" value={old.nombre ?? s.name} required /><Field label="Apellido" name="apellido" value={old.apellido ?? s.surname} required />
                <Field label="Usuario" name="usuario" value={old.usuario ?? s.username} required /><Field label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={old.fecha_nacimiento ?? s.birthDate} required /><Field label="Contraseña nueva (opcional)" name="contrasena" type="password" placeholder="Dejar vacío para mantener la actual" />
                <SelectField label="Nivel" name="id_nivel" value={old.id_nivel ?? s.levelId} items={data.options.levels} required /><SelectField label="Grado" name="id_grado" value={old.id_grado ?? s.gradeId} items={data.options.grades} /><SelectField label="Sección" name="id_seccion" value={old.id_seccion ?? s.sectionId} items={data.options.sections} />
                <div className="nl-records__form-actions"><button className="nl-records__primary" type="submit">Guardar cambios</button></div>
            </form>
        </Panel>
    </div>;
}

export function StaffEdit({ data }) {
    const s = data.staffMember || {}, old = data.old || {};
    return <div className="nl-records"><Heading title="Editar Personal" subtitle="Actualiza los datos del personal." action={<a className="nl-records__secondary" href={data.links.staffShow}>Cancelar</a>} />
        <Panel>{data.errors?.length > 0 && <ul className="nl-records__errors">{data.errors.map((error, i) => <li key={i}>{error}</li>)}</ul>}
            <form className="nl-records__form" method="POST" action={data.form.action}><input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content || ''} /><input type="hidden" name="_method" value="PUT" />
                <Field label="DNI" name="dni" value={old.dni ?? s.dni} required /><Field label="Nombre" name="nombre" value={old.nombre ?? s.name} required /><Field label="Apellido" name="apellido" value={old.apellido ?? s.surname} required />
                <Field label="Usuario" name="usuario" value={old.usuario ?? s.username} required /><Field label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={old.fecha_nacimiento ?? s.birthDate} required /><Field label="Contraseña nueva (opcional)" name="contrasena" type="password" placeholder="Dejar vacío para mantener la actual" />
                <SelectField label="Rol" name="rol" value={old.rol ?? s.role} items={[{ id: 'administrador', name: 'Administrador' }, { id: 'docente', name: 'Docente' }, { id: 'auxiliar', name: 'Auxiliar' }]} required /><SelectField label="Curso" name="id_curso" value={old.id_curso ?? s.courseId} items={data.courses} />
                <div className="nl-records__form-actions"><button className="nl-records__primary" type="submit">Guardar cambios</button></div>
            </form>
        </Panel>
    </div>;
}
