import { useEffect, useId, useState } from 'react';
import type { FormEvent } from 'react';

type TokenizedPayment = {
    payment_token: string;
    method: string;
    type: string;
    document_type?: string;
    document?: string;
    yape_phone?: string;
};

type CardData = {
    token: string;
    payment_method_id: string;
    payer?: { identification?: { type: string; number: string } };
};

type CardBrick = { unmount: () => void | Promise<void> };

type MercadoPagoInstance = {
    bricks: () => {
        create: (
            name: 'cardPayment',
            target: string,
            settings: {
                initialization: { amount: number };
                customization: {
                    paymentMethods: {
                        minInstallments: number;
                        maxInstallments: number;
                    };
                };
                callbacks: {
                    onReady: () => void;
                    onError: () => void;
                    onSubmit: (
                        data: CardData,
                        details: { paymentTypeId: string },
                    ) => Promise<void>;
                };
            },
        ) => Promise<CardBrick>;
    };
    yape: (data: { otp: string; phoneNumber: string }) => {
        create: () => Promise<{ id: string }>;
    };
};

declare global {
    interface Window {
        MercadoPago?: new (
            publicKey: string,
            options: { locale: string },
        ) => MercadoPagoInstance;
    }
}

let sdk: Promise<NonNullable<Window['MercadoPago']>> | undefined;

function loadSdk() {
    if (!sdk) {
        const pending = new Promise<NonNullable<Window['MercadoPago']>>(
            (resolve, reject) => {
                if (window.MercadoPago) {
                    resolve(window.MercadoPago);

                    return;
                }

                const script = document.createElement('script');
                script.src = 'https://sdk.mercadopago.com/js/v2';
                script.async = true;
                script.onload = () => {
                    if (window.MercadoPago) {
                        resolve(window.MercadoPago);
                    } else {
                        script.remove();
                        reject(new Error());
                    }
                };
                script.onerror = () => {
                    script.remove();
                    reject(new Error());
                };
                document.head.append(script);
            },
        );
        sdk = pending.catch((error: unknown) => {
            sdk = undefined;
            throw error;
        });
    }

    return sdk;
}

type Props = {
    publicKey: string;
    amount: number;
    submit: (data: TokenizedPayment) => Promise<void>;
};

function Cards({ publicKey, amount, submit }: Props) {
    const id = 'mercadopago-card-' + useId().replace(/[^a-z0-9_-]/gi, '');
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let mounted = true;
        let brick: CardBrick | undefined;

        function onError() {
            if (mounted) {
                setFailed(true);
                setLoading(false);
            }
        }

        void loadSdk()
            .then(async (MercadoPago) => {
                if (!mounted) {
                    return;
                }

                brick = await new MercadoPago(publicKey, { locale: 'es-PE' })
                    .bricks()
                    .create('cardPayment', id, {
                        initialization: { amount: amount / 100 },
                        customization: {
                            paymentMethods: {
                                minInstallments: 1,
                                maxInstallments: 1,
                            },
                        },
                        callbacks: {
                            onReady: () => {
                                if (mounted) {
                                    setLoading(false);
                                }
                            },
                            onError,
                            onSubmit: (data, details) =>
                                submit({
                                    payment_token: data.token,
                                    method: data.payment_method_id,
                                    type: details.paymentTypeId,
                                    document_type:
                                        data.payer?.identification?.type,
                                    document:
                                        data.payer?.identification?.number,
                                }),
                        },
                    });

                if (!mounted) {
                    await brick.unmount();
                }
            })
            .catch(onError);

        return () => {
            mounted = false;
            void brick?.unmount();
        };
    }, [publicKey, amount, id, submit]);

    return (
        <div>
            {loading && <p role="status">Cargando formulario de tarjeta…</p>}
            {failed && (
                <p role="alert">
                    No se pudo cargar el formulario de tarjeta de prueba.
                </p>
            )}
            <div id={id} />
        </div>
    );
}

function Yape({ publicKey, submit }: Pick<Props, 'publicKey' | 'submit'>) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(false);

    async function pay(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const fields = new FormData(form);
        setBusy(true);
        setError(false);

        try {
            const MercadoPago = await loadSdk();
            const phone = String(fields.get('phone'));
            const data = await new MercadoPago(publicKey, { locale: 'es-PE' })
                .yape({ otp: String(fields.get('otp')), phoneNumber: phone })
                .create();
            form.reset();
            await submit({
                payment_token: data.id,
                method: 'yape',
                type: 'debit_card',
                yape_phone: phone,
            });
        } catch {
            setError(true);
        } finally {
            setBusy(false);
        }
    }

    return (
        <form onSubmit={pay} className="grid max-w-md gap-3">
            <label className="grid gap-1 text-sm">
                Celular Yape de prueba
                <input
                    className="shop-input"
                    name="phone"
                    autoComplete="off"
                    inputMode="numeric"
                    pattern="11111111[1-8]"
                    maxLength={9}
                    required
                />
            </label>
            <label className="grid gap-1 text-sm">
                Código Yape de prueba
                <input
                    className="shop-input"
                    name="otp"
                    autoComplete="off"
                    type="password"
                    inputMode="numeric"
                    pattern="123456"
                    maxLength={6}
                    required
                />
            </label>
            {error && (
                <p role="alert">
                    Revisa los datos de prueba de Yape o vuelve al pedido para
                    consultar el pago.
                </p>
            )}
            <button type="submit" className="shop-btn" disabled={busy}>
                {busy ? 'Verificando…' : 'Pagar con Yape'}
            </button>
        </form>
    );
}

export function MercadoPagoForm({
    yapeEnabled,
    ...props
}: Props & { yapeEnabled: boolean }) {
    const [method, setMethod] = useState<'card' | 'yape'>('card');

    if (!yapeEnabled) {
        return <Cards {...props} />;
    }

    return (
        <div className="space-y-5">
            <fieldset className="flex flex-wrap gap-5">
                <legend className="mb-2 font-medium">Medio de pago</legend>
                <label className="flex items-center gap-2">
                    <input
                        type="radio"
                        checked={method === 'card'}
                        name="payment-method"
                        onChange={() => setMethod('card')}
                    />
                    Tarjeta
                </label>
                <label className="flex items-center gap-2">
                    <input
                        type="radio"
                        checked={method === 'yape'}
                        name="payment-method"
                        onChange={() => setMethod('yape')}
                    />
                    Yape
                </label>
            </fieldset>
            {method === 'card' ? <Cards {...props} /> : <Yape {...props} />}
        </div>
    );
}
