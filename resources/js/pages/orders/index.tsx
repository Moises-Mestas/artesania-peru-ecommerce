import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { InventoryPagination } from '@/components/inventory/inventory-ui';
import {
    orderLabels,
    purchaseDate,
    soles,
} from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as adminIndex, show as adminShow } from '@/routes/admin/orders';
import { show as customerShow } from '@/routes/customer/orders';
import type { InventoryPage } from '@/types/inventory';
import type { Order, PurchaseStatus } from '@/types/purchase';

export default function Orders({
    orders,
    admin,
    filters,
}: {
    orders: InventoryPage<Order>;
    admin: boolean;
    filters: { q?: string; status?: PurchaseStatus };
}) {
    const form = useForm({ q: filters.q ?? '', status: filters.status ?? '' });
    const title = admin ? 'Pedidos' : 'Mis pedidos';

    function search(event: FormEvent) {
        event.preventDefault();
        form.get(adminIndex().url);
    }

    return (
        <section className="mx-auto w-full max-w-6xl space-y-5 p-4 sm:p-7">
            <Head title={title} />
            <CatalogHeading
                title={title}
                description={
                    admin
                        ? 'Consulta y gestiona la preparación y entrega.'
                        : 'Consulta el estado y el detalle de tus compras.'
                }
            />
            {admin && (
                <form
                    onSubmit={search}
                    className="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4"
                >
                    <label className="grid gap-1 text-sm">
                        Código
                        <Input
                            value={form.data.q}
                            maxLength={44}
                            onChange={(event) =>
                                form.setData('q', event.target.value)
                            }
                        />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Estado
                        <select
                            className="h-9 rounded-md border bg-background px-2"
                            value={form.data.status}
                            onChange={(event) =>
                                form.setData(
                                    'status',
                                    event.target.value as PurchaseStatus | '',
                                )
                            }
                        >
                            <option value="">Todos</option>
                            {Object.entries(orderLabels).map(
                                ([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ),
                            )}
                        </select>
                    </label>
                    <Button type="submit">Filtrar</Button>
                    <Button variant="ghost" asChild>
                        <Link href={adminIndex()}>Limpiar</Link>
                    </Button>
                </form>
            )}
            <div className="overflow-hidden rounded-xl border bg-card">
                {orders.data.length ? (
                    <ul className="divide-y">
                        {orders.data.map((order) => (
                            <li key={order.code}>
                                <Link
                                    href={(admin ? adminShow : customerShow)(
                                        order.code,
                                    )}
                                    className="grid gap-2 p-4 hover:bg-muted/40 sm:grid-cols-[minmax(0,1fr)_auto]"
                                >
                                    <div className="min-w-0">
                                        <p className="font-semibold break-words">
                                            {order.code}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {purchaseDate(order.created_at)} ·{' '}
                                            {order.delivery_name}
                                        </p>
                                    </div>
                                    <div className="sm:text-right">
                                        <p className="text-sm font-medium">
                                            {orderLabels[order.status]}
                                        </p>
                                        <p className="text-sm text-muted-foreground tabular-nums">
                                            {soles(order.total)}
                                        </p>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="p-8 text-center text-sm text-muted-foreground">
                        Aún no hay pedidos para mostrar.
                    </p>
                )}
                <InventoryPagination page={orders} label="Páginas de pedidos" />
            </div>
        </section>
    );
}
