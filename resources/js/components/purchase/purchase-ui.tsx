import { amountInSoles } from '@/components/catalog/catalog-ui';
import type { PurchaseStatus } from '@/types/purchase';

export function soles(cents: number): string {
    return amountInSoles.format(cents / 100);
}

export const orderLabels: Record<PurchaseStatus, string> = {
    pending_payment: 'Pendiente de pago',
    confirmed: 'Pago confirmado',
    preparing: 'En preparación',
    shipped: 'En camino',
    ready_for_pickup: 'Listo para recojo',
    delivered: 'Entregado',
    cancelled: 'Cancelado',
    expired: 'Vencido',
};

const dateTime = new Intl.DateTimeFormat('es-PE', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'America/Lima',
});

export function purchaseDate(value: string) {
    return dateTime.format(new Date(value));
}

export function PurchaseSteps({
    current,
}: {
    current: 'cart' | 'checkout' | 'payment';
}) {
    return (
        <ol
            className="shop-muted flex flex-wrap items-center gap-x-2 gap-y-1 text-xs sm:text-sm"
            aria-label="Etapas de compra"
        >
            {(
                [
                    ['cart', 'Carrito'],
                    ['checkout', 'Entrega'],
                    ['payment', 'Pago'],
                ] as const
            ).map(([step, label], index) => (
                <li
                    className="flex items-center gap-2"
                    key={step}
                    aria-current={step === current ? 'step' : undefined}
                >
                    {index > 0 && <span aria-hidden>›</span>}
                    <span
                        className={
                            step === current
                                ? 'font-semibold text-[var(--shop-accent)]'
                                : undefined
                        }
                    >
                        {label}
                    </span>
                </li>
            ))}
        </ol>
    );
}

export function Totals({
    subtotal,
    discount,
    shipping,
    total,
    estimated = false,
}: {
    subtotal: number;
    discount: number;
    shipping: number;
    total: number;
    estimated?: boolean;
}) {
    return (
        <dl className="space-y-2 text-sm tabular-nums">
            <div className="flex justify-between gap-3">
                <dt>Subtotal</dt>
                <dd>{soles(subtotal)}</dd>
            </div>
            <div className="flex justify-between gap-3">
                <dt>Descuentos</dt>
                <dd>{discount ? '−' + soles(discount) : soles(0)}</dd>
            </div>
            <div className="flex justify-between gap-3">
                <dt>Entrega</dt>
                <dd>{estimated ? 'Por calcular' : soles(shipping)}</dd>
            </div>
            <div className="flex justify-between gap-3 border-t pt-3 text-base font-semibold">
                <dt>{estimated ? 'Total parcial' : 'Total'}</dt>
                <dd>{soles(total)}</dd>
            </div>
        </dl>
    );
}
