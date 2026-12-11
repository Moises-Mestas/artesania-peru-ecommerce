import { Head, Link, useForm } from '@inertiajs/react';
import { Search, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ShopPagination, StoreProducts } from '@/components/store/store-ui';
import { catalog } from '@/routes/shop';
import type { Paged, StoreCategory, StoreProduct } from '@/types/store';

type Filters = {
    q?: string | null;
    category_id?: string | number | null;
    min_price?: string | number | null;
    max_price?: string | number | null;
    availability?: string | null;
    selection?: string | null;
};

type Props = {
    products: Paged<StoreProduct>;
    categories: StoreCategory[];
    filters: Filters;
};

const titles: Record<string, string> = {
    offers: 'Ofertas',
    featured: 'Piezas destacadas',
    recent: 'Novedades',
};

export default function StoreCatalog(props: Props) {
    return <CatalogResults key={JSON.stringify(props.filters)} {...props} />;
}

function CatalogResults({ products, categories, filters }: Props) {
    const [showFilters, setShowFilters] = useState(false);
    const form = useForm({
        q: filters.q ?? '',
        category_id: String(filters.category_id ?? ''),
        min_price: String(filters.min_price ?? ''),
        max_price: String(filters.max_price ?? ''),
        availability: filters.availability ?? '',
        selection: filters.selection ?? '',
    });
    const category = categories.find(
        (item) => String(item.id) === String(filters.category_id),
    );
    const title =
        titles[filters.selection ?? ''] ?? category?.name ?? 'Catálogo';
    const hasFilters = Object.values(filters).some(Boolean);

    function search(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.get(catalog().url, { preserveScroll: true });
    }

    return (
        <div className="shop-wrap py-8 md:py-12">
            <Head title={title} />
            <header className="shop-hero space-y-2 rounded-[1.1rem] p-5 sm:p-8">
                <h1 className="shop-serif text-4xl wrap-anywhere md:text-6xl">
                    {title}
                </h1>
                <p className="shop-muted text-sm">
                    {products.total} {products.total === 1 ? 'pieza' : 'piezas'}
                </p>
            </header>
            <div className="grid items-start gap-5 pt-5 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-7">
                <form
                    onSubmit={search}
                    aria-busy={form.processing}
                    className="shop-surface grid min-w-0 gap-3 p-3 sm:p-4"
                >
                    <h2 className="hidden items-center gap-2 text-sm font-semibold lg:flex">
                        <SlidersHorizontal className="size-4" aria-hidden />
                        Filtrar el catálogo
                    </h2>
                    <label className="grid min-w-0 gap-1.5 text-sm">
                        Buscar
                        <input
                            type="search"
                            className="shop-input"
                            maxLength={120}
                            value={form.data.q}
                            onChange={(event) =>
                                form.setData('q', event.target.value)
                            }
                            placeholder="Nombre o SKU"
                        />
                    </label>
                    <button
                        type="button"
                        className="shop-btn shop-btn-secondary justify-self-start lg:hidden"
                        aria-controls="catalog-filters"
                        aria-expanded={showFilters}
                        onClick={() => setShowFilters(!showFilters)}
                    >
                        <SlidersHorizontal className="size-4" aria-hidden />{' '}
                        Filtros
                    </button>
                    <div
                        id="catalog-filters"
                        className={
                            (showFilters ? 'grid' : 'hidden') +
                            ' min-w-0 gap-3 sm:grid-cols-2 lg:grid lg:grid-cols-1'
                        }
                    >
                        <label className="grid min-w-0 gap-1.5 text-sm">
                            Categoría
                            <select
                                className="shop-input"
                                value={form.data.category_id}
                                onChange={(event) =>
                                    form.setData(
                                        'category_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Todas</option>
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <div className="grid min-w-0 grid-cols-2 gap-2 sm:col-span-2 lg:col-span-1">
                            <label className="grid min-w-0 gap-1.5 text-sm">
                                Desde (S/)
                                <input
                                    type="number"
                                    className="shop-input"
                                    min="0"
                                    inputMode="decimal"
                                    aria-invalid={Boolean(
                                        form.errors.min_price,
                                    )}
                                    step="0.01"
                                    value={form.data.min_price}
                                    onChange={(event) =>
                                        form.setData(
                                            'min_price',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="grid min-w-0 gap-1.5 text-sm">
                                Hasta (S/)
                                <input
                                    type="number"
                                    className="shop-input"
                                    min="0"
                                    inputMode="decimal"
                                    aria-invalid={Boolean(
                                        form.errors.max_price,
                                    )}
                                    step="0.01"
                                    value={form.data.max_price}
                                    onChange={(event) =>
                                        form.setData(
                                            'max_price',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                        </div>
                        <label className="grid min-w-0 gap-1.5 text-sm">
                            Disponibilidad
                            <select
                                className="shop-input"
                                value={form.data.availability}
                                onChange={(event) =>
                                    form.setData(
                                        'availability',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Todas</option>
                                <option value="available">Disponible</option>
                                <option value="exhausted">Agotado</option>
                            </select>
                        </label>
                        <label className="grid min-w-0 gap-1.5 text-sm">
                            Colección
                            <select
                                className="shop-input"
                                value={form.data.selection}
                                onChange={(event) =>
                                    form.setData(
                                        'selection',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Todas</option>
                                {Object.entries(titles).map(
                                    ([value, label]) => (
                                        <option value={value} key={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                        </label>
                    </div>
                    {Object.values(form.errors).map((error, index) => (
                        <p
                            key={index}
                            role="alert"
                            className="text-xs text-red-800 sm:col-span-2 lg:col-span-1"
                        >
                            {error}
                        </p>
                    ))}
                    <div className="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-1">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="shop-btn"
                        >
                            <Search className="size-4" aria-hidden />
                            {form.processing ? 'Buscando…' : 'Buscar piezas'}
                        </button>
                        {hasFilters && (
                            <Link
                                href={catalog()}
                                className="shop-link shop-muted text-sm"
                            >
                                Limpiar filtros
                            </Link>
                        )}
                    </div>
                </form>
                <section
                    aria-label="Piezas del catálogo"
                    className="min-w-0 space-y-6"
                >
                    {products.data.length ? (
                        <StoreProducts products={products.data} />
                    ) : (
                        <div className="shop-surface p-7 sm:p-10">
                            <h2 className="shop-serif text-3xl">
                                Sin piezas en esta selección
                            </h2>
                            <p className="shop-muted mt-2 text-sm">
                                Prueba otra búsqueda o vuelve al catálogo
                                completo.
                            </p>
                            <Link
                                href={catalog()}
                                className="shop-btn shop-btn-secondary mt-5"
                            >
                                Ver todo
                            </Link>
                        </div>
                    )}
                    <ShopPagination page={products} />
                </section>
            </div>
        </div>
    );
}
