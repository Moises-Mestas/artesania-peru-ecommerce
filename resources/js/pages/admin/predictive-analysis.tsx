import { Head, router } from '@inertiajs/react';
import { CalendarDays, PackageCheck, PackageOpen, Truck } from 'lucide-react';
import { useState } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { soles } from '@/components/purchase/purchase-ui';
import { index } from '@/routes/admin/predictive';

type Point = { date: string; value: number };
type Metric = {
    name: 'weekly_naive' | 'ridge' | 'random_forest';
    mae: number;
    rmse: number;
};
type Series = {
    status: 'ready' | 'insufficient';
    history_days: number;
    activity_days: number;
    history: Point[];
    future: Point[];
    horizons: Partial<Record<7 | 15 | 30, number>>;
    model: Metric['name'] | null;
    metrics: Metric[];
    windows: { train_end: string; from: string; to: string }[];
    holdout?: {
        from: string;
        to: string;
        model: Metric;
        baseline: Metric;
    };
    trend: {
        direction: 'rising' | 'falling' | 'stable' | 'emerging';
        change: number | null;
    } | null;
};
type Stock = {
    available: number;
    minimum: number;
    stockout: string | null;
    monitored_until: string | null;
    recommendation: number | null;
};
type Option = { id: number; name: string };
type Props = {
    source: 'real' | 'demo';
    run: {
        as_of: string;
        trained_at: string;
        min_days: number;
        min_activity: number;
        stale: boolean;
    } | null;
    scope: 'product' | 'category';
    entity_id: number | null;
    products: Option[];
    categories: Option[];
    sales: Series | null;
    revenue: Series | null;
    demand: Series | null;
    stock: Stock | null;
};

const periods = [7, 15, 30] as const;
const modelNames: Record<Metric['name'], string> = {
    weekly_naive: 'Repetición semanal',
    ridge: 'Regresión Ridge',
    random_forest: 'Random Forest',
};
const trendNames = {
    rising: 'Al alza',
    falling: 'A la baja',
    stable: 'Estable',
    emerging: 'Actividad reciente',
};
const number = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 2 });
const card = 'min-w-0 rounded-xl border bg-card p-4 sm:p-5';
const muted = 'text-sm text-muted-foreground';

function dateLabel(date: string) {
    return date.split('-').reverse().join('/');
}

function valueLabel(value: number, currency: boolean) {
    return currency ? soles(value) : number.format(value);
}

function HistoryChart({
    series,
    currency,
    unit,
}: {
    series: Series;
    currency: boolean;
    unit: string;
}) {
    const historical = series.history.slice(-30);
    const points = [...historical, ...series.future];
    const maximum = Math.max(1, ...points.map((point) => point.value));

    if (!points.length) {
        return null;
    }

    return (
        <figure className="space-y-3">
            <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs">
                <span className="flex items-center gap-2">
                    <span className="size-2.5 rounded-sm bg-chart-1" />{' '}
                    Histórico
                </span>
                {series.future.length > 0 && (
                    <span className="flex items-center gap-2">
                        <span className="chart-projection size-2.5 rounded-sm" />{' '}
                        Predicción
                    </span>
                )}
                <span className="text-muted-foreground">
                    Máximo de la escala {valueLabel(maximum, currency)} {unit}
                </span>
            </div>
            <div
                className="chart-grid flex h-44 items-end gap-px border-b sm:h-56 sm:gap-0.5"
                aria-hidden="true"
            >
                {points.map((point, i) => (
                    <div
                        key={point.date}
                        className={
                            'flex h-full min-w-0 flex-1 items-end' +
                            (i === historical.length
                                ? ' border-l border-dashed border-input pl-0.5'
                                : '')
                        }
                        title={
                            dateLabel(point.date) +
                            ' · ' +
                            valueLabel(point.value, currency)
                        }
                    >
                        <span
                            className={
                                'w-full rounded-t-sm ' +
                                (i < historical.length
                                    ? 'bg-chart-1'
                                    : 'chart-projection')
                            }
                            style={{
                                height: (point.value / maximum) * 100 + '%',
                            }}
                        />
                    </div>
                ))}
            </div>
            <figcaption className="flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-muted-foreground">
                <span>{dateLabel(points[0].date)}</span>
                {series.future.length > 0 && (
                    <span>
                        Predicción desde {dateLabel(series.future[0].date)}
                    </span>
                )}
                <span>{dateLabel(points[points.length - 1].date)}</span>
            </figcaption>
            <details>
                <summary className="min-h-8 cursor-pointer text-sm font-medium">
                    Consultar valores diarios
                </summary>
                <div
                    className="panel-table mt-2 max-h-56 overflow-auto"
                    role="region"
                    tabIndex={0}
                    aria-label="Valores diarios del pronóstico"
                >
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                <th className="p-2">Fecha</th>
                                <th className="p-2">Serie</th>
                                <th className="p-2 text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            {points.map((point, i) => (
                                <tr key={point.date} className="border-b">
                                    <td className="p-2">
                                        {dateLabel(point.date)}
                                    </td>
                                    <td className="p-2">
                                        {i < historical.length
                                            ? 'Histórico'
                                            : 'Predicción'}
                                    </td>
                                    <td className="p-2 text-right tabular-nums">
                                        {valueLabel(point.value, currency)}{' '}
                                        {unit}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </details>
        </figure>
    );
}

export default function PredictiveAnalysis({
    source,
    run,
    scope,
    entity_id,
    products,
    categories,
    sales,
    revenue,
    demand,
    stock,
}: Props) {
    const [seriesKey, setSeriesKey] = useState<'demand' | 'sales' | 'revenue'>(
        'demand',
    );
    const [updating, setUpdating] = useState(false);
    const series = { demand, sales, revenue }[seriesKey];
    const currency = seriesKey === 'revenue';
    const unit =
        seriesKey === 'demand'
            ? 'unidades'
            : seriesKey === 'sales'
              ? 'pedidos'
              : '';
    const options = scope === 'product' ? products : categories;
    const entity = options.find((item) => item.id === entity_id);
    const titles = {
        demand: 'Demanda',
        sales: 'Ventas',
        revenue: 'Ingresos brutos',
    };
    const select =
        'h-11 min-w-0 w-full rounded-md border border-input bg-background px-3 text-sm';
    const navigate = (nextScope: Props['scope'], nextId?: number) => {
        setSeriesKey('demand');
        router.get(
            index().url,
            { scope: nextScope, entity_id: nextId },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
                onStart: () => setUpdating(true),
                onFinish: () => setUpdating(false),
            },
        );
    };

    return (
        <section className="mx-auto w-full max-w-7xl min-w-0 space-y-5 p-4 sm:p-7">
            <Head title="Análisis predictivo" />
            <CatalogHeading
                title="Análisis predictivo"
                description="Demanda, ventas e inventario a partir del historial diario."
            />
            {source === 'demo' && (
                <p
                    role="status"
                    className="rounded-lg border border-amber-400 bg-amber-50 p-3 text-sm text-amber-950 dark:bg-amber-950 dark:text-amber-100"
                >
                    Demostración · Los pronósticos utilizan historial sintético
                    de esta base.
                </p>
            )}
            <p className={'flex items-start gap-2 ' + muted}>
                <CalendarDays
                    className="mt-0.5 size-4 shrink-0 text-primary"
                    aria-hidden
                />
                <span>
                    {run
                        ? 'Corte del historial ' +
                          dateLabel(run.as_of) +
                          ' · Entrenamiento ' +
                          dateLabel(run.trained_at.slice(0, 10)) +
                          ' ' +
                          run.trained_at.slice(11) +
                          ' (Lima)'
                        : 'A la espera del primer entrenamiento.'}
                    {run?.stale &&
                        ' · Hay días nuevos pendientes de incorporar.'}
                </span>
            </p>

            <section className={card} aria-labelledby="projections-title">
                <h2 className="font-semibold" id="projections-title">
                    Proyecciones desde el cierre del historial
                </h2>
                {entity && (
                    <div className="mt-1 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 text-sm">
                        <p className="min-w-0 wrap-anywhere text-muted-foreground">
                            Demanda de {entity.name}
                        </p>
                        <a
                            className="font-medium text-primary underline underline-offset-4"
                            href="#filtros-pronostico"
                        >
                            Cambiar selección
                        </a>
                    </div>
                )}
                <div className="mt-3 grid grid-cols-[repeat(auto-fit,minmax(min(100%,10rem),1fr))] gap-2 sm:gap-3">
                    {periods.map((period) => (
                        <div
                            key={period}
                            className="min-w-0 rounded-lg border-t-2 border-t-primary bg-muted/60 p-3 sm:p-4"
                        >
                            <h3 className="font-medium">
                                Próximos {period} días
                            </h3>
                            <dl className="mt-2 space-y-1 text-sm">
                                {(['sales', 'revenue', 'demand'] as const).map(
                                    (key) => {
                                        const amount = {
                                            sales,
                                            revenue,
                                            demand,
                                        }[key]?.horizons[period];
                                        return (
                                            <div
                                                className="flex flex-wrap justify-between gap-x-2"
                                                key={key}
                                            >
                                                <dt className="text-muted-foreground">
                                                    {titles[key]}
                                                </dt>
                                                <dd className="font-semibold tabular-nums">
                                                    {amount === undefined
                                                        ? 'Sin proyección'
                                                        : valueLabel(
                                                              amount,
                                                              key === 'revenue',
                                                          )}
                                                </dd>
                                            </div>
                                        );
                                    },
                                )}
                            </dl>
                        </div>
                    ))}
                </div>
                <p className={'mt-3 ' + muted}>
                    Las ventas se expresan en pedidos acreditados y la demanda
                    en unidades.
                </p>
            </section>

            <section
                className={card}
                aria-labelledby="history-title"
                aria-busy={updating}
            >
                <h2 className="font-semibold" id="history-title">
                    Historial y pronóstico
                </h2>
                <div
                    id="filtros-pronostico"
                    tabIndex={-1}
                    className="my-4 grid gap-3 sm:grid-cols-[1fr_2fr]"
                >
                    <label className="space-y-1 text-sm font-medium">
                        <span>Agrupar demanda por</span>
                        <select
                            className={select}
                            value={scope}
                            disabled={updating}
                            onChange={(e) =>
                                navigate(e.target.value as Props['scope'])
                            }
                        >
                            <option value="product">Producto</option>
                            <option value="category">Categoría</option>
                        </select>
                    </label>
                    <label className="space-y-1 text-sm font-medium">
                        <span>
                            {scope === 'product' ? 'Producto' : 'Categoría'}
                        </span>
                        <select
                            className={select}
                            value={entity_id ?? ''}
                            disabled={updating || options.length === 0}
                            onChange={(e) =>
                                navigate(scope, Number(e.target.value))
                            }
                        >
                            {options.length === 0 && (
                                <option value="">
                                    Sin opciones disponibles
                                </option>
                            )}
                            {options.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
                {updating && (
                    <p className={'mb-3 ' + muted} role="status">
                        Consultando el pronóstico…
                    </p>
                )}
                <div
                    className="mb-4 flex flex-wrap gap-1.5"
                    role="group"
                    aria-label="Serie del gráfico"
                >
                    {(['demand', 'sales', 'revenue'] as const).map((key) => (
                        <button
                            key={key}
                            type="button"
                            aria-pressed={seriesKey === key}
                            onClick={() => setSeriesKey(key)}
                            className="min-h-10 rounded-md border px-3 py-1.5 text-sm font-medium hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                        >
                            {titles[key]}
                        </button>
                    ))}
                </div>
                {series === null && (
                    <p className={muted}>
                        Todavía no hay una serie entrenada para esta selección.
                    </p>
                )}
                {series?.status === 'insufficient' && (
                    <p className="mb-4 rounded-md bg-muted p-3 text-sm">
                        Historial insuficiente. Hay {series.history_days} días
                        de historial y {series.activity_days} días con
                        actividad. Se requieren {run?.min_days} y{' '}
                        {run?.min_activity}, respectivamente.
                    </p>
                )}
                {series && (
                    <HistoryChart
                        series={series}
                        currency={currency}
                        unit={unit}
                    />
                )}
                {series?.trend && (
                    <p className="mt-4 text-sm">
                        <span className="font-medium">
                            Tendencia{' '}
                            {trendNames[series.trend.direction].toLowerCase()}
                        </span>
                        {series.trend.change !== null &&
                            ' (' + number.format(series.trend.change) + ' %)'}
                        {' · Últimos 28 días frente a los 28 anteriores.'}
                    </p>
                )}
            </section>

            {stock && (
                <section className={card} aria-labelledby="stock-title">
                    <h2 className="font-semibold" id="stock-title">
                        Reposición del producto
                    </h2>
                    <dl className="mt-3 grid gap-3 sm:grid-cols-3">
                        <div className="rounded-lg bg-muted/65 p-3">
                            <PackageCheck
                                className="mb-2 size-5 text-primary"
                                aria-hidden
                            />
                            <dt className={muted}>Stock disponible</dt>
                            <dd className="font-medium">
                                {stock.available} unidades
                            </dd>
                            <dd className={muted}>
                                Mínimo {stock.minimum} unidades
                            </dd>
                        </div>
                        <div className="rounded-lg bg-muted/65 p-3">
                            <PackageOpen
                                className="mb-2 size-5 text-primary"
                                aria-hidden
                            />
                            <dt className={muted}>Agotamiento estimado</dt>
                            <dd className="font-medium">
                                {stock.available === 0
                                    ? 'Agotado ahora'
                                    : stock.stockout
                                      ? dateLabel(stock.stockout)
                                      : stock.monitored_until
                                        ? 'Sin agotamiento hasta el ' +
                                          dateLabel(stock.monitored_until)
                                        : 'Sin estimación'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-muted/65 p-3">
                            <Truck
                                className="mb-2 size-5 text-primary"
                                aria-hidden
                            />
                            <dt className={muted}>Reposición sugerida</dt>
                            <dd className="font-medium">
                                {stock.recommendation === null
                                    ? 'Sin estimación'
                                    : stock.recommendation + ' unidades'}
                            </dd>
                            <dd className={muted}>
                                Demanda a 15 días y stock mínimo
                            </dd>
                        </div>
                    </dl>
                </section>
            )}

            {series?.model && (
                <section className={card} aria-labelledby="metrics-title">
                    <h2 className="font-semibold" id="metrics-title">
                        Evaluación del pronóstico
                    </h2>
                    <p className={'mt-1 ' + muted}>
                        Modelo elegido para {titles[seriesKey].toLowerCase()} ·{' '}
                        {modelNames[series.model]}. Se selecciona el menor MAE y
                        el RMSE resuelve empates.
                    </p>
                    <div className="panel-table mt-3 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted">
                                <tr>
                                    <th className="p-2">Modelo</th>
                                    <th className="p-2">MAE</th>
                                    <th className="p-2">RMSE</th>
                                </tr>
                            </thead>
                            <tbody>
                                {series.metrics.map((metric) => (
                                    <tr
                                        key={metric.name}
                                        className={
                                            metric.name === series.model
                                                ? 'border-b bg-secondary font-semibold'
                                                : 'border-b'
                                        }
                                    >
                                        <td className="p-2">
                                            {modelNames[metric.name]}
                                            {metric.name === series.model && (
                                                <span className="ml-2 inline-block text-xs text-muted-foreground">
                                                    Elegido
                                                </span>
                                            )}
                                        </td>
                                        <td className="p-2 tabular-nums">
                                            {valueLabel(metric.mae, currency)}
                                        </td>
                                        <td className="p-2 tabular-nums">
                                            {valueLabel(metric.rmse, currency)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {series.holdout && (
                        <div className="mt-4 space-y-2 rounded-lg border p-3">
                            <h3 className="font-medium">
                                Prueba independiente de 30 días
                            </h3>
                            <p className={muted}>
                                Del {dateLabel(series.holdout.from)} al{' '}
                                {dateLabel(series.holdout.to)}. Este periodo
                                quedó reservado para medir el error tras elegir
                                el modelo.
                            </p>
                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                {(
                                    [
                                        [
                                            'Modelo elegido',
                                            series.holdout.model,
                                        ],
                                        [
                                            'Referencia semanal',
                                            series.holdout.baseline,
                                        ],
                                    ] as const
                                ).map(([label, metric]) => (
                                    <div key={label}>
                                        <dt className="font-medium">
                                            {label} · {modelNames[metric.name]}
                                        </dt>
                                        <dd className="tabular-nums">
                                            MAE{' '}
                                            {valueLabel(metric.mae, currency)} ·
                                            RMSE{' '}
                                            {valueLabel(metric.rmse, currency)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                    )}
                    <details className="mt-3 text-sm">
                        <summary className="cursor-pointer font-medium">
                            Ventanas de validación de 30 días
                        </summary>
                        <ul className="mt-2 space-y-1 text-muted-foreground">
                            {series.windows.map((window) => (
                                <li key={window.from}>
                                    Entrenado hasta{' '}
                                    {dateLabel(window.train_end)} · Validado del{' '}
                                    {dateLabel(window.from)} al{' '}
                                    {dateLabel(window.to)}
                                </li>
                            ))}
                        </ul>
                    </details>
                </section>
            )}
        </section>
    );
}
