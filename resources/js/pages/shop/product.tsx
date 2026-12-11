import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Heart, Image, Package, ShoppingBag } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { ShopPrice, StoreProducts } from '@/components/store/store-ui';
import { catalog } from '@/routes/shop';
import { store } from '@/routes/shop/cart';
import {
    destroy as removeFavorite,
    index as favorites,
    store as addFavorite,
} from '@/routes/shop/favorites';
import type {
    StoreProduct,
    StoreProductDetails,
    StoreVariant,
} from '@/types/store';

function variantLabel(variant: StoreVariant) {
    return [variant.size, variant.color, variant.material, variant.finish]
        .filter(Boolean)
        .join(' · ');
}

export default function ProductPage({
    product,
    favorite,
    related,
}: {
    product: StoreProductDetails;
    favorite: boolean;
    related: StoreProduct[];
}) {
    return (
        <ProductDetail
            key={product.id}
            product={product}
            favorite={favorite}
            related={related}
        />
    );
}

function ProductDetail({
    product,
    favorite,
    related,
}: {
    product: StoreProductDetails;
    favorite: boolean;
    related: StoreProduct[];
}) {
    const { auth } = usePage().props;
    const [selectedPhoto, setSelectedPhoto] = useState(0);
    const [selectedVariant, setSelectedVariant] = useState<number>();
    const [savingFavorite, setSavingFavorite] = useState(false);
    const form = useForm({ quantity: '1', variant_id: '' });
    const variant = product.variants.find(
        (choice) => choice.id === selectedVariant,
    );
    const available = variant?.available ?? product.available;
    const photo = product.photos[selectedPhoto] ?? product.photos[0];
    const canAdd =
        (product.variants.length === 0 || variant !== undefined) &&
        available > 0;

    function add(event: FormEvent) {
        event.preventDefault();
        form.transform(({ quantity }) => ({
            quantity,
            variant_id: variant?.id ?? null,
        }));
        form.post(store(product.id).url);
    }

    return (
        <article className="shop-wrap space-y-5 py-6 md:space-y-7 md:py-10">
            <Head title={product.name} />
            <nav
                aria-label="Ubicación"
                className="shop-muted flex flex-wrap items-center gap-2 text-sm"
            >
                <Link
                    href={catalog()}
                    className="shop-link inline-flex items-center gap-2"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Catálogo
                </Link>
                {product.category && (
                    <>
                        <span aria-hidden>/</span>
                        <Link
                            href={catalog({
                                query: { category_id: product.category_id },
                            })}
                            className="shop-link"
                        >
                            {product.category}
                        </Link>
                    </>
                )}
            </nav>
            <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-14">
                <section aria-label="Galería" className="min-w-0 space-y-2.5">
                    <div className="shop-surface shop-panel aspect-[5/4] overflow-hidden sm:aspect-square">
                        {photo ? (
                            <img
                                src={photo}
                                alt={product.name}
                                fetchPriority="high"
                                className="h-full w-full object-contain"
                            />
                        ) : (
                            <div className="shop-muted flex h-full flex-col items-center justify-center gap-2 text-sm">
                                <Image className="size-7" aria-hidden />
                                Fotografía no disponible
                            </div>
                        )}
                    </div>
                    {product.photos.length > 1 && (
                        <div className="flex gap-2 overflow-x-auto py-1">
                            {product.photos.map((image, index) => (
                                <button
                                    key={image}
                                    type="button"
                                    aria-pressed={selectedPhoto === index}
                                    aria-label={'Ver fotografía ' + (index + 1)}
                                    className="shop-line size-16 shrink-0 overflow-hidden rounded-sm border aria-pressed:border-[var(--shop-accent)] aria-pressed:ring-1 aria-pressed:ring-[var(--shop-accent)] sm:size-20"
                                    onClick={() => setSelectedPhoto(index)}
                                >
                                    <img
                                        src={image}
                                        alt=""
                                        loading="lazy"
                                        className="h-full w-full object-cover"
                                    />
                                </button>
                            ))}
                        </div>
                    )}
                </section>
                <div className="min-w-0 space-y-5 lg:py-5">
                    <div className="space-y-2">
                        {product.category && (
                            <p className="shop-muted text-sm">
                                {product.category}
                            </p>
                        )}
                        <h1 className="shop-serif text-4xl leading-tight wrap-anywhere md:text-6xl">
                            {product.name}
                        </h1>
                        <p className="shop-muted text-xs">SKU {product.sku}</p>
                        <ShopPrice
                            className="text-2xl"
                            price={product.price}
                            promotional={product.promotional_price}
                        />
                    </div>
                    {product.description && (
                        <p className="shop-muted shop-line border-t pt-4 leading-relaxed whitespace-pre-line">
                            {product.description}
                        </p>
                    )}
                    {product.variants.length > 0 && (
                        <fieldset className="shop-line space-y-3 border-t pt-4">
                            <legend className="pr-2 font-semibold">
                                Selecciona una variante
                            </legend>
                            <div className="flex flex-wrap gap-2">
                                {product.variants.map((choice) => (
                                    <label
                                        key={choice.id}
                                        className="shop-line flex min-h-11 min-w-0 cursor-pointer items-start gap-2 rounded-lg border px-3 py-2.5 text-sm has-checked:border-[var(--shop-accent)] has-checked:bg-[var(--shop-panel)]"
                                    >
                                        <input
                                            className="mt-0.5 shrink-0 accent-[var(--shop-accent)]"
                                            name="variant"
                                            type="radio"
                                            checked={
                                                choice.id === selectedVariant
                                            }
                                            onChange={() =>
                                                setSelectedVariant(choice.id)
                                            }
                                        />
                                        <span className="wrap-anywhere">
                                            {variantLabel(choice) || 'Variante'}
                                            {choice.available === 0 && (
                                                <span className="shop-muted">
                                                    {' '}
                                                    · Agotada
                                                </span>
                                            )}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    )}
                    <p
                        className="shop-panel flex flex-wrap items-center gap-2 rounded-lg p-3 text-sm font-semibold"
                        aria-live="polite"
                    >
                        <Package className="size-4" aria-hidden />
                        {available > 0 &&
                        product.variants.length > 0 &&
                        !variant
                            ? 'Elige una variante para ver sus existencias'
                            : available > 0
                              ? available +
                                (available === 1
                                    ? ' unidad disponible'
                                    : ' unidades disponibles')
                              : 'Agotado'}
                    </p>
                    <form
                        onSubmit={add}
                        aria-busy={form.processing}
                        className="space-y-2"
                    >
                        <div className="flex flex-wrap items-end gap-3">
                            <label className="w-24 text-sm">
                                Unidades
                                <input
                                    type="number"
                                    className="shop-input mt-1"
                                    min="1"
                                    max={canAdd ? Math.min(available, 999) : 1}
                                    required
                                    disabled={!canAdd || form.processing}
                                    aria-invalid={Boolean(form.errors.quantity)}
                                    aria-describedby={
                                        form.errors.quantity ||
                                        form.errors.variant_id
                                            ? 'add-to-cart-error'
                                            : undefined
                                    }
                                    value={form.data.quantity}
                                    onChange={(event) =>
                                        form.setData(
                                            'quantity',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <button
                                type="submit"
                                className="shop-btn"
                                disabled={!canAdd || form.processing}
                            >
                                <ShoppingBag className="size-4" aria-hidden />
                                {form.processing
                                    ? 'Agregando…'
                                    : 'Agregar al carrito'}
                            </button>
                        </div>
                        <InputError
                            id="add-to-cart-error"
                            message={
                                form.errors.quantity ?? form.errors.variant_id
                            }
                        />
                    </form>
                    {auth.user?.role === 'customer' ? (
                        <button
                            type="button"
                            className="shop-btn shop-btn-secondary"
                            aria-pressed={favorite}
                            disabled={savingFavorite}
                            onClick={() => {
                                const options = {
                                    preserveScroll: true,
                                    onStart: () => setSavingFavorite(true),
                                    onFinish: () => setSavingFavorite(false),
                                };
                                if (favorite) {
                                    router.delete(
                                        removeFavorite(product.id).url,
                                        options,
                                    );
                                } else {
                                    router.put(
                                        addFavorite(product.id).url,
                                        {},
                                        options,
                                    );
                                }
                            }}
                        >
                            <Heart className="size-4" aria-hidden />
                            {savingFavorite
                                ? 'Guardando…'
                                : favorite
                                  ? 'Quitar de favoritos'
                                  : 'Guardar en favoritos'}
                        </button>
                    ) : (
                        !auth.user && (
                            <Link
                                href={favorites()}
                                className="shop-link text-sm"
                            >
                                Ingresa para guardar favoritos
                            </Link>
                        )
                    )}
                </div>
            </div>
            {related.length > 0 && (
                <section
                    className="shop-line space-y-4 border-t pt-7"
                    aria-labelledby="related-products"
                >
                    <h2 className="shop-serif text-3xl" id="related-products">
                        Piezas relacionadas
                    </h2>
                    <StoreProducts products={related} />
                </section>
            )}
        </article>
    );
}
