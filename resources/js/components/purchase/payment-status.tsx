import { purchaseDate, soles } from '@/components/purchase/purchase-ui';

const paymentLabels = {
    submitting: 'Verificando con Mercado Pago',
    pending: 'Pendiente de confirmación',
    approved: 'Aprobado',
    rejected: 'Rechazado',
    expired: 'Vencido',
    cancelled: 'Cancelado',
    refund_pending: 'Reembolso en trámite',
    partially_refunded: 'Reembolsado en parte',
    refunded: 'Reembolsado',
    disputed: 'En disputa',
    review: 'En revisión',
};

export type PaymentStatus = keyof typeof paymentLabels;

export type Payment = {
    id: number;
    status: PaymentStatus;
    method: 'card' | 'yape';
    amount: number;
    refunded_amount: number;
    created_at: string;
    provider_order_id?: string | null;
    provider_payment_id?: string | null;
    provider_detail?: string | null;
};

export function PaymentHistory({ payments }: { payments: Payment[] }) {
    return (
        <ul className="divide-y text-sm">
            {payments.map((payment) => (
                <li key={payment.id} className="space-y-1 py-2">
                    <p className="font-medium">
                        {paymentLabels[payment.status]}
                    </p>
                    <p>
                        {payment.method === 'yape' ? 'Yape' : 'Tarjeta'} ·{' '}
                        {soles(payment.amount)}
                    </p>
                    <p className="text-muted-foreground">
                        {purchaseDate(payment.created_at)}
                    </p>
                    {payment.refunded_amount > 0 && (
                        <p>Devuelto {soles(payment.refunded_amount)}</p>
                    )}
                    {payment.provider_order_id && (
                        <p className="text-xs break-all text-muted-foreground">
                            {payment.provider_order_id}
                            {payment.provider_payment_id &&
                                ' · ' + payment.provider_payment_id}
                        </p>
                    )}
                </li>
            ))}
        </ul>
    );
}
