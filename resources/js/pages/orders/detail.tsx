import {
    Head,
    Link,
    router,
    useForm,
    usePage,
    usePoll,
} from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import InputError from '@/components/input-error';
import { PaymentHistory } from '@/components/purchase/payment-status';
import type { Payment } from '@/components/purchase/payment-status';
import {
    orderLabels,
    purchaseDate,
    soles,
    Totals,
} from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    index as adminIndex,
    refund,
    status as changeStatus,
} from '@/routes/admin/orders';
import { cancel, index as customerIndex } from '@/routes/customer/orders';
import { show as pay } from '@/routes/customer/payments';
import type { Order, PurchaseStatus } from '@/types/purchase';

function StatusForm({
    order,
    nextStatuses,
}: {
    order: Order;
    nextStatuses: PurchaseStatus[];
}) {
    const form = useForm({
        status: nextStatuses[0] ?? '',
        tracking: order.tracking ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        if (
            form.data.status === 'cancelled' &&
            !window.confirm('¿Cancelar y liberar las unidades reservadas?')
        ) {
            return;
        }
        form.patch(changeStatus(order.code).url, { preserveScroll: true });
    }

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-xl border bg-card p-4"
        >
            <h2 className="font-semibold">Estado del pedido</h2>
            <label className="grid gap-1 text-sm">
                Siguiente estado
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
                    {nextStatuses.map((option) => (
                        <option key={option} value={option}>
                            {orderLabels[option]}
                        </option>
                    ))}
                </select>
            </label>
            {form.data.status === 'shipped' && (
                <label className="grid gap-1 text-sm">
                    Referencia de envío
                    <Input
                        value={form.data.tracking}
                        maxLength={120}
                        onChange={(event) =>
                            form.setData('tracking', event.target.value)
                        }
                    />
                </label>
            )}
            <InputError message={form.errors.status ?? form.errors.tracking} />
            <Button type="submit" disabled={form.processing}>
                Actualizar estado
            </Button>
        </form>
    );
}

export default function OrderDetail({
    order,
    admin,
    nextStatuses,
    payments,
    canPay = false,
    canAuthenticate = false,
    canRefund = false,
}: {
    order: Order;
    admin: boolean;
    nextStatuses: PurchaseStatus[];
    payments: Payment[];
    canPay?: boolean;
    canAuthenticate?: boolean;
    canRefund?: boolean;
}) {
    const { errors } = usePage().props;

    return (
        <section className="mx-auto w-full max-w-6xl space-y-5 p-4 sm:p-7">
            <Head title={order.code} />
            <CatalogHeading
                title={order.code}
                description={orderLabels[order.status]}
            >
                <Button variant="outline" asChild>
                    <Link href={admin ? adminIndex() : customerIndex()}>
                        Volver a pedidos
                    </Link>
                </Button>
            </CatalogHeading>
            {order.status === 'pending_payment' && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-muted/40 p-4 text-sm">
                    <p>
                        Reserva vigente hasta {purchaseDate(order.expires_at)}{' '}
                        (Lima).
                    </p>
                    {!admin && (
                        <div className="flex flex-wrap gap-2">
                            {(canPay || canAuthenticate) && (
                                <Button asChild>
                                    <Link href={pay(order.code)}>
                                        {canAuthenticate
                                            ? 'Continuar verificación'
                                            : 'Realizar pago de prueba'}
                                    </Link>
                                </Button>
                            )}
                            <Button
                                variant="outline"
                                type="button"
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            '¿Cancelar este pedido y liberar su reserva?',
                                        )
                                    ) {
                                        router.patch(cancel(order.code).url);
                                    }
                                }}
                            >
                                Cancelar pedido
                            </Button>
                        </div>
                    )}
                </div>
            )}
            {!admin && <InputError message={errors.status} />}
            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_21rem]">
                <div className="space-y-4">
                    {(payments.length > 0 ||
                        order.status === 'pending_payment') && (
                        <div className="space-y-2 rounded-xl border bg-card p-4 text-sm">
                            <h2 className="text-base font-semibold">Pagos</h2>
                            {payments.length ? (
                                <PaymentHistory payments={payments} />
                            ) : (
                                <p>Pendiente de pago.</p>
                            )}
                            {payments.some(({ status }) =>
                                [
                                    'submitting',
                                    'pending',
                                    'refund_pending',
                                ].includes(status),
                            ) && <PaymentPolling />}
                            {canRefund && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                '¿Solicitar el reembolso completo del pago de prueba?',
                                            )
                                        ) {
                                            router.post(
                                                refund(order.code).url,
                                                {},
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    Solicitar reembolso
                                </Button>
                            )}
                            <InputError message={errors.refund} />
                        </div>
                    )}
                    <div className="space-y-3 rounded-xl border bg-card p-4">
                        <h2 className="font-semibold">Productos</h2>
                        <ul className="divide-y">
                            {order.lines.map((line) => (
                                <li
                                    key={line.id}
                                    className="flex justify-between gap-3 py-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words">
                                            {line.quantity} × {line.name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {line.sku}
                                            {line.variant
                                                ? ' · ' + line.variant
                                                : ''}
                                        </p>
                                    </div>
                                    <span className="shrink-0 tabular-nums">
                                        {soles(line.unit_price * line.quantity)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <Totals {...order} />
                    </div>
                    <div className="space-y-2 rounded-xl border bg-card p-4">
                        <h2 className="font-semibold">Seguimiento</h2>
                        <ol className="space-y-1 text-sm">
                            {order.events.map((event) => (
                                <li
                                    key={event.id}
                                    className="flex flex-wrap justify-between gap-x-3"
                                >
                                    <span>{orderLabels[event.status]}</span>
                                    <time
                                        dateTime={event.created_at}
                                        className="text-muted-foreground"
                                    >
                                        {purchaseDate(event.created_at)}
                                    </time>
                                </li>
                            ))}
                        </ol>
                    </div>
                </div>
                <div className="space-y-4">
                    <div className="space-y-2 rounded-xl border bg-card p-4 text-sm">
                        <h2 className="text-base font-semibold">Entrega</h2>
                        <p>{order.delivery_name}</p>
                        {order.delivery_instructions && (
                            <p className="whitespace-pre-line text-muted-foreground">
                                {order.delivery_instructions}
                            </p>
                        )}
                        <p>
                            {order.recipient} · {order.phone}
                        </p>
                        <p className="break-words">{order.email}</p>
                        {order.address && (
                            <address className="text-muted-foreground not-italic">
                                {order.address.street}
                                <br />
                                {order.address.district},{' '}
                                {order.address.province}, {order.address.region}
                                {order.address.reference && (
                                    <>
                                        <br />
                                        {order.address.reference}
                                    </>
                                )}
                            </address>
                        )}
                        {order.tracking && (
                            <p>Referencia de envío {order.tracking}</p>
                        )}
                    </div>
                    {admin && nextStatuses.length > 0 && (
                        <StatusForm
                            key={order.status}
                            order={order}
                            nextStatuses={nextStatuses}
                        />
                    )}
                </div>
            </div>
        </section>
    );
}

function PaymentPolling() {
    usePoll(10000, {
        only: [
            'order',
            'payments',
            'nextStatuses',
            'canPay',
            'canAuthenticate',
            'canRefund',
        ],
    });

    return null;
}
