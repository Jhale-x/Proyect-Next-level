import React, { useEffect, useMemo, useState } from 'react';

function PanelIcon({ children }) {
    return <span className="nl-user-form__panel-icon" aria-hidden="true">{children}</span>;
}

function Field({ label, icon, children, className = '' }) {
    return (
        <label className={`nl-user-form__field ${className}`}>
            <span className="nl-user-form__label">{label}</span>
            <span className="nl-user-form__control">
                <span className="nl-user-form__field-icon" aria-hidden="true">{icon}</span>
                {children}
            </span>
        </label>
    );
}

function passwordFromBirthDate(value) {
    if (!value) return '';
    const [year, month, day] = value.split('-');
    return `${day}${month}${year}`;
}

export default function UserRegistration({ data = {} }) {
    const formData = data.form || {};
    const old = formData.old || {};
    const [mode, setMode] = useState(old.rol ? 'staff' : 'student');
    const [levelId, setLevelId] = useState(old.id_nivel || '');
    const [gradeId, setGradeId] = useState(old.id_grado || '');
    const [showPassword, setShowPassword] = useState(false);
    const [studentPassword, setStudentPassword] = useState(old.contrasena || passwordFromBirthDate(old.fecha_nacimiento));
    const [staffPassword, setStaffPassword] = useState(old.contrasena || passwordFromBirthDate(old.fecha_nacimiento));
    const [includeGuardian, setIncludeGuardian] = useState(true);
    const [grades, setGrades] = useState((formData.grades || []).filter((grade) => String(grade.levelId) === String(old.id_nivel || '')));
    const isCollege = useMemo(() => !['1', '2'].includes(String(levelId)), [levelId]);

    useEffect(() => {
        if (!levelId) {
            setGrades([]);
            setGradeId('');
            return;
        }

        const initialGrades = (formData.grades || []).filter((grade) => String(grade.levelId) === String(levelId));
        setGrades(initialGrades);
        if (initialGrades.length) return;

        fetch(`${formData.gradesUrl}/${encodeURIComponent(levelId)}`, { headers: { Accept: 'application/json' } })
            .then((response) => response.ok ? response.json() : [])
            .then((rows) => setGrades(rows.map((grade) => ({ id: grade.id_grado, name: grade.grado, levelId }))))
            .catch(() => setGrades([]));
    }, [levelId]);

    const textInput = (name, placeholder, value = old[name] || '', attributes = {}) => (
        <input name={name} placeholder={placeholder} defaultValue={value} {...attributes} />
    );

    const renderAlert = () => (
        <>
            {formData.success && <div className="nl-user-form__alert nl-user-form__alert--success" role="status">{formData.success}</div>}
            {!!formData.errors?.length && <div className="nl-user-form__alert nl-user-form__alert--error" role="alert"><strong>Revisa los datos ingresados</strong><ul>{formData.errors.map((error, index) => <li key={`${index}-${error}`}>{error}</li>)}</ul></div>}
        </>
    );

    const renderAccountFields = (staff = false) => (
        <section className="nl-user-form__section nl-user-form__section--account">
            <div className="nl-user-form__section-heading">
                <PanelIcon>♙</PanelIcon>
                <div><h2>Cuenta de acceso</h2><p>Credenciales para el ingreso al sistema.</p></div>
            </div>
            <div className="nl-user-form__section-fields">
                {staff && <Field label="Cargo" icon="▤">
                    <select name="rol" defaultValue={old.rol || 'administrador'}>
                        <option value="administrador">Administrador</option>
                        <option value="docente">Docente</option>
                        <option value="auxiliar">Auxiliar</option>
                    </select>
                </Field>}
                {staff && <Field label="Materia" icon="▣">
                    <select name="id_curso" defaultValue={old.id_curso || ''}>
                        <option value="">Selecciona una materia</option>
                        {(formData.courses || []).map((course) => <option key={course.id} value={course.id}>{course.name}</option>)}
                    </select>
                </Field>}
                <Field label="Usuario" icon="●">{textInput('usuario', 'Usuario', old.usuario, { required: true, autoComplete: 'username' })}</Field>
                <Field label="Contraseña" icon="♙">
                    <input name="contrasena" type={showPassword ? 'text' : 'password'} placeholder="Se genera con la fecha de nacimiento" value={staff ? staffPassword : studentPassword} readOnly required minLength={6} />
                    <button className="nl-user-form__password-toggle" type="button" onClick={() => setShowPassword((value) => !value)} aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}>{showPassword ? '◉' : '◎'}</button>
                </Field>
            </div>
        </section>
    );

    return (
        <div className="nl-user-form">
            <div className="nl-user-form__hero" style={{ backgroundImage: `linear-gradient(90deg, #f6f8fc 0%, rgba(246,248,252,.97) 29%, rgba(246,248,252,.68) 46%, rgba(7,30,57,.22) 68%, #071e39 100%), url("${data.assets?.campus || ''}")` }}>
                <div className="nl-user-form__breadcrumbs"><a href={data.navigation?.[0]?.url}>⌂ &nbsp;Inicio</a><span>›</span><a href={data.links?.personnel}>Usuarios</a><span>›</span><span>Registro de usuarios</span></div>
                <div className="nl-user-form__hero-copy"><h1>Registro de Usuarios</h1><p>Registra alumnos y personal del sistema.</p><i /></div>
                <blockquote>Formamos<br />estudiantes para<br />un mejor futuro.<i /></blockquote>
            </div>

            {renderAlert()}

            <div className="nl-user-form__tabs" role="tablist" aria-label="Tipo de registro">
                <button type="button" role="tab" aria-selected={mode === 'student'} className={mode === 'student' ? 'is-active' : ''} onClick={() => setMode('student')}>♟ <span>Alumno</span></button>
                <button type="button" role="tab" aria-selected={mode === 'staff'} className={mode === 'staff' ? 'is-active' : ''} onClick={() => setMode('staff')}>♟♟ <span>Personal</span></button>
            </div>

            <div hidden={mode !== 'student'}>
                <form className="nl-user-form__body" action={formData.studentStoreUrl} method="post">
                    <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content || ''} />
                    <section className="nl-user-form__section">
                        <div className="nl-user-form__section-heading"><PanelIcon>▤</PanelIcon><div><h2>Datos personales</h2><p>Información básica del alumno.</p></div></div>
                        <div className="nl-user-form__grid nl-user-form__grid--4">
                            <Field label="Nombre" icon="●">{textInput('nombre', 'Nombre', old.nombre, { required: true, autoComplete: 'given-name' })}</Field>
                            <Field label="Apellido" icon="●">{textInput('apellido', 'Apellido', old.apellido, { required: true, autoComplete: 'family-name' })}</Field>
                            <Field label="DNI" icon="▤">{textInput('dni', 'DNI', old.dni, { required: true, maxLength: 8 })}</Field>
                            <Field label="Fecha de nacimiento" icon="▦"><input type="date" name="fecha_nacimiento" defaultValue={old.fecha_nacimiento || ''} required onChange={(event) => setStudentPassword(passwordFromBirthDate(event.target.value))} /></Field>
                        </div>
                    </section>

                    <section className="nl-user-form__section">
                        <div className="nl-user-form__section-heading"><PanelIcon>♟</PanelIcon><div><h2>Ubicación académica</h2><p>Selecciona el nivel, grado y sección.</p></div></div>
                        <div className="nl-user-form__grid nl-user-form__grid--3">
                            <Field label="Nivel" icon="▦">
                                <select name="id_nivel" value={levelId} required onChange={(event) => { setLevelId(event.target.value); setGradeId(''); }}><option value="">Selecciona el nivel</option>{(formData.levels || []).map((level) => <option key={level.id} value={level.id}>{level.name}</option>)}</select>
                            </Field>
                            {!isCollege && <Field label="Grado" icon="▣"><select name="id_grado" value={gradeId} required onChange={(event) => setGradeId(event.target.value)}><option value="">Selecciona el grado</option>{grades.map((grade) => <option key={grade.id} value={grade.id}>{grade.name}</option>)}</select></Field>}
                            {!isCollege && <Field label="Sección" icon="♟"><select name="id_seccion" defaultValue={old.id_seccion || ''} required><option value="">Selecciona la sección</option>{(formData.sections || []).map((section) => <option key={section.id} value={section.id}>{section.name}</option>)}</select></Field>}
                            {isCollege && levelId && <Field label="Facultad" icon="▣"><select name="id_facultad" defaultValue={old.id_facultad || ''} required><option value="">Selecciona la facultad</option>{(formData.faculties || []).map((faculty) => <option key={faculty.id} value={faculty.id}>{faculty.name}</option>)}</select></Field>}
                        </div>
                    </section>

                    {renderAccountFields()}

                    <section className="nl-user-form__section nl-user-form__section--guardian">
                        <div className="nl-user-form__section-heading nl-user-form__section-heading--guardian"><PanelIcon>♟♟</PanelIcon><div><label className="nl-user-form__guardian-toggle"><input type="checkbox" name="registrar_apoderado" checked={includeGuardian} onChange={(event) => setIncludeGuardian(event.target.checked)} /><h2>Registrar apoderado</h2></label><p>Complete los datos del padre, madre o apoderado.</p></div></div>
                        <div hidden={!includeGuardian} className="nl-user-form__grid nl-user-form__grid--3">
                            <Field label="Nombre del apoderado" icon="●">{textInput('apoderado_nombre', 'Nombre', old.apoderado_nombre)}</Field>
                            <Field label="Apellido del apoderado" icon="●">{textInput('apoderado_apellido', 'Apellido', old.apoderado_apellido)}</Field>
                            <Field label="DNI del apoderado" icon="▤">{textInput('apoderado_dni', 'DNI', old.apoderado_dni, { maxLength: 8 })}</Field>
                        </div>
                        <button type="submit" className="nl-user-form__submit">♟ <span>Registrar Alumno</span></button>
                    </section>
                </form>
            </div>
            <div hidden={mode !== 'staff'}>
                <form className="nl-user-form__body" action={formData.staffStoreUrl} method="post">
                    <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content || ''} />
                    <section className="nl-user-form__section">
                        <div className="nl-user-form__section-heading"><PanelIcon>▤</PanelIcon><div><h2>Datos personales</h2><p>Información básica del personal.</p></div></div>
                        <div className="nl-user-form__grid nl-user-form__grid--4">
                            <Field label="Nombre" icon="●">{textInput('nombre', 'Nombre', old.nombre, { required: true })}</Field>
                            <Field label="Apellido" icon="●">{textInput('apellido', 'Apellido', old.apellido, { required: true })}</Field>
                            <Field label="DNI" icon="▤">{textInput('dni', 'DNI', old.dni, { required: true, maxLength: 8 })}</Field>
                            <Field label="Fecha de nacimiento" icon="▦"><input type="date" name="fecha_nacimiento" defaultValue={old.fecha_nacimiento || ''} required onChange={(event) => setStaffPassword(passwordFromBirthDate(event.target.value))} /></Field>
                        </div>
                    </section>
                    {renderAccountFields(true)}
                    <button type="submit" className="nl-user-form__submit">♟ <span>Registrar Personal</span></button>
                </form>
            </div>
        </div>
    );
}
