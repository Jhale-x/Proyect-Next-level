import React, { useState } from 'react';
import './login.css';

function Icon({ type }) {
    const paths = {
        user: (
            <>
                <circle cx="12" cy="8" r="4" />
                <path d="M5 21v-2a7 7 0 0 1 14 0v2z" />
            </>
        ),
        lock: (
            <>
                <rect x="4" y="10" width="16" height="12" rx="2" />
                <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                <circle cx="12" cy="16" r="1" />
            </>
        ),
        eye: (
            <>
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                <circle cx="12" cy="12" r="3" />
            </>
        ),
        login: (
            <>
                <path d="M10 17l5-5-5-5M15 12H3" />
                <path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6" />
            </>
        ),
        graduation: (
            <>
                <path d="m2 10 10-5 10 5-10 5-10-5Z" />
                <path d="M6 12v5c4 3 8 3 12 0v-5M22 10v6" />
            </>
        ),
        community: (
            <>
                <circle cx="9" cy="8" r="3" />
                <circle cx="17" cy="9" r="2.5" />
                <path d="M2 20v-2a7 7 0 0 1 14 0v2zM16 15a5 5 0 0 1 6 5h-4" />
            </>
        ),
        chart: (
            <>
                <rect x="3" y="13" width="4" height="8" rx="1" />
                <rect x="10" y="8" width="4" height="13" rx="1" />
                <rect x="17" y="3" width="4" height="18" rx="1" />
            </>
        ),
        settings: (
            <>
                <circle cx="12" cy="12" r="3" />
                <path d="M19 13.5l2 1.5-2 3-2.5-.7-2 1.2-.5 2.5h-4L9.5 18.5l-2-1.2L5 18l-2-3 2-1.5v-3L3 9l2-3 2.5.7 2-1.2L10 3h4l.5 2.5 2 1.2L19 6l2 3-2 1.5z" />
            </>
        )
    };

    return (
        <svg
            viewBox="0 0 24 24"
            aria-hidden="true"
            focusable="false"
        >
            {paths[type]}
        </svg>
    );
}

export default function Login() {
    const [showPassword, setShowPassword] = useState(false);

    return (
        <main className="school-login">

            {/* FONDO INSTITUCIONAL, CONSTRUIDO EN CSS */}
            <div className="background-shapes" aria-hidden="true">
                <div className="shape-blue-section" />
                <div className="shape-blue-divider" />
                <div className="shape-blue-corner" />
                <div className="shape-red-diagonal" />
                <div className="shape-red-facet-top" />
                <div className="shape-red-facet-bottom" />
            </div>

            {/* PANEL INSTITUCIONAL IZQUIERDO */}
            <section className="school-brand">

                <header className="school-header">
                    <img
                        src="/images/next-level-logo.png"
                        alt="Logo Next Level School"
                        className="school-logo-small"
                    />

                    <div className="school-name">
                        <h2>NEXT LEVEL SCHOOL</h2>

                        <div className="school-location">
                            <span />
                            <p>PUCALLPA</p>
                            <span />
                        </div>
                    </div>
                </header>

                <div className="brand-message">
                    <h1>
                        EDUCACIÓN EN
                        <br />
                        EL <strong>PRÓXIMO NIVEL</strong>
                    </h1>

                    <div className="brand-line" />

                    <p>
                        Formamos estudiantes con valores,
                        conocimiento y habilidades para un
                        mejor futuro.
                    </p>
                </div>

                <div className="school-features">

                    <div className="feature">
                        <div className="feature-icon">
                            <Icon type="graduation" />
                        </div>
                        <span>
                            Aprendizaje
                            <br />
                            de calidad
                        </span>
                    </div>

                    <div className="feature">
                        <div className="feature-icon">
                            <Icon type="community" />
                        </div>
                        <span>
                            Comunidad
                            <br />
                            educativa
                        </span>
                    </div>

                    <div className="feature">
                        <div className="feature-icon">
                            <Icon type="chart" />
                        </div>
                        <span>
                            Formación
                            <br />
                            integral
                        </span>
                    </div>

                </div>
            </section>

            {/* PANEL DERECHO TRANSPARENTE */}
            <section className="school-login-panel">

                <div className="login-card">

                    <img
                        src="/images/next-level-logo.png"
                        alt="Next Level School"
                        className="login-school-logo"
                    />

                    <div className="login-heading">
                        <h1>Bienvenido</h1>

                        <p>
                            Ingresa a tu cuenta para acceder al
                            sistema académico
                        </p>
                    </div>

                    {/* FORMULARIO ORIGINAL DE LARAVEL */}
                    <form
                        method="POST"
                        action="/auth/login-user"
                        className="school-form"
                    >
                        <input
                            type="hidden"
                            name="_token"
                            value={window.Laravel?.csrfToken || ''}
                        />

                        {/* USUARIO */}
                        <div className="school-input">
                            <span className="school-input-icon">
                                <Icon type="user" />
                            </span>

                            <input
                                type="text"
                                name="usuario"
                                placeholder="Usuario"
                                autoComplete="username"
                                required
                            />
                        </div>

                        {/* CONTRASEÑA */}
                        <div className="school-input">
                            <span className="school-input-icon">
                                <Icon type="lock" />
                            </span>

                            <input
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                placeholder="Contraseña"
                                autoComplete="current-password"
                                required
                            />

                            <button
                                type="button"
                                className="password-eye"
                                onClick={() =>
                                    setShowPassword(!showPassword)
                                }
                                aria-label={
                                    showPassword
                                        ? 'Ocultar contraseña'
                                        : 'Mostrar contraseña'
                                }
                            >
                                <Icon type="eye" />
                            </button>
                        </div>

                        {/* OPCIONES */}
                        <div className="login-options">
                            <label className="remember">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                />
                                <span>Recordarme</span>
                            </label>

                            <a
                                href="#"
                                onClick={(event) => event.preventDefault()}
                            >
                                ¿Olvidaste tu contraseña?
                            </a>
                        </div>

                        {/* BOTÓN DE ACCESO */}
                        <button
                            type="submit"
                            className="login-submit"
                        >
                            <Icon type="login" />
                            <span>Iniciar sesión</span>
                        </button>
                    </form>

                    {/* SEPARADOR */}
                    <div className="login-divider">
                        <span />
                        <b>O</b>
                        <span />
                    </div>

                    {/* ACCESOS POR TIPO DE USUARIO */}
                    <div className="role-access">

                        <a
                            href="/auth/login-colegio"
                            className="role-card"
                        >
                            <Icon type="graduation" />
                            <strong>Alumno</strong>
                        </a>

                        <a
                            href="/auth/login-academia"
                            className="role-card"
                        >
                            <Icon type="community" />
                            <strong>Docente</strong>
                        </a>

                        <a
                            href="/auth/login-user"
                            className="role-card"
                        >
                            <Icon type="settings" />
                            <strong>Administrador</strong>
                        </a>

                    </div>
                </div>
            </section>
        </main>
    );
}
