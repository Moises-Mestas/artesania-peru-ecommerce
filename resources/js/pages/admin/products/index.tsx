import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Package,
    Plus,
    Search,
    Star,
} from 'lucide-react';
import type { FormEvent } from 'react';
import {
    amountInSoles,
    CatalogField,
    CatalogHeading,
    CatalogSelect,
    StatusBadge,
    statuses,
} from '@/components/catalog/catalog-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes/admin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { create, deactivate, edit, index } from '@/routes/admin/products';
import type {
    CategoryOption,
    ProductRow,
    ProductStatus,
} from '@/types/catalog';

type Filters = {
    q?: string | null;
    category_id?: string | number | null;
    status?: ProductStatus | null;
    featured?: string | null;
};

type ProductsPage = {
    data: ProductRow[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function ProductsIndex({
    products,
    categories,
    filters,
}: {
    products: ProductsPage;
    categories: CategoryOption[];
    filters: Filters;
}) {
    const form = useForm({
        q: filters.q ?? '',
        category_id: String(filters.category_id ?? ''),
        status: filters.status ?? '',
        featured: filters.featured ?? '',
    });

    function search(event: FormEvent) {
        event.preventDefault();
        form.get(index().url, { preserveScroll: true });
    }

    function markInactive(product: ProductRow) {
        if (window.confirm('¿Desactivar «' + product.name + '»?')) {
            router.patch(
                deactivate(product.id).url,
                {},
                { preserveScroll: true },
            );
        }
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title="Productos" />
            <CatalogHeading
                title="Productos"
                description="Administra precios, fotografías, variantes y publicación."
            >
                <Button asChild>
                    <Link href={create()}>
                        <Plus />
                        Nuevo producto
                    </Link>
                </Button>
            </CatalogHeading>
            <form
                onSubmit={search}
                className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto] xl:items-start"
            >
                <CatalogField
                    id="catalog-search"
                    label="Buscar"
                    error={form.errors.q}
                >
                    <Input
                        id="catalog-search"
                        placeholder="Nombre o SKU"
                        maxLength={120}
                        value={form.data.q}
                        onChange={(event) =>
                            form.setData('q', event.target.value)
                        }
                    />
                </CatalogField>
                <CatalogField
                    id="filter-category"
                    label="Categoría"
                    error={form.errors.category_id}
                >
                    <CatalogSelect
                        id="filter-category"
                        value={form.data.category_id}
                        onChange={(event) =>
                            form.setData('category_id', event.target.value)
                        }
                    >
                        <option value="">Todas</option>
                        {categories.map((category) => (
                            <option value={category.id} key={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </CatalogSelect>
                </CatalogField>
                <CatalogField
                    id="filter-status"
                    label="Estado"
                    error={form.errors.status}
                >
                    <CatalogSelect
                        id="filter-status"
                        value={form.data.status}
                        onChange={(event) =>
                            form.setData(
                                'status',
                                event.target.value as ProductStatus | '',
                            )
                        }
                    >
                        <option value="">Todos</option>
                        {Object.entries(statuses).map(([value, label]) => (
                            <option value={value} key={value}>
                                {label}
                            </option>
                        ))}
                    </CatalogSelect>
                </CatalogField>
                <CatalogField
                    id="filter-featured"
                    label="Destacado"
                    error={form.errors.featured}
                >
                    <CatalogSelect
                        id="filter-featured"
                        value={form.data.featured}
                        onChange={(event) =>
                            form.setData('featured', event.target.value)
                        }
                    >
                        <option value="">Todos</option>
                        <option value="1">Destacados</option>
                        <option value="0">Sin destacar</option>
                    </CatalogSelect>
                </CatalogField>
                <div className="flex gap-2 xl:mt-5">
                    <Button type="submit" disabled={form.processing}>
                        <Search />
                        Filtrar
                    </Button>
                    <Button variant="ghost" asChild>
                        <Link href={index()}>Limpiar</Link>
                    </Button>
                </div>
            </form>
            <div className="overflow-hidden rounded-xl border bg-card">
                <div className="flex items-center justify-between gap-3 border-b px-4 py-4">
                    <h2 className="font-semibold">Catálogo</h2>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        {products.total}{' '}
                        {products.total === 1 ? 'resultado' : 'resultados'}
                    </span>
                </div>
                {products.data.length ? (
                    <>
                        <div className="hidden grid-cols-[minmax(0,2fr)_minmax(0,1fr)_7rem_6rem_10rem] gap-4 bg-muted/45 px-4 py-2.5 text-xs font-medium text-muted-foreground lg:grid">
                            <span>Producto</span>
                            <span>Categoría</span>
                            <span>Precio</span>
                            <span>Estado</span>
                            <span className="text-right">Acciones</span>
                        </div>
                        <ul className="divide-y">
                            {products.data.map((product) => (
                                <li
                                    key={product.id}
                                    className="grid grid-cols-2 items-center gap-3 p-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_7rem_6rem_10rem] lg:gap-4"
                                >
                                    <Link
                                        href={edit(product.id)}
                                        className="col-span-2 flex min-w-0 items-center gap-3 hover:underline lg:col-span-1"
                                    >
                                        {product.photo_url ? (
                                            <img
                                                src={product.photo_url}
                                                alt=""
                                                className="size-12 shrink-0 rounded-lg border object-cover"
                                                loading="lazy"
                                            />
                                        ) : (
                                            <span className="grid size-12 shrink-0 place-items-center rounded-lg border bg-muted">
                                                <Package
                                                    className="size-5 text-muted-foreground"
                                                    aria-hidden
                                                />
                                            </span>
                                        )}
                                        <span className="min-w-0">
                                            <span className="block font-medium wrap-anywhere">
                                                {product.featured && (
                                                    <Star
                                                        aria-label="Destacado"
                                                        className="mr-1 inline size-3.5 fill-amber-400 text-amber-600"
                                                    />
                                                )}
                                                {product.name}
                                            </span>
                                            <span className="block text-xs wrap-anywhere text-muted-foreground">
                                                {product.sku} ·{' '}
                                                {product.variants_count}{' '}
                                                variantes
                                            </span>
                                        </span>
                                    </Link>
                                    <span className="min-w-0 text-sm wrap-anywhere text-muted-foreground">
                                        {product.category}
                                    </span>
                                    <div className="text-sm tabular-nums">
                                        {product.promotional_price !== null && (
                                            <span className="block font-semibold">
                                                {amountInSoles.format(
                                                    Number(
                                                        product.promotional_price,
                                                    ),
                                                )}
                                            </span>
                                        )}
                                        <span
                                            className={
                                                product.promotional_price !==
                                                null
                                                    ? 'text-xs text-muted-foreground line-through'
                                                    : 'font-medium'
                                            }
                                        >
                                            {amountInSoles.format(
                                                Number(product.price),
                                            )}
                                        </span>
                                    </div>
                                    <StatusBadge status={product.status} />
                                    <div className="flex flex-wrap items-center justify-end gap-1">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link href={edit(product.id)}>
                                                Editar
                                            </Link>
                                        </Button>
                                        {product.status !== 'inactive' && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    markInactive(product)
                                                }
                                            >
                                                Desactivar
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </>
                ) : (
                    <div className="grid justify-items-center gap-3 p-10 text-center">
                        <Package
                            className="size-6 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="text-sm text-muted-foreground">
                            No hay productos que coincidan con la búsqueda.
                        </p>
                        {categories.length === 0 && (
                            <Button variant="outline" asChild>
                                <Link href={categoriesIndex()}>
                                    Crear una categoría
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
                {products.last_page > 1 && (
                    <nav
                        aria-label="Páginas de productos"
                        className="flex flex-wrap items-center justify-between gap-3 border-t p-4"
                    >
                        <span className="text-sm text-muted-foreground">
                            Página {products.current_page} de{' '}
                            {products.last_page}
                        </span>
                        <div className="flex gap-2">
                            {products.prev_page_url ? (
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={products.prev_page_url}>
                                        <ChevronLeft />
                                        Anterior
                                    </Link>
                                </Button>
                            ) : (
                                <Button size="sm" variant="outline" disabled>
                                    <ChevronLeft />
                                    Anterior
                                </Button>
                            )}
                            {products.next_page_url ? (
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={products.next_page_url}>
                                        Siguiente
                                        <ChevronRight />
                                    </Link>
                                </Button>
                            ) : (
                                <Button size="sm" variant="outline" disabled>
                                    Siguiente
                                    <ChevronRight />
                                </Button>
                            )}
                        </div>
                    </nav>
                )}
            </div>
        </section>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Productos', href: index() },
    ],
};
