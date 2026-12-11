import { Head, Link, usePoll } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, Image, Megaphone } from 'lucide-react';
import {
    PublicationCard,
    ShopLink,
    StoreProducts,
} from '@/components/store/store-ui';
import { catalog } from '@/routes/shop';
import type {
    PublicPublication,
    StoreCategory,
    StoreProduct,
} from '@/types/store';

const photoSource =
    'https://commons.wikimedia.org/wiki/File:Andean_ponchos_stall_at_the_Mercado_Artesanal_de_Pisac_in_Cusco,_Peru.jpg';

type Props = {
    publications: PublicPublication[];
    categories: (StoreCategory & { photo_url: string | null })[];
    featured: StoreProduct[];
    offers: StoreProduct[];
    recent: StoreProduct[];
};

export default function Welcome({
    publications,
    categories,
    featured,
    offers,
    recent,
}: Props) {
    usePoll(60000, {
        only: ['publications', 'categories', 'featured', 'offers', 'recent'],
    });

    const [hero, ...banners] = publications.filter(
        (publication) => publication.type === 'banner',
    );
    const announcements = publications.filter(
        (publication) => publication.type === 'announcement',
    );
    const promotions = publications.filter(
        (publication) => publication.type === 'promotion',
    );
    const collections = [
        {
            title: 'Piezas destacadas',
            selection: 'featured',
            products: featured,
        },
        { title: 'Ofertas', selection: 'offers', products: offers },
        { title: 'Novedades', selection: 'recent', products: recent },
    ];
    const editorial = !hero?.image_url;

    return (
        <>
            <Head title="Inicio" />
            {announcements.length > 0 && (
                <section
                    aria-label="Anuncios de la tienda"
                    className="shop-announcement border-b border-[var(--shop-line)] bg-[var(--shop-ink)] text-[#fffaf0]"
                >
                    <ul className="shop-wrap space-y-2 py-2.5 text-center text-sm">
                        {announcements.map((announcement) => (
                            <li
                                key={announcement.id}
                                className="flex flex-wrap items-center justify-center gap-x-3 gap-y-1"
                            >
                                {announcement.image_url && (
                                    <img
                                        src={announcement.image_url}
                                        alt={announcement.image_alt ?? ''}
                                        className="size-8 shrink-0 rounded-sm object-cover"
                                    />
                                )}
                                {!announcement.image_url && (
                                    <Megaphone
                                        className="size-4 shrink-0"
                                        aria-hidden
                                    />
                                )}
                                <strong>{announcement.title}</strong>
                                {announcement.description && (
                                    <span>{announcement.description}</span>
                                )}
                                {announcement.link_url && (
                                    <ShopLink
                                        className="shop-link font-medium underline underline-offset-4"
                                        href={announcement.link_url}
                                    >
                                        Ver anuncio
                                    </ShopLink>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <div className="shop-wrap space-y-12 py-5 sm:py-7 md:space-y-16">
                <section className="shop-hero grid items-center gap-5 overflow-hidden rounded-[1.1rem] p-4 sm:gap-7 sm:p-6 md:grid-cols-[minmax(0,0.87fr)_minmax(0,1.13fr)] lg:gap-10 lg:p-8">
                    <div className="min-w-0 space-y-4 px-1 pt-3 md:space-y-6 lg:px-5">
                        <h1 className="shop-serif text-[clamp(2.5rem,5.6vw,5.7rem)] leading-[1.02] [overflow-wrap:anywhere]">
                            {hero ? (
                                hero.title
                            ) : (
                                <>
                                    Artesanía
                                    <br />
                                    <em className="text-[var(--shop-accent)]">
                                        peruana
                                    </em>
                                </>
                            )}
                        </h1>
                        {(hero?.description || !hero) && (
                            <p className="shop-muted max-w-sm leading-relaxed whitespace-pre-line md:text-lg">
                                {hero?.description ??
                                    'Cerámica, textiles y piezas artesanales del Perú. Encuentra sus materiales, acabados y opciones de entrega.'}
                            </p>
                        )}
                        <div className="flex flex-wrap items-center gap-3">
                            {hero?.link_url ? (
                                <ShopLink href={hero.link_url}>
                                    Ver publicación{' '}
                                    <ArrowUpRight
                                        className="size-4"
                                        aria-hidden
                                    />
                                </ShopLink>
                            ) : null}
                            <Link
                                href={catalog()}
                                className={
                                    hero?.link_url
                                        ? 'shop-btn shop-btn-secondary'
                                        : 'shop-btn'
                                }
                            >
                                Explorar catálogo{' '}
                                <ArrowRight className="size-4" aria-hidden />
                            </Link>
                        </div>
                    </div>
                    <figure className="min-w-0">
                        <div className="shop-hero-media rounded-[0.85rem]">
                            <img
                                src={
                                    hero?.image_url ??
                                    '/editorial/pisac-ponchos.jpg'
                                }
                                alt={
                                    editorial
                                        ? 'Tejidos andinos en el Mercado Artesanal de Písac, Cusco'
                                        : (hero.image_alt ?? '')
                                }
                                fetchPriority="high"
                                className="h-full w-full object-cover"
                            />
                        </div>
                        {editorial && (
                            <figcaption className="shop-muted flex flex-wrap justify-between gap-x-3 pt-2 text-xs">
                                <span>Mercado Artesanal de Písac, Cusco</span>
                                <span>
                                    <a className="shop-link" href={photoSource}>
                                        H.dav.are
                                    </a>{' '}
                                    ·{' '}
                                    <a
                                        className="shop-link"
                                        href="https://creativecommons.org/licenses/by-sa/4.0/"
                                    >
                                        CC BY-SA 4.0
                                    </a>
                                </span>
                            </figcaption>
                        )}
                    </figure>
                </section>

                {categories.length > 0 && (
                    <section
                        className="space-y-4"
                        aria-labelledby="shop-categories"
                    >
                        <h2
                            className="shop-serif text-3xl md:text-4xl"
                            id="shop-categories"
                        >
                            Explorar por categoría
                        </h2>
                        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                            {categories.map((category) => (
                                <Link
                                    key={category.id}
                                    href={catalog({
                                        query: { category_id: category.id },
                                    })}
                                    className="shop-card shop-surface group grid min-w-0 overflow-hidden hover:border-[var(--shop-accent)]"
                                >
                                    <div className="shop-media shop-panel grid aspect-[2/1] place-items-center overflow-hidden">
                                        {category.photo_url ? (
                                            <img
                                                src={category.photo_url}
                                                alt=""
                                                loading="lazy"
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <Image
                                                className="shop-muted size-5"
                                                aria-hidden
                                            />
                                        )}
                                    </div>
                                    <div className="space-y-1 p-3 sm:p-4">
                                        <span className="shop-serif block text-xl font-semibold wrap-anywhere sm:text-2xl">
                                            {category.name}
                                        </span>
                                        <span className="shop-muted flex items-center justify-between gap-2 text-xs">
                                            {category.products_count}{' '}
                                            {category.products_count === 1
                                                ? 'pieza'
                                                : 'piezas'}{' '}
                                            <ArrowUpRight
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

                {banners.length > 0 && (
                    <section
                        aria-label="Banners de la tienda"
                        className="grid gap-4 lg:grid-cols-2"
                    >
                        {banners.map((banner) => (
                            <PublicationCard
                                key={banner.id}
                                publication={banner}
                            />
                        ))}
                    </section>
                )}

                {promotions.length > 0 && (
                    <section className="space-y-4">
                        <h2 className="shop-serif text-3xl md:text-4xl">
                            Promociones
                        </h2>
                        <div className="grid gap-4 lg:grid-cols-2">
                            {promotions.map((promotion) => (
                                <PublicationCard
                                    key={promotion.id}
                                    publication={promotion}
                                />
                            ))}
                        </div>
                    </section>
                )}

                {collections
                    .filter(({ products }) => products.length)
                    .map(({ title, selection, products }) => (
                        <section
                            key={selection}
                            className="shop-line space-y-5 border-t pt-8"
                        >
                            <div className="flex flex-wrap items-end justify-between gap-2">
                                <h2 className="shop-serif text-4xl md:text-5xl">
                                    {title}
                                </h2>
                                <Link
                                    href={catalog({ query: { selection } })}
                                    className="shop-link shop-muted inline-flex items-center gap-1.5 text-sm"
                                >
                                    Ver {title.toLocaleLowerCase('es-PE')}{' '}
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden
                                    />
                                </Link>
                            </div>
                            <StoreProducts products={products} />
                        </section>
                    ))}

                {!recent.length && (
                    <section className="shop-line flex flex-wrap items-center justify-between gap-3 border-t pt-6">
                        <div>
                            <h2 className="shop-serif text-3xl">Catálogo</h2>
                            <p className="shop-muted mt-2 text-sm">
                                Las próximas piezas aparecerán aquí cuando estén
                                publicadas.
                            </p>
                        </div>
                        <Link
                            href={catalog()}
                            className="shop-btn shop-btn-secondary"
                        >
                            Ir al catálogo
                        </Link>
                    </section>
                )}
            </div>
        </>
    );
}
