import React, { useMemo, useState } from 'react';

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const statusLabels = { activo: 'Activo', inactivo: 'Inactivo', programado: 'Programado' };

function StatusBadge({ status }) {
    return <span className={`content-status is-${status}`}>{statusLabels[status] || status}</span>;
}

function AnnouncementImage({ announcement, compact = false }) {
    if (announcement.imageUrl) {
        return <img className={compact ? 'content-thumb' : 'recent-announcement__image'} src={announcement.imageUrl} alt={`Imagen de ${announcement.title}`} loading="lazy" />;
    }

    return <span className={compact ? 'content-thumb content-thumb--empty' : 'recent-announcement__image recent-announcement__image--empty'} aria-label="Este anuncio no tiene imagen">NL</span>;
}

function Dialog({ title, onClose, children }) {
    return <div className="content-dialog-backdrop" onMouseDown={onClose}>
        <section className="content-dialog" role="dialog" aria-modal="true" aria-label={title} onMouseDown={(event) => event.stopPropagation()}>
            <header><h2>{title}</h2><button type="button" className="content-dialog__close" onClick={onClose} aria-label="Cerrar">×</button></header>
            {children}
        </section>
    </div>;
}

function PreviewDialog({ announcement, onClose }) {
    return <Dialog title="Vista previa del anuncio" onClose={onClose}>
        <div className="content-preview">
            {announcement.imageUrl && <img src={announcement.imageUrl} alt={`Imagen de ${announcement.title}`} />}
            <div className="content-preview__meta"><StatusBadge status={announcement.status} /><time>{announcement.publishedAt}</time></div>
            <h3>{announcement.title}</h3>
            <p>{announcement.description}</p>
        </div>
        <footer className="content-dialog__footer"><button type="button" className="content-button content-button--soft" onClick={onClose}>Cerrar</button></footer>
    </Dialog>;
}

function EditDialog({ announcement, onClose }) {
    return <Dialog title="Editar anuncio" onClose={onClose}>
        <form className="content-edit-form" method="POST" action={announcement.updateUrl} encType="multipart/form-data">
            <input type="hidden" name="_token" value={csrfToken()} />
            <input type="hidden" name="_method" value="PUT" />
            <label>Título del anuncio<input name="titulo" defaultValue={announcement.title} maxLength="255" required /></label>
            <label>Descripción del anuncio<textarea name="descripcion" defaultValue={announcement.description} rows="4" required /></label>
            <label>Estado<select name="estado" defaultValue={announcement.status} required>
                <option value="activo">Activo</option><option value="inactivo">Inactivo</option><option value="programado">Programado</option>
            </select></label>
            <label>Imagen<input name="imagen" type="file" accept="image/*" /><small>Opcional. Máximo 2 MB.</small></label>
            {announcement.imageUrl && <div className="content-current-image"><span>Imagen actual</span><img src={announcement.imageUrl} alt={`Imagen actual de ${announcement.title}`} /></div>}
            <footer className="content-dialog__footer"><button type="button" className="content-button content-button--soft" onClick={onClose}>Cancelar</button><button className="content-button content-button--primary">Guardar cambios</button></footer>
        </form>
    </Dialog>;
}

function DeleteDialog({ announcement, onClose }) {
    return <Dialog title="Eliminar anuncio" onClose={onClose}>
        <div className="content-delete-confirmation"><p>¿Seguro que deseas eliminar este anuncio?</p><strong>{announcement.title}</strong></div>
        <footer className="content-dialog__footer">
            <button type="button" className="content-button content-button--soft" onClick={onClose}>Cancelar</button>
            <form method="POST" action={announcement.deleteUrl}>
                <input type="hidden" name="_token" value={csrfToken()} />
                <input type="hidden" name="_method" value="DELETE" />
                <button className="content-button content-button--danger">Eliminar</button>
            </form>
        </footer>
    </Dialog>;
}

export default function AdminInstitutional({ data = {} }) {
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('todas');
    const [selected, setSelected] = useState(null);
    const [dialog, setDialog] = useState(null);
    const history = data.history || [];
    const recent = data.recent || [];
    const filteredHistory = useMemo(() => history.filter((announcement) => {
        const query = search.trim().toLocaleLowerCase('es');
        const matchesQuery = !query || `${announcement.title} ${announcement.description} ${announcement.user}`.toLocaleLowerCase('es').includes(query);
        return matchesQuery && (statusFilter === 'todas' || announcement.status === statusFilter);
    }), [history, search, statusFilter]);

    const openDialog = (type, announcement) => {
        setSelected(announcement);
        setDialog(type);
    };
    const closeDialog = () => {
        setDialog(null);
        setSelected(null);
    };

    return <div className="admin-content-page">
        <section className="content-hero" style={{ backgroundImage: `linear-gradient(90deg,rgba(5,30,58,.98),rgba(5,30,58,.88) 50%,rgba(5,30,58,.55)),url("${data.assets?.campus || ''}")` }}>
            <div><span>PÁGINA INSTITUCIONAL</span><h1>Gestión de Contenidos</h1><p>Crea, edita y administra la información del sitio web institucional.</p><i /></div>
            <blockquote>“Formamos<br />estudiantes para<br />un mejor futuro.”<i /></blockquote>
        </section>

        {data.success && <div className="content-alert content-alert--success" role="status">{data.success}</div>}
        {Object.keys(data.errors || {}).length > 0 && <div className="content-alert content-alert--error" role="alert"><strong>No se pudo guardar el anuncio.</strong><ul>{Object.values(data.errors).flat().map((error, index) => <li key={index}>{error}</li>)}</ul></div>}

        <section className="content-overview">
            <article className="content-panel content-create-panel">
                <header className="content-panel__heading"><span className="content-panel__icon">▤</span><div><h2>Crear Anuncio</h2><p>Publica información relevante en la página institucional.</p></div></header>
                <form method="POST" action={data.links?.store} encType="multipart/form-data" className="content-create-form">
                    <input type="hidden" name="_token" value={csrfToken()} />
                    <label className="sr-only" htmlFor="announcement-title">Título del anuncio</label>
                    <input id="announcement-title" name="titulo" type="text" placeholder="Título del anuncio" maxLength="255" defaultValue={data.old?.title} required />
                    <label className="sr-only" htmlFor="announcement-description">Descripción del anuncio</label>
                    <textarea id="announcement-description" name="descripcion" placeholder="Descripción del anuncio" rows="3" defaultValue={data.old?.description} required />
                    <label className="content-select-label"><span>Estado</span><select name="estado" defaultValue={data.old?.status || 'activo'} required>
                        <option value="activo">Activo</option><option value="inactivo">Inactivo</option><option value="programado">Programado</option>
                    </select></label>
                    <label className="content-file-label"><span>Imagen</span><input type="file" name="imagen" accept="image/*" /><small>Imagen opcional · Máximo 2 MB</small></label>
                    <div className="content-form-actions"><button type="submit" className="content-button content-button--primary">➤ <span>Publicar</span></button><button type="reset" className="content-button content-button--soft">↶ <span>Limpiar</span></button></div>
                </form>
            </article>

            <article className="content-panel content-recent-panel">
                <header className="content-panel__heading content-panel__heading--row"><div className="content-panel__heading-main"><span className="content-panel__plain-icon">◷</span><h2>Anuncios Recientes</h2></div><a href="#announcement-history">Ver todos</a></header>
                {recent.length ? <ul className="recent-announcement-list">{recent.map((announcement) => <li key={announcement.id}>
                    <AnnouncementImage announcement={announcement} />
                    <div className="recent-announcement__copy"><strong>{announcement.title}</strong><time>{announcement.publishedAt}</time></div>
                    <StatusBadge status={announcement.status} />
                </li>)}</ul> : <p className="content-empty-small">Todavía no hay anuncios.</p>}
            </article>
        </section>

        <section className="content-panel content-history-panel" id="announcement-history">
            <header className="content-history-heading">
                <div className="content-panel__heading"><span className="content-panel__icon">▣</span><div><h2>Historial de Anuncios</h2><p>Administra los anuncios de la página institucional.</p></div></div>
                <div className="content-history-tools">
                    <label className="content-search"><span aria-hidden="true">⌕</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Buscar anuncios..." aria-label="Buscar anuncios" /></label>
                    <label className="content-filter"><span aria-hidden="true">▽</span><select value={statusFilter} onChange={(event) => setStatusFilter(event.target.value)} aria-label="Filtrar por estado"><option value="todas">Todas</option><option value="activo">Activos</option><option value="inactivo">Inactivos</option><option value="programado">Programados</option></select></label>
                </div>
            </header>
            <div className="content-table-wrap"><table className="content-table"><thead><tr><th>#</th><th>Título</th><th>Estado</th><th>Fecha</th><th>Usuario</th><th>Vista previa</th><th>Acción</th></tr></thead>
                <tbody>{filteredHistory.map((announcement, index) => <tr key={announcement.id}>
                    <td>{index + 1}</td><td><div className="content-title-cell"><AnnouncementImage announcement={announcement} compact /><strong>{announcement.title}</strong></div></td><td><StatusBadge status={announcement.status} /></td><td>{announcement.publishedAt}</td><td>{announcement.user}</td>
                    <td><button type="button" className="content-icon-button" onClick={() => openDialog('preview', announcement)} aria-label={`Vista previa de ${announcement.title}`}>◎</button></td>
                    <td><div className="content-row-actions"><button type="button" className="content-icon-button is-edit" onClick={() => openDialog('edit', announcement)} aria-label={`Editar ${announcement.title}`}>✎</button><button type="button" className="content-icon-button is-delete" onClick={() => openDialog('delete', announcement)} aria-label={`Eliminar ${announcement.title}`}>⌫</button></div></td>
                </tr>)}</tbody>
            </table>
            {!filteredHistory.length && <p className="content-empty-small">{history.length ? 'No hay anuncios que coincidan con la búsqueda.' : 'No hay anuncios en el historial.'}</p>}</div>
        </section>

        {dialog === 'preview' && selected && <PreviewDialog announcement={selected} onClose={closeDialog} />}
        {dialog === 'edit' && selected && <EditDialog announcement={selected} onClose={closeDialog} />}
        {dialog === 'delete' && selected && <DeleteDialog announcement={selected} onClose={closeDialog} />}
    </div>;
}
