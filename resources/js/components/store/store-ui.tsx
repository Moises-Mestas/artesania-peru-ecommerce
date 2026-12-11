import { Link } from '@inertiajs/react';
import { ArrowRight, Image } from 'lucide-react';
import type { ReactNode } from 'react';
import { amountInSoles } from '@/components/catalog/catalog-ui';
import { show } from '@/routes/shop/products';
import type { Paged, PublicPublication, StoreProduct } from '@/types/store';

export function ShopLink({
    href,
    children,
    className = 'shop-btn',
}: {
    href: string;
    children: ReactNode;
    className?: string;
}) {
    return href.startsWith('/') && !href.startsWith('//') ? (
        <Link href={href} className={className}>
            {children}
        </Link>
    ) : (
        <a href={href} className={className} rel="noopener noreferrer">
            {children}
        </a>
    );
}

export function ShopPrice({
    price,
    promotional,
    className,
}: {
    price: string;
    promotional: string | null;
    className?: string;
}) {
    return (
        <span className={className}>
            {promotional !== null ? (
                <span className="inline-flex flex-wrap items-baseline gap-x-2">
                    <strong className="text-[var(--shop-accent)]">
                        <span className="sr-only">Precio en oferta </span>
                        {amountInSoles.format(Number(promotional))}
                    </strong>
                    <s className="shop-muted text-sm">
                        <span className="sr-only">Precio anterior </span>
                        {amountInSoles.format(Number(price))}
                    </s>
                </span>
            ) : (
                <strong>{amountInSoles.format(Number(price))}</strong>
            )}
        </span>
    );
}

export function ShopProductCard({ product }: { product: StoreProduct }) {
    return (
        <Link
            href={show(product.id)}
            className="shop-card shop-card-frame group flex h-full min-w-0 flex-col overflow-hidden"
        >
            <div className="shop-media shop-panel relative aspect-[4/5] overflow-hidden">
                {product.photo_url ? (
                    <img
                        src={product.photo_url}
                        alt=""
                        loading="lazy"
                        decoding="async"
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <div className="shop-muted grid h-full place-items-center">
                        <Image className="size-7" aria-hidden />
                    </div>
                )}
                {(product.promotional_price !== null ||
                    product.available === 0) && (
                    <div className="absolute top-2 left-2 rounded-full bg-[var(--shop-surface)] px-2.5 py-1 text-xs font-semibold shadow-sm sm:top-3 sm:left-3">
                        {product.available === 0 ? 'Agotado' : 'Oferta'}
                    </div>
                )}
            </div>
            <div className="flex flex-1 flex-col gap-1 p-3 sm:p-4">
                {product.category && (
                    <p className="shop-muted text-xs wrap-anywhere">
                        {product.category}
                    </p>
                )}
                <h3 className="shop-serif text-lg leading-tight font-semibold wrap-anywhere group-hover:text-[var(--shop-accent)] sm:text-2xl">
                    {product.name}
                </h3>
                <ShopPrice
                    price={product.price}
                    promotional={product.promotional_price}
                    className="mt-auto pt-1.5 text-sm tabular-nums"
                />
            </div>
        </Link>
    );
}

export function StoreProducts({ products }: { products: StoreProduct[] }) {
    return (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4">
            {products.map((product) => (
                <ShopProductCard key={product.id} product={product} />
            ))}
        </div>
    );
}

export function PublicationCard({
    publication,
}: {
    publication: PublicPublication;
}) {
    return (
        <article className="shop-surface grid min-w-0 overflow-hidden sm:grid-cols-[minmax(0,0.97fr)_minmax(0,1fr)]">
            {publication.image_url && (
                <img
                    src={publication.image_url}
                    alt={publication.image_alt ?? ''}
                    loading="lazy"
                    className="aspect-[4/3] h-full w-full object-cover"
                />
            )}
            <div
                className={
                    'flex flex-col items-start justify-center gap-3 p-5 sm:p-6' +
                    (publication.image_url ? '' : ' sm:col-span-2')
                }
            >
                <h3 className="shop-serif text-2xl font-semibold wrap-anywhere">
                    {publication.title}
                </h3>
                {publication.description && (
                    <p className="shop-muted text-sm leading-relaxed whitespace-pre-line">
                        {publication.description}
                    </p>
                )}
                {publication.link_url && (
                    <ShopLink
                        href={publication.link_url}
                        className="shop-link inline-flex items-center gap-1.5 text-sm font-semibold"
                    >
                        <span>
                            Ver publicación
                            <span className="sr-only">
                                {' '}
                                {publication.title}
                            </span>
                        </span>{' '}
                        <ArrowRight className="size-4" aria-hidden />
                    </ShopLink>
                )}
            </div>
        </article>
    );
}

export function ShopPagination({ page }: { page: Paged<unknown> }) {
    return page.last_page > 1 ? (
        <nav
            aria-label="Páginas del catálogo"
            className="shop-line flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm"
        >
            <span className="shop-muted">
                Página {page.current_page} de {page.last_page}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Link
                        href={page.prev_page_url}
                        className="shop-btn shop-btn-secondary"
                    >
                        Anterior
                    </Link>
                )}
                {page.next_page_url && (
                    <Link
                        href={page.next_page_url}
                        className="shop-btn shop-btn-secondary"
                    >
                        Siguiente
                    </Link>
                )}
            </div>
        </nav>
    ) : null;
}
