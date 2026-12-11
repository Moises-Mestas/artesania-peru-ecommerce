import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight, Boxes, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    CatalogField,
    CatalogHeading,
    CatalogSelect,
} from '@/components/catalog/catalog-ui';
import {
    InventoryPagination,
    StockBadge,
    stockQuantity,
} from '@/components/inventory/inventory-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes/admin';
import { index, show } from '@/routes/admin/inventory';
import type { CategoryOption } from '@/types/catalog';
import type {
    InventoryLevel,
    InventoryPage,
    InventoryRow,
} from '@/types/inventory';

type Filters = {
    q?: string | null;
    category_id?: string | number | null;
    level?: InventoryLevel | null;
};

export default function InventoryIndex({
    products,
    categories,
    filters,
}: {
    products: InventoryPage<InventoryRow>;
    categories: CategoryOption[];
    filters: Filters;
}) {
    return (
        <InventoryList
            key={JSON.stringify([
                filters.q ?? '',
                filters.category_id ?? '',
                filters.level ?? '',
            ])}
            products={products}
            categories={categories}
            filters={filters}
        />
    );
}

function InventoryList({
    products,
    categories,
    filters,
}: {
    products: InventoryPage<InventoryRow>;
    categories: CategoryOption[];
    filters: Filters;
}) {
    const form = useForm({
        q: filters.q ?? '',
        category_id: String(filters.category_id ?? ''),
        level: filters.level ?? '',
    });

    function search(event: FormEvent) {
        event.preventDefault();
        form.get(index().url, { preserveScroll: true });
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title="Inventario" />
            <CatalogHeading
                title="Inventario"
                description="Consulta el saldo disponible y las alertas de reposición de cada producto."
            />

            <form
                onSubmit={search}
                className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(2,minmax(0,1fr))_auto]"
            >
                <CatalogField
                    id="inventory-search"
                    label="Buscar"
                    error={form.errors.q}
                >
                    <Input
                        id="inventory-search"
                        placeholder="Nombre o SKU"
                        maxLength={120}
                        value={form.data.q}
                        onChange={(event) =>
                            form.setData('q', event.target.value)
                        }
                    />
                </CatalogField>
                <CatalogField
                    id="inventory-category"
                    label="Categoría"
                    error={form.errors.category_id}
                >
                    <CatalogSelect
                        id="inventory-category"
                        value={form.data.category_id}
                        onChange={(event) =>
                            form.setData('category_id', event.target.value)
                        }
                    >
                        <option value="">Todas</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </CatalogSelect>
                </CatalogField>
                <CatalogField
                    id="inventory-level"
                    label="Disponibilidad"
                    error={form.errors.level}
                >
                    <CatalogSelect
                        id="inventory-level"
                        value={form.data.level}
                        onChange={(event) =>
                            form.setData(
                                'level',
                                event.target.value as InventoryLevel | '',
                            )
                        }
                    >
                        <option value="">Todas</option>
                        <option value="low">Stock bajo</option>
                        <option value="exhausted">Agotados</option>
                        <option value="normal">Por encima del mínimo</option>
                    </CatalogSelect>
                </CatalogField>
                <div className="flex gap-2 xl:mt-5">
                    <Button type="submit" disabled={form.processing}>
                        <Search />
                        Filtrar
                    </Button>
                    <Button asChild variant="ghost">
                        <Link href={index()}>Limpiar</Link>
                    </Button>
                </div>
            </form>

            <div className="overflow-hidden rounded-xl border bg-card">
                <div className="flex items-center justify-between gap-3 border-b p-4">
                    <h2 className="font-semibold">Existencias</h2>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        {products.total}{' '}
                        {products.total === 1 ? 'resultado' : 'resultados'}
                    </span>
                </div>
                {products.data.length ? (
                    <ul className="divide-y">
                        {products.data.map((product) => (
                            <li
                                key={product.id}
                                className="grid grid-cols-2 items-center gap-3 p-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_6rem_6rem_7rem_auto]"
                            >
                                <div className="col-span-2 min-w-0 lg:col-span-1">
                                    <Link
                                        href={show(product.id)}
                                        className="block font-semibold wrap-anywhere hover:underline"
                                    >
                                        {product.name}
                                    </Link>
                                    <p className="text-xs text-muted-foreground">
                                        {product.sku} ·{' '}
                                        {product.variants_count
                                            ? product.variants_count +
                                              ' variantes'
                                            : 'Saldo por producto'}
                                    </p>
                                </div>
                                <p className="col-span-2 min-w-0 text-sm wrap-anywhere text-muted-foreground lg:col-span-1">
                                    {product.category}
                                </p>
                                <p className="text-sm tabular-nums">
                                    <span className="block text-xs text-muted-foreground">
                                        Disponible
                                    </span>
                                    <strong>
                                        {stockQuantity.format(
                                            product.available,
                                        )}
                                    </strong>
                                </p>
                                <p className="text-sm tabular-nums">
                                    <span className="block text-xs text-muted-foreground">
                                        Mínimo
                                    </span>
                                    {stockQuantity.format(
                                        product.minimum_stock,
                                    )}
                                </p>
                                <StockBadge
                                    available={product.available}
                                    minimum={product.minimum_stock}
                                />
                                <div className="justify-self-end">
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={show(product.id)}>
                                            Detalle <ArrowRight />
                                        </Link>
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <div className="grid justify-items-center gap-3 p-10 text-center text-sm text-muted-foreground">
                        <Boxes className="size-6" aria-hidden />
                        No hay productos que coincidan con los filtros.
                    </div>
                )}
                <InventoryPagination
                    page={products}
                    label="Páginas de existencias"
                />
            </div>
        </section>
    );
}

InventoryIndex.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Inventario', href: index() },
    ],
};
