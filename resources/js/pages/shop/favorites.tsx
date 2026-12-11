import { Head, Link } from '@inertiajs/react';
import { ShopPagination, StoreProducts } from '@/components/store/store-ui';
import { catalog } from '@/routes/shop';
import type { Paged, StoreProduct } from '@/types/store';

export default function Favorites({
    products,
}: {
    products: Paged<StoreProduct>;
}) {
    return (
        <section className="shop-wrap space-y-5 py-8 md:py-12">
            <Head title="Favoritos" />
            <h1 className="shop-serif text-5xl">Mis favoritos</h1>
            {products.data.length ? (
                <StoreProducts products={products.data} />
            ) : (
                <div className="space-y-3">
                    <p className="shop-muted">
                        Guarda piezas desde su ficha para consultarlas aquí.
                    </p>
                    <Link className="shop-btn" href={catalog()}>
                        Explorar catálogo
                    </Link>
                </div>
            )}
            <ShopPagination page={products} />
        </section>
    );
}
