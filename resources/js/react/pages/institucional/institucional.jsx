import React from 'react';

function AnnouncementCard({ announcement }) {
    return (
        <article className="public-news-card">
            {announcement.imageUrl && (
                <img
                    className="public-news-card__image"
                    src={announcement.imageUrl}
                    alt={`Imagen del anuncio: ${announcement.title}`}
                    loading="lazy"
                />
            )}
            <div className="public-news-card__body">
                <div className="public-news-card__heading">
                    <h2>{announcement.title}</h2>
                    <span className={`public-news-card__status is-${announcement.statusKey}`}>
                        {announcement.status}
                    </span>
                </div>
                <time className="public-news-card__date">Publicado el {announcement.publishedAt}</time>
                <p>{announcement.description}</p>
            </div>
        </article>
    );
}

export default function InstitutionalPage({ data = {} }) {
    const announcements = data.announcements || [];

    return (
        <main className="public-institutional">
            <header className="public-institutional__topbar">
                <a className="public-institutional__brand" href={data.pageUrl} aria-label="Next Level School, página institucional">
                    <img src={data.logoUrl} alt="" />
                    <span><strong>NEXT LEVEL SCHOOL</strong><small>PUCALLPA</small></span>
                </a>
                <a className="public-institutional__portal" href={data.intranetUrl}>Ir a Intranet <span aria-hidden="true">↗</span></a>
            </header>

            <section className="public-institutional__hero">
                <div className="public-institutional__hero-copy">
                    <span className="public-institutional__eyebrow">NEXT LEVEL SCHOOL · PUCALLPA</span>
                    <h1>{data.title || 'Página Institucional'}</h1>
                    <i aria-hidden="true" />
                    <p>{data.description || 'Noticias y comunicados oficiales de Next Level.'}</p>
                </div>
                <div className="public-institutional__hero-mark" aria-hidden="true">NL</div>
            </section>

            <section className="public-institutional__news" aria-labelledby="public-news-title">
                <div className="public-institutional__section-heading">
                    <div>
                        <span className="public-institutional__eyebrow">COMUNICACIÓN OFICIAL</span>
                        <h2 id="public-news-title">Noticias y comunicados</h2>
                    </div>
                    <span className="public-institutional__count">
                        {announcements.length} {announcements.length === 1 ? 'anuncio publicado' : 'anuncios publicados'}
                    </span>
                </div>

                {announcements.length > 0 ? (
                    <div className="public-institutional__list">
                        {announcements.map((announcement) => (
                            <AnnouncementCard key={announcement.id} announcement={announcement} />
                        ))}
                    </div>
                ) : (
                    <div className="public-institutional__empty">
                        <span aria-hidden="true">▤</span>
                        <h3>Aún no hay anuncios institucionales publicados</h3>
                    </div>
                )}
            </section>

            <footer className="public-institutional__footer">
                <span>Next Level School · Pucallpa</span>
                <a href={data.intranetUrl}>Acceso a la intranet</a>
            </footer>
        </main>
    );
}
