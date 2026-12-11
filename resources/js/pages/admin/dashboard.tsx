import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Layers3,
    Package,
    Plus,
    Tag,
    TrendingUp,
} from 'lucide-react';
import { CatalogHeading, StatusBadge } from '@/components/catalog/catalog-ui';
import { stockQuantity } from '@/components/inventory/inventory-ui';
import { orderLabels } from '@/components/purchase/purchase-ui';
import {
    SalesCharts,
    SalesFilterForm,
    SalesMetrics,
} from '@/components/sales-report';
import type { SalesFilters, SalesSummary } from '@/components/sales-report';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes/admin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as inventoryIndex } from '@/routes/admin/inventory';
import { index as predictive } from '@/routes/admin/predictive';
import { create, edit, index as productsIndex } from '@/routes/admin/products';
import { index as reports } from '@/routes/admin/reports';
import type { PurchaseStatus } from '@/types/purchase';
import type { ProductSummary } from '@/types/catalog';

type Props = {
    stats: {
        products: number;
        active: number;
        drafts: number;
        categories: number;
    };
    inventory: { available: number; low: number; exhausted: number };
    sales: SalesSummary;
    filters: SalesFilters;
    movements: number;
    recentProducts: ProductSummary[];
};

export default function AdministratorDashboard({
    stats,
    inventory,
    sales,
    filters,
    movements,
    recentProducts,
}: Props) {
    const metrics = [
        { label: 'Productos', value: stats.products, icon: Package },
        { label: 'Activos', value: stats.active, icon: Tag },
        { label: 'Borradores', value: stats.drafts, icon: Package },
        { label: 'Categorías', value: stats.categories, icon: Layers3 },
    ];

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title="Panel de administración" />
            <CatalogHeading
                title="Panel de administración"
                description="Ventas, pedidos e inventario de la tienda."
            >
                <Button asChild>
                    <Link
                        href={stats.categories ? create() : categoriesIndex()}
                    >
                        <Plus />
                        {stats.categories
                            ? 'Nuevo producto'
                            : 'Crear categoría'}
                    </Link>
                </Button>
            </CatalogHeading>

            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-semibold">
                    {filters.environment === 'sandbox'
                        ? 'Pagos de prueba'
                        : 'Pagos reales'}
                </h2>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={reports({
                                query: {
                                    from: filters.from,
                                    to: filters.to,
                                    environment: filters.environment,
                                },
                            })}
                        >
                            Reportes <ArrowRight />
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={predictive()}>
                            <TrendingUp /> Análisis predictivo
                        </Link>
                    </Button>
                </div>
            </div>
            <SalesFilterForm filters={filters} action={dashboard().url} />
            <SalesMetrics sales={sales} />
            <div
                className="flex flex-wrap gap-2"
                aria-label="Pedidos por estado"
            >
                {(
                    [
                        'pending_payment',
                        'confirmed',
                        'preparing',
                        'shipped',
                        'ready_for_pickup',
                        'delivered',
                    ] as PurchaseStatus[]
                ).map((status) => (
                    <p
                        className="rounded-md border bg-card px-3 py-1 text-sm"
                        key={status}
                    >
                        {orderLabels[status]}{' '}
                        <strong className="tabular-nums">
                            {sales.statuses[status] ?? 0}
                        </strong>
                    </p>
                ))}
            </div>
            <SalesCharts sales={sales} />

            <dl className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {metrics.map(({ label, value, icon: Icon }) => (
                    <div
                        key={label}
                        className="space-y-3 rounded-xl border bg-card p-4 sm:p-5"
                    >
                        <div className="flex items-center justify-between gap-1">
                            <dt className="text-sm font-medium text-muted-foreground">
                                {label}
                            </dt>
                            <Icon
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                        </div>
                        <dd className="text-3xl font-semibold tracking-tight tabular-nums">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>

            <section
                className="overflow-hidden rounded-xl border bg-card"
                aria-labelledby="inventory-dashboard-title"
            >
                <div className="flex flex-wrap items-center justify-between gap-2 border-b p-4 sm:px-5">
                    <h2
                        id="inventory-dashboard-title"
                        className="font-semibold"
                    >
                        Inventario
                    </h2>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href={inventoryIndex()}>
                            Ver existencias <ArrowRight />
                        </Link>
                    </Button>
                </div>
                <div className="grid divide-y sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-y-0">
                    <div className="p-4">
                        <p className="text-sm text-muted-foreground">
                            Unidades disponibles
                        </p>
                        <p className="text-2xl font-semibold tabular-nums">
                            {stockQuantity.format(inventory.available)}
                        </p>
                    </div>
                    <Link
                        href={inventoryIndex({ query: { level: 'low' } })}
                        className="block p-4 hover:bg-muted/50"
                    >
                        <p className="text-sm text-muted-foreground">
                            Productos con stock bajo
                        </p>
                        <p className="text-2xl font-semibold tabular-nums">
                            {stockQuantity.format(inventory.low)}
                        </p>
                    </Link>
                    <div className="p-4">
                        <p className="text-sm text-muted-foreground">
                            Movimientos del periodo
                        </p>
                        <p className="text-2xl font-semibold tabular-nums">
                            {stockQuantity.format(movements)}
                        </p>
                    </div>
                    <Link
                        href={inventoryIndex({ query: { level: 'exhausted' } })}
                        className="block p-4 hover:bg-muted/50"
                    >
                        <p className="text-sm text-muted-foreground">
                            Productos agotados
                        </p>
                        <p className="text-2xl font-semibold tabular-nums">
                            {stockQuantity.format(inventory.exhausted)}
                        </p>
                    </Link>
                </div>
            </section>

            <div className="overflow-hidden rounded-xl border bg-card">
                <div className="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-4 sm:px-5">
                    <h2 className="font-semibold">Productos recientes</h2>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href={productsIndex()}>
                            Ver catálogo <ArrowRight />
                        </Link>
                    </Button>
                </div>
                {recentProducts.length ? (
                    <ul className="divide-y">
                        {recentProducts.map((product) => (
                            <li key={product.id}>
                                <Link
                                    href={edit(product.id)}
                                    className="flex items-center justify-between gap-3 px-4 py-3.5 hover:bg-muted/50 sm:px-5"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium wrap-anywhere">
                                            {product.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {product.sku}
                                        </p>
                                    </div>
                                    <StatusBadge status={product.status} />
                                </Link>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="px-5 py-10 text-center text-sm text-muted-foreground">
                        Aún no hay productos registrados.
                    </p>
                )}
            </div>
        </section>
    );
}

AdministratorDashboard.layout = {
    breadcrumbs: [{ title: 'Administración', href: dashboard() }],
};
