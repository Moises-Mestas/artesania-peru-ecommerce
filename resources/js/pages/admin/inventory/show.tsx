import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardList } from 'lucide-react';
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
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes/admin';
import { index, minimum, movement, show } from '@/routes/admin/inventory';
import { edit } from '@/routes/admin/products';
import type {
    InventoryItem,
    InventoryMovement,
    InventoryPage,
    InventoryProduct,
    ManualMovement,
} from '@/types/inventory';

const typeLabels = {
    entry: 'Entrada',
    exit: 'Salida',
    adjustment: 'Ajuste',
    reservation: 'Reserva',
    release: 'Liberación',
};

const movementDate = new Intl.DateTimeFormat('es-PE', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'America/Lima',
});

const movementQuantity = new Intl.NumberFormat('es-PE', {
    signDisplay: 'exceptZero',
});

function StockMovementForm({ items }: { items: InventoryItem[] }) {
    const form = useForm({
        item: String(items[0]?.id ?? ''),
        type: 'entry' as ManualMovement,
        quantity: '',
        reason: '',
        request_id: crypto.randomUUID(),
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform(({ item: _item, ...data }) => data);
        form.post(movement(Number(form.data.item)).url, {
            preserveScroll: true,
            onSuccess: () =>
                form.setData({
                    ...form.data,
                    quantity: '',
                    reason: '',
                    request_id: crypto.randomUUID(),
                }),
        });
    }

    if (!items.length) {
        return null;
    }

    return (
        <form
            onSubmit={submit}
            className="space-y-4 rounded-xl border bg-card p-4 sm:p-5"
        >
            <h2 className="font-semibold">Registrar movimiento</h2>
            <CatalogField id="movement-item" label="Existencias">
                <CatalogSelect
                    id="movement-item"
                    value={form.data.item}
                    required
                    onChange={(event) =>
                        form.setData('item', event.target.value)
                    }
                >
                    {items.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}
                        </option>
                    ))}
                </CatalogSelect>
            </CatalogField>
            <div className="grid gap-4 sm:grid-cols-2">
                <CatalogField
                    id="movement-type"
                    label="Tipo"
                    error={form.errors.type}
                >
                    <CatalogSelect
                        id="movement-type"
                        value={form.data.type}
                        onChange={(event) =>
                            form.setData(
                                'type',
                                event.target.value as ManualMovement,
                            )
                        }
                    >
                        <option value="entry">Entrada</option>
                        <option value="exit">Salida</option>
                        <option value="adjustment">Ajuste por conteo</option>
                    </CatalogSelect>
                </CatalogField>
                <CatalogField
                    id="movement-quantity"
                    label={
                        form.data.type === 'adjustment'
                            ? 'Nuevo saldo físico'
                            : 'Unidades'
                    }
                    error={form.errors.quantity}
                >
                    <Input
                        id="movement-quantity"
                        type="number"
                        min={form.data.type === 'adjustment' ? 0 : 1}
                        step="1"
                        max="2147483647"
                        required
                        value={form.data.quantity}
                        onChange={(event) =>
                            form.setData('quantity', event.target.value)
                        }
                    />
                </CatalogField>
            </div>
            <CatalogField
                id="movement-reason"
                label="Motivo"
                error={form.errors.reason}
            >
                <textarea
                    id="movement-reason"
                    rows={2}
                    required
                    maxLength={400}
                    value={form.data.reason}
                    onChange={(event) =>
                        form.setData('reason', event.target.value)
                    }
                    className="resize-y rounded-md border border-input bg-background p-2.5 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                />
            </CatalogField>
            <InputError message={form.errors.request_id ?? form.errors.item} />
            <Button type="submit" disabled={form.processing}>
                {form.processing ? 'Registrando…' : 'Registrar movimiento'}
            </Button>
        </form>
    );
}

export default function InventoryDetail({
    product,
    items,
    movements,
}: {
    product: InventoryProduct;
    items: InventoryItem[];
    movements: InventoryPage<InventoryMovement>;
}) {
    const threshold = useForm({ minimum_stock: String(product.minimum_stock) });
    const available = items.reduce((total, item) => total + item.available, 0);

    function saveMinimum(event: FormEvent) {
        event.preventDefault();
        threshold.patch(minimum(product.id).url, { preserveScroll: true });
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title={'Inventario de ' + product.name} />
            <CatalogHeading
                title={product.name}
                description={'SKU ' + product.sku}
            >
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Link href={edit(product.id)}>Ver producto</Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={index()}>
                            <ArrowLeft />
                            Inventario
                        </Link>
                    </Button>
                </div>
            </CatalogHeading>

            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)]">
                <div className="contents lg:block lg:space-y-5">
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b p-4 sm:p-5">
                            <div>
                                <h2 className="font-semibold">
                                    Saldo disponible
                                </h2>
                                <p className="text-3xl font-semibold tabular-nums">
                                    {stockQuantity.format(available)}
                                </p>
                            </div>
                            <StockBadge
                                available={available}
                                minimum={product.minimum_stock}
                            />
                        </div>
                        {items.length ? (
                            <ul className="divide-y">
                                {items.map((item) => (
                                    <li
                                        key={item.id}
                                        className="grid gap-2 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
                                    >
                                        <p className="text-sm font-semibold break-words">
                                            {item.label}
                                        </p>
                                        <dl className="grid grid-cols-3 gap-3 text-sm tabular-nums">
                                            <div>
                                                <dt className="text-xs text-muted-foreground">
                                                    Físico
                                                </dt>
                                                <dd>
                                                    {stockQuantity.format(
                                                        item.on_hand,
                                                    )}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-xs text-muted-foreground">
                                                    Reservado
                                                </dt>
                                                <dd>
                                                    {stockQuantity.format(
                                                        item.reserved,
                                                    )}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-xs text-muted-foreground">
                                                    Disponible
                                                </dt>
                                                <dd className="font-semibold">
                                                    {stockQuantity.format(
                                                        item.available,
                                                    )}
                                                </dd>
                                            </div>
                                        </dl>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="p-4 text-sm text-muted-foreground">
                                Sin existencias registradas para este producto.
                            </p>
                        )}
                    </div>

                    <div className="order-2 overflow-hidden rounded-xl border bg-card lg:order-none">
                        <div className="flex items-center justify-between gap-2 border-b px-4 py-4">
                            <h2 className="font-semibold">
                                Historial de movimientos
                            </h2>
                            <span className="text-sm text-muted-foreground">
                                {movements.total} registros
                            </span>
                        </div>
                        {movements.data.length ? (
                            <ul className="divide-y">
                                {movements.data.map((record) => (
                                    <li
                                        key={record.id}
                                        className="grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto]"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                <span className="font-medium">
                                                    {typeLabels[record.type]}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {record.item}
                                                </span>
                                            </div>
                                            <p className="text-sm break-words">
                                                {record.reason}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {record.responsible}
                                                {record.created_at && (
                                                    <>
                                                        {' '}
                                                        ·{' '}
                                                        <time
                                                            dateTime={
                                                                record.created_at
                                                            }
                                                        >
                                                            {movementDate.format(
                                                                new Date(
                                                                    record.created_at,
                                                                ),
                                                            )}
                                                        </time>
                                                    </>
                                                )}
                                            </p>
                                        </div>
                                        <div className="text-sm tabular-nums sm:text-right">
                                            <p className="font-semibold">
                                                {record.quantity_delta
                                                    ? movementQuantity.format(
                                                          record.quantity_delta,
                                                      ) + ' unidades'
                                                    : movementQuantity.format(
                                                          record.reserved_delta,
                                                      ) + ' reservadas'}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {stockQuantity.format(
                                                    record.on_hand_after -
                                                        record.reserved_after,
                                                )}{' '}
                                                disponibles después
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="grid justify-items-center gap-2 p-10 text-center text-sm text-muted-foreground">
                                <ClipboardList className="size-6" aria-hidden />
                                Aún no hay movimientos para este producto.
                            </div>
                        )}
                        <InventoryPagination
                            page={movements}
                            label="Páginas de movimientos"
                        />
                    </div>
                </div>

                <div className="order-1 space-y-5 lg:order-none lg:col-start-2 lg:row-start-1">
                    <StockMovementForm key={product.id} items={items} />
                    <form
                        onSubmit={saveMinimum}
                        className="space-y-4 rounded-xl border bg-card p-4 sm:p-5"
                    >
                        <h2 className="font-semibold">Umbral de reposición</h2>
                        <CatalogField
                            id="minimum-stock"
                            label="Stock mínimo del producto"
                            error={threshold.errors.minimum_stock}
                        >
                            <Input
                                id="minimum-stock"
                                type="number"
                                min="0"
                                step="1"
                                max="2147483647"
                                required
                                value={threshold.data.minimum_stock}
                                onChange={(event) =>
                                    threshold.setData(
                                        'minimum_stock',
                                        event.target.value,
                                    )
                                }
                            />
                        </CatalogField>
                        <p className="text-xs text-muted-foreground">
                            La alerta usa el saldo disponible total de este
                            producto.
                        </p>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={
                                threshold.processing || !threshold.isDirty
                            }
                        >
                            Guardar mínimo
                        </Button>
                    </form>
                </div>
            </div>
        </section>
    );
}

InventoryDetail.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Inventario', href: index() },
    ],
};
