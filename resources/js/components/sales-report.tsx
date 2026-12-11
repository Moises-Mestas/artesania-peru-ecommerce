import { useForm } from '@inertiajs/react';
import {
    CircleDollarSign,
    ClipboardList,
    ReceiptText,
    RotateCcw,
} from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { orderLabels, soles } from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { PurchaseStatus } from '@/types/purchase';

export type SalesFilters = {
    from: string;
    to: string;
    environment: 'production' | 'sandbox';
    status: PurchaseStatus | null;
    category_id: number | null;
    product_id: number | null;
};

export type SalesSummary = {
    orders: number;
    statuses: Partial<Record<PurchaseStatus, number>>;
    sales: number;
    gross: number;
    refunded: number;
    net: number;
    series: { date: string; sales: number; net: number }[];
    top: { sku: string; name: string; units: number }[];
};

export function SalesFilterForm({
    action,
    filters,
    options,
}: {
    action: string;
    filters: SalesFilters;
    options?: {
        categories: { id: number; name: string }[];
        products: { id: number; name: string; sku: string }[];
    };
}) {
    const form = useForm({
        ...filters,
        category_id: filters.category_id?.toString() ?? '',
        product_id: filters.product_id?.toString() ?? '',
        status: filters.status ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.get(action, { preserveScroll: true, preserveState: true });
    }

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-xl border bg-card p-4"
        >
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                {(['from', 'to'] as const).map((field) => (
                    <label key={field} className="grid min-w-0 gap-1 text-sm">
                        {field === 'from' ? 'Desde' : 'Hasta'}
                        <Input
                            type="date"
                            required
                            value={form.data[field]}
                            onChange={(event) =>
                                form.setData(field, event.target.value)
                            }
                        />
                        <InputError message={form.errors[field]} />
                    </label>
                ))}
                <label className="grid min-w-0 gap-1 text-sm">
                    Pagos
                    <select
                        className="h-9 rounded-md border bg-background px-2"
                        value={form.data.environment}
                        onChange={(event) =>
                            form.setData(
                                'environment',
                                event.target
                                    .value as SalesFilters['environment'],
                            )
                        }
                    >
                        <option value="production">Reales</option>
                        <option value="sandbox">Sandbox</option>
                    </select>
                </label>
                {options && (
                    <>
                        <label className="grid min-w-0 gap-1 text-sm">
                            Estado del pedido
                            <select
                                className="h-9 rounded-md border bg-background px-2"
                                value={form.data.status}
                                onChange={(event) =>
                                    form.setData(
                                        'status',
                                        event.target.value as PurchaseStatus,
                                    )
                                }
                            >
                                <option value="">Todos</option>
                                {Object.entries(orderLabels).map(
                                    ([status, label]) => (
                                        <option key={status} value={status}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                        </label>
                        <label className="grid min-w-0 gap-1 text-sm">
                            Categoría
                            <select
                                className="h-9 rounded-md border bg-background px-2"
                                value={form.data.category_id}
                                onChange={(event) =>
                                    form.setData(
                                        'category_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Todas</option>
                                {options.categories.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid min-w-0 gap-1 text-sm">
                            Producto
                            <select
                                className="h-9 rounded-md border bg-background px-2"
                                value={form.data.product_id}
                                onChange={(event) =>
                                    form.setData(
                                        'product_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Todos</option>
                                {options.products.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name} ({item.sku})
                                    </option>
                                ))}
                            </select>
                        </label>
                    </>
                )}
            </div>
            <Button disabled={form.processing}>
                {form.processing ? 'Consultando…' : 'Aplicar filtros'}
            </Button>
        </form>
    );
}

export function SalesMetrics({ sales }: { sales: SalesSummary }) {
    return (
        <dl className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            {[
                {
                    label: 'Ventas acreditadas',
                    value: sales.sales,
                    icon: ReceiptText,
                },
                {
                    label: 'Ingresos netos',
                    value: soles(sales.net),
                    icon: CircleDollarSign,
                },
                {
                    label: 'Reembolsos',
                    value: soles(sales.refunded),
                    icon: RotateCcw,
                },
                {
                    label: 'Pedidos registrados',
                    value: sales.orders,
                    icon: ClipboardList,
                },
            ].map(({ label, value, icon: Icon }) => (
                <div
                    key={label}
                    className="min-w-0 space-y-2 rounded-xl border bg-card p-3 sm:p-5"
                >
                    <dt className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        <Icon className="size-4 text-primary" aria-hidden />{' '}
                        {label}
                    </dt>
                    <dd className="text-xl font-semibold break-words tabular-nums sm:text-3xl">
                        {value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

const dateLabel = new Intl.DateTimeFormat('es-PE', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});
const monthLabel = new Intl.DateTimeFormat('es-PE', {
    month: 'short',
    year: '2-digit',
    timeZone: 'UTC',
});

export function SalesCharts({ sales }: { sales: SalesSummary }) {
    const monthly = sales.series.length > 45;
    const periods = new Map<string, { sales: number; net: number }>();
    for (const row of sales.series) {
        const key = monthly ? row.date.slice(0, 7) + '-01' : row.date;
        const period = periods.get(key) ?? { sales: 0, net: 0 };
        period.sales += row.sales;
        period.net += row.net;
        periods.set(key, period);
    }
    const max = Math.max(
        1,
        ...Array.from(periods.values(), (period) => period.net),
    );
    const min = Math.min(
        0,
        ...Array.from(periods.values(), (period) => period.net),
    );
    const domain = max - min;
    const baseline = -min / domain;
    const maxUnits = Math.max(1, ...sales.top.map((row) => row.units));
    const points = Array.from(periods, ([date, period]) => ({
        ...period,
        date,
        label: (monthly ? monthLabel : dateLabel).format(
            new Date(date + 'T00:00:00Z'),
        ),
    }));
    const lastIndex = points.length - 1;
    const ticks = Array.from(
        new Set(
            [0, 1, 2, 3, 4].map((step) => Math.round((lastIndex * step) / 4)),
        ),
    );

    return (
        <div className="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <section className="min-w-0 space-y-3 rounded-xl border bg-card p-4 sm:p-5">
                <h2 className="font-semibold">
                    {monthly ? 'Ventas por mes' : 'Ventas por día'}
                </h2>
                <p className="text-xs text-muted-foreground">
                    Ingresos netos · {soles(sales.gross)} acreditados
                </p>
                {sales.sales ? (
                    <div className="space-y-1">
                        <ol
                            aria-hidden
                            className="chart-grid relative flex h-36 items-end gap-0.5 border-b sm:gap-1"
                        >
                            <li
                                className="pointer-events-none absolute inset-x-0 z-10 border-t border-input"
                                style={{ bottom: baseline * 100 + '%' }}
                            />
                            {points.map((period) => {
                                const description =
                                    period.label +
                                    ' · ' +
                                    period.sales +
                                    ' ventas · ' +
                                    soles(period.net);
                                return (
                                    <li
                                        key={period.date}
                                        className="relative h-full min-w-0 flex-1"
                                        title={description}
                                    >
                                        <div
                                            className={
                                                'absolute inset-x-0 mx-auto w-full max-w-10 rounded-sm ' +
                                                (period.net < 0
                                                    ? 'bg-chart-4'
                                                    : 'bg-chart-1')
                                            }
                                            style={{
                                                bottom:
                                                    ((Math.min(0, period.net) -
                                                        min) /
                                                        domain) *
                                                        100 +
                                                    '%',
                                                height:
                                                    (Math.abs(period.net) /
                                                        domain) *
                                                        100 +
                                                    '%',
                                            }}
                                        />
                                    </li>
                                );
                            })}
                        </ol>
                        <div
                            className="flex justify-between gap-1 text-[0.65rem] text-muted-foreground"
                            aria-hidden
                        >
                            {ticks.map((index) => (
                                <span key={index}>{points[index]?.label}</span>
                            ))}
                        </div>
                        <details className="pt-2 text-sm">
                            <summary className="cursor-pointer font-medium">
                                Ver ingresos y ventas por periodo
                            </summary>
                            <div
                                className="panel-table mt-2 max-h-64 overflow-auto"
                                tabIndex={0}
                                role="region"
                                aria-label="Detalle del gráfico de ventas"
                            >
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr>
                                            <th scope="col" className="p-2">
                                                Periodo
                                            </th>
                                            <th
                                                scope="col"
                                                className="p-2 text-right"
                                            >
                                                Ventas
                                            </th>
                                            <th
                                                scope="col"
                                                className="p-2 text-right"
                                            >
                                                Ingreso neto
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {points.map((point) => (
                                            <tr
                                                className="border-b"
                                                key={point.date}
                                            >
                                                <th
                                                    scope="row"
                                                    className="px-2 py-1.5 font-normal"
                                                >
                                                    {point.label}
                                                </th>
                                                <td className="p-2 text-right tabular-nums">
                                                    {point.sales}
                                                </td>
                                                <td className="p-2 text-right tabular-nums">
                                                    {soles(point.net)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </div>
                ) : (
                    <p className="py-8 text-sm text-muted-foreground">
                        No hay pagos acreditados en el periodo.
                    </p>
                )}
            </section>
            <section className="min-w-0 space-y-3 rounded-xl border bg-card p-4 sm:p-5">
                <h2 className="font-semibold">Productos más vendidos</h2>
                {sales.top.length ? (
                    <ol className="space-y-3">
                        {sales.top.map((row) => (
                            <li key={row.sku}>
                                <div className="flex justify-between gap-3 text-sm">
                                    <span className="min-w-0 break-words">
                                        {row.name}
                                    </span>
                                    <span className="shrink-0 tabular-nums">
                                        {row.units} u.
                                    </span>
                                </div>
                                <div
                                    className="mt-1 h-1.5 rounded-full bg-muted"
                                    aria-hidden
                                >
                                    <div
                                        className="h-full rounded-full bg-primary/75"
                                        style={{
                                            width:
                                                (row.units / maxUnits) * 100 +
                                                '%',
                                        }}
                                    />
                                </div>
                            </li>
                        ))}
                    </ol>
                ) : (
                    <p className="py-8 text-sm text-muted-foreground">
                        No hay unidades vendidas en el periodo.
                    </p>
                )}
            </section>
        </div>
    );
}
