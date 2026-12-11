import { Link, usePage } from '@inertiajs/react';
import { Search, ShoppingBag } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { dashboard, home, login } from '@/routes';
/* @chisel-registration */
import { register } from '@/routes';
/* @end-chisel-registration */
import { catalog } from '@/routes/shop';
import { about } from '@/routes/shop/business';
import { index as cart } from '@/routes/shop/cart';
import { index as favorites } from '@/routes/shop/favorites';

export default function StoreLayout({ children }: PropsWithChildren) {
    const {
        props: { auth, business },
        url,
    } = usePage();
    const [path, query] = url.split('?');
    const selection = new URLSearchParams(query).get('selection');

    return (
        <div className="storefront flex flex-col">
            <header className="shop-line border-b">
                <div className="shop-wrap flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2.5 md:py-3.5">
                    <Link
                        href={home()}
                        className="flex max-w-full min-w-0 items-center gap-2.5"
                        aria-label={business.name + ', inicio'}
                    >
                        {business.logo_url ? (
                            <img
                                src={business.logo_url}
                                alt=""
                                className="size-10 shrink-0 object-contain"
                            />
                        ) : (
                            <span
                                className="grid size-8 shrink-0 place-items-center rounded-full bg-[var(--shop-accent)] text-[var(--shop-surface)]"
                                aria-hidden
                            >
                                ◆
                            </span>
                        )}
                        <span className="shop-serif min-w-0 text-2xl font-semibold break-words sm:text-3xl">
                            {business.name}
                        </span>
                    </Link>
                    <nav
                        aria-label="Tienda"
                        className="order-3 flex w-full flex-wrap items-center gap-x-5 text-sm font-medium md:order-none md:w-auto md:gap-x-7"
                    >
                        <Link
                            href={catalog()}
                            className="shop-link flex min-h-11 items-center gap-1.5"
                            aria-current={
                                path === catalog().url && !selection
                                    ? 'page'
                                    : undefined
                            }
                        >
                            <Search className="size-4" aria-hidden />
                            Catálogo
                        </Link>
                        <Link
                            href={catalog({ query: { selection: 'recent' } })}
                            className="shop-link inline-flex min-h-11 items-center"
                            aria-current={
                                path === catalog().url && selection === 'recent'
                                    ? 'page'
                                    : undefined
                            }
                        >
                            Novedades
                        </Link>
                        <Link
                            href={catalog({ query: { selection: 'offers' } })}
                            className="shop-link inline-flex min-h-11 items-center"
                            aria-current={
                                path === catalog().url && selection === 'offers'
                                    ? 'page'
                                    : undefined
                            }
                        >
                            Ofertas
                        </Link>
                    </nav>
                    <nav
                        aria-label="Tu cuenta"
                        className="flex max-w-full flex-wrap items-center gap-x-3 gap-y-1 text-sm sm:gap-x-4"
                    >
                        <Link
                            href={cart()}
                            className="shop-link inline-flex min-h-11 items-center gap-1.5"
                            aria-current={
                                path === cart().url ? 'page' : undefined
                            }
                        >
                            <ShoppingBag className="size-4" aria-hidden />
                            Carrito
                        </Link>
                        {auth.user ? (
                            <Link
                                href={auth.dashboardUrl ?? dashboard().url}
                                className="shop-btn shop-btn-secondary"
                            >
                                Mi panel
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="shop-link inline-flex min-h-11 items-center font-medium"
                                >
                                    Ingresar
                                </Link>
                                {/* @chisel-registration */}
                                <Link
                                    href={register()}
                                    className="shop-btn shop-btn-secondary"
                                >
                                    Registro
                                </Link>
                                {/* @end-chisel-registration */}
                            </>
                        )}
                    </nav>
                </div>
            </header>
            <main id="contenido-principal" tabIndex={-1} className="flex-1">
                {children}
            </main>
            <footer className="shop-line border-t">
                <div className="shop-wrap flex flex-wrap items-center justify-between gap-4 py-7">
                    <div className="min-w-0 space-y-1">
                        <Link
                            href={home()}
                            className="shop-serif text-2xl break-words"
                        >
                            {business.name}
                        </Link>
                        {business.location && (
                            <p className="shop-muted text-sm break-words">
                                {business.location}
                            </p>
                        )}
                    </div>
                    <nav
                        aria-label="Información del negocio"
                        className="flex flex-wrap gap-x-5 gap-y-2 text-sm"
                    >
                        {auth.user?.role === 'customer' && (
                            <Link href={favorites()} className="shop-link">
                                Favoritos
                            </Link>
                        )}
                        <Link href={about()} className="shop-link">
                            {business.has_policies
                                ? 'Contacto y políticas'
                                : 'Sobre la tienda'}
                        </Link>
                        {business.email && (
                            <a
                                href={'mailto:' + business.email}
                                className="shop-link"
                            >
                                Correo
                            </a>
                        )}
                        {business.phone && (
                            <a
                                href={
                                    'tel:' +
                                    business.phone.replace(/[^+\d]/g, '')
                                }
                                className="shop-link"
                            >
                                Teléfono
                            </a>
                        )}
                        {(['instagram', 'facebook', 'tiktok'] as const).map(
                            (network) =>
                                business[network] && (
                                    <a
                                        key={network}
                                        href={business[network]}
                                        rel="noopener noreferrer"
                                        target="_blank"
                                        className="shop-link capitalize"
                                    >
                                        {network === 'tiktok'
                                            ? 'TikTok'
                                            : network}
                                    </a>
                                ),
                        )}
                    </nav>
                </div>
            </footer>
        </div>
    );
}
