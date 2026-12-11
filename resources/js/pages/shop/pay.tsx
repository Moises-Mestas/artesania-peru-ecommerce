import { Head, Link, router, useForm } from '@inertiajs/react';
import { useCallback, useRef, useState } from 'react';
import { MercadoPagoForm } from '@/components/purchase/mercadopago';
import InputError from '@/components/input-error';
import {
    PurchaseSteps,
    purchaseDate,
    soles,
} from '@/components/purchase/purchase-ui';
import { show as detail } from '@/routes/customer/orders';
import { show, simulate, store } from '@/routes/customer/payments';

export default function Pay({
    code,
    amount,
    expiresAt,
    publicKey,
    yapeEnabled,
    challenge,
    canSimulate,
}: {
    code: string;
    amount: number;
    expiresAt: string;
    publicKey: string | null;
    yapeEnabled: boolean;
    challenge: string | null;
    canSimulate?: boolean;
}) {
    const [frame, setFrame] = useState(challenge);
    const [error, setError] = useState('');
    const sending = useRef(false);
    const simulation = useForm({ outcome: '', client_key: '' });

    function simulatePayment(outcome: string) {
        simulation.transform(() => ({
            outcome,
            client_key: crypto.randomUUID(),
        }));
        simulation.post(simulate(code).url);
    }

    const submit = useCallback(
        async (payment: object) => {
            if (sending.current) {
                return;
            }
            sending.current = true;
            setError('');

            try {
                const csrf = document.cookie
                    .split('; ')
                    .find((pair) => pair.startsWith('XSRF-TOKEN='));
                const response = await fetch(store(code).url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': csrf
                            ? decodeURIComponent(
                                  csrf.slice('XSRF-TOKEN='.length),
                              )
                            : '',
                    },
                    body: JSON.stringify({
                        ...payment,
                        client_key: crypto.randomUUID(),
                    }),
                });

                if (!response.ok) {
                    throw new Error();
                }

                const result = (await response.json()) as {
                    challenge: string | null;
                };
                if (result.challenge) {
                    setFrame(result.challenge);
                } else {
                    router.visit(detail(code).url, { replace: true });
                }
            } catch {
                setError(
                    'No se pudo verificar el resultado. Consulta el pedido antes de volver a pagar.',
                );
                throw new Error();
            } finally {
                sending.current = false;
            }
        },
        [code],
    );

    return (
        <section className="shop-wrap max-w-3xl space-y-5 py-8 md:py-12">
            <Head title="Pago de prueba" />
            <header className="space-y-2">
                <PurchaseSteps current="payment" />
                <Link className="shop-link text-sm" href={detail(code)}>
                    Volver al pedido {code}
                </Link>
                <h1 className="shop-serif text-4xl md:text-6xl">
                    Pago de prueba
                </h1>
            </header>
            <div
                className="shop-summary flex flex-wrap items-center justify-between gap-2 p-4"
                aria-label="Resumen del pago"
            >
                <span className="text-xl font-semibold tabular-nums">
                    Total {soles(amount)}
                </span>
                <span className="shop-muted text-sm">
                    Reserva hasta {purchaseDate(expiresAt)} (Lima)
                </span>
            </div>
            <div
                className="shop-surface space-y-4 p-4 sm:p-6"
                aria-busy={simulation.processing}
            >
                <InputError message={error} />
                {canSimulate ? (
                    <>
                        <h2 className="shop-serif text-2xl">Simulador local</h2>
                        <p className="shop-muted text-sm">
                            Selecciona un resultado para probar el cambio de
                            estado del pedido y de sus existencias.
                        </p>
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="button"
                                className="shop-btn"
                                disabled={simulation.processing}
                                onClick={() => simulatePayment('approve')}
                            >
                                Aprobar pago
                            </button>
                            <button
                                type="button"
                                className="shop-btn shop-btn-secondary"
                                disabled={simulation.processing}
                                onClick={() => simulatePayment('reject')}
                            >
                                Rechazar pago
                            </button>
                            <button
                                type="button"
                                className="shop-btn shop-btn-secondary"
                                disabled={simulation.processing}
                                onClick={() => simulatePayment('cancel')}
                            >
                                Cancelar compra
                            </button>
                        </div>
                        {simulation.processing && (
                            <p className="shop-muted text-sm" role="status">
                                Procesando simulación…
                            </p>
                        )}
                        <InputError
                            message={
                                simulation.errors.outcome ??
                                simulation.errors.client_key
                            }
                        />
                    </>
                ) : frame ? (
                    <>
                        <h2 className="shop-serif text-2xl">
                            Verificación de tu banco
                        </h2>
                        <iframe
                            title="Autenticación de la tarjeta"
                            src={frame}
                            referrerPolicy="no-referrer"
                            className="h-[30rem] w-full rounded-sm border"
                        />
                        <Link href={detail(code)} className="shop-btn">
                            Consultar el pedido
                        </Link>
                    </>
                ) : publicKey ? (
                    <>
                        <p className="shop-muted text-sm">
                            Usa los datos de prueba publicados por Mercado Pago.
                        </p>
                        <MercadoPagoForm
                            publicKey={publicKey}
                            yapeEnabled={yapeEnabled}
                            amount={amount}
                            submit={submit}
                        />
                    </>
                ) : (
                    <>
                        <p>
                            Consulta el estado de tu pedido para ver si el pago
                            está disponible.
                        </p>
                        <Link href={show(code)} className="shop-link">
                            Actualizar esta página
                        </Link>
                    </>
                )}
            </div>
        </section>
    );
}
