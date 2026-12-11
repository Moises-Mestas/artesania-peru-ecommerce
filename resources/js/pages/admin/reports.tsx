import { Head, Link } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { InventoryPagination } from '@/components/inventory/inventory-ui';
import {
    orderLabels,
    purchaseDate,
    soles,
} from '@/components/purchase/purchase-ui';
import {
    SalesCharts,
    SalesFilterForm,
    SalesMetrics,
} from '@/components/sales-report';
import type { SalesFilters, SalesSummary } from '@/components/sales-report';
import { Button } from '@/components/ui/button';
import { show as orderDetail } from '@/routes/admin/orders';
import { download, index } from '@/routes/admin/reports';
import type { InventoryPage } from '@/types/inventory';
import type { PurchaseStatus } from '@/types/purchase';

type Row = {
    id: number;
    code: string;
    status: PurchaseStatus;
    created_at: string;
    total: number;
    paid_at: string | null;
    gross: number;
    refunded: number;
};

export default function Reports({
    filters,
    sales,
    rows,
    categories,
    products,
}: {
    filters: SalesFilters;
    sales: SalesSummary;
    rows: InventoryPage<Row>;
    categories: { id: number; name: string }[];
    products: { id: number; name: string; sku: string }[];
}) {
    const exportQuery = {
        ...filters,
        status: filters.status ?? undefined,
        category_id: filters.category_id ?? undefined,
        product_id: filters.product_id ?? undefined,
    };

    return (
        <section className="mx-auto w-full max-w-7xl min-w-0 space-y-5 p-4 sm:p-7">
            <Head title="Reportes de ventas" />
            <CatalogHeading
                title="Reportes de ventas"
                description={
                    filters.environment === 'sandbox'
                        ? 'Estás consultando pagos de prueba.'
                        : 'Pagos reales. Los pedidos se cuentan por su fecha de registro.'
                }
            >
                <Button variant="outline" asChild>
                    <a href={download({ query: exportQuery }).url}>
                        <Download /> Exportar CSV
                    </a>
                </Button>
            </CatalogHeading>
            <SalesFilterForm
                filters={filters}
                options={{ categories, products }}
                action={index().url}
            />
            <SalesMetrics sales={sales} />
            <SalesCharts sales={sales} />
            <div className="rounded-xl border bg-card">
                <div
                    className="panel-table overflow-x-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                    tabIndex={0}
                    role="region"
                    aria-label="Pedidos del reporte. Tabla con desplazamiento horizontal en pantallas estrechas."
                >
                    <table className="w-full min-w-[42rem] text-sm">
                        <caption className="sr-only">
                            Pedidos e importes del periodo seleccionado
                        </caption>
                        <thead className="border-b text-left text-muted-foreground">
                            <tr>
                                {[
                                    'Pedido',
                                    'Registrado en Lima',
                                    'Estado',
                                    'Total',
                                    'Fecha de pago',
                                    'Pago neto',
                                ].map((label) => (
                                    <th
                                        key={label}
                                        scope="col"
                                        className="p-3 font-medium"
                                    >
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {rows.data.map((row) => (
                                <tr key={row.id}>
                                    <th
                                        scope="row"
                                        className="p-3 text-left font-medium"
                                    >
                                        <Link
                                            className="underline-offset-4 hover:underline"
                                            href={orderDetail(row.code)}
                                        >
                                            {row.code}
                                        </Link>
                                    </th>
                                    <td className="p-3">
                                        {purchaseDate(row.created_at)}
                                    </td>
                                    <td className="p-3">
                                        {orderLabels[row.status]}
                                    </td>
                                    <td className="p-3 whitespace-nowrap">
                                        {soles(row.total)}
                                    </td>
                                    <td className="p-3">
                                        {row.paid_at
                                            ? purchaseDate(row.paid_at)
                                            : '—'}
                                    </td>
                                    <td className="p-3 whitespace-nowrap">
                                        {row.paid_at
                                            ? soles(row.gross - row.refunded)
                                            : '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {!rows.data.length && (
                    <p className="p-5 text-sm text-muted-foreground">
                        No hay pedidos para estos filtros.
                    </p>
                )}
                <InventoryPagination page={rows} label="Pedidos" />
            </div>
        </section>
    );
}
