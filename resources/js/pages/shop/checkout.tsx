import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Clock3,
    MapPin,
    Plus,
    Store,
    Truck,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    PurchaseSteps,
    soles,
    Totals,
} from '@/components/purchase/purchase-ui';
import { index as cart } from '@/routes/shop/cart';
import { address, show, store } from '@/routes/shop/checkout';
import type { Address, Delivery, Quote } from '@/types/purchase';

const addressFields = [
    ['street', 'Calle y número', 'address-line1'],
    ['district', 'Distrito', 'address-level3'],
    ['province', 'Provincia', 'address-level2'],
    ['region', 'Departamento', 'address-level1'],
    ['reference', 'Referencia opcional', 'off'],
] as const;

function focusError(formId: string) {
    requestAnimationFrame(() => {
        const form = document.getElementById(formId);
        const target = form?.querySelector<HTMLElement>(
            '[aria-invalid="true"], [role="alert"][tabindex="-1"]',
        );
        target?.focus();
    });
}

function AddressForm({
    onSaved,
    onCancel,
}: {
    onSaved: () => void;
    onCancel?: () => void;
}) {
    const form = useForm({
        street: '',
        district: '',
        province: '',
        region: '',
        reference: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(address().url, {
            preserveScroll: true,
            onError: () => focusError('new-checkout-address'),
            onSuccess: () => {
                form.reset();
                onSaved();
            },
        });
    }

    return (
        <form
            id="new-checkout-address"
            onSubmit={submit}
            aria-busy={form.processing}
            className="shop-surface space-y-3 p-4 sm:p-5"
        >
            <h3 className="shop-serif text-2xl">Registrar dirección</h3>
            <div className="grid gap-3 sm:grid-cols-2">
                {addressFields.map(([key, label, autocomplete]) => (
                    <label key={key} className="grid min-w-0 gap-1.5 text-sm">
                        {label}
                        <input
                            className="shop-input"
                            autoComplete={autocomplete}
                            maxLength={
                                key === 'street' || key === 'reference'
                                    ? 180
                                    : 80
                            }
                            required={key !== 'reference'}
                            value={form.data[key]}
                            aria-invalid={Boolean(form.errors[key])}
                            aria-describedby={
                                form.errors[key]
                                    ? 'address-error-' + key
                                    : undefined
                            }
                            onChange={(event) =>
                                form.setData(key, event.target.value)
                            }
                        />
                        <InputError
                            id={'address-error-' + key}
                            message={form.errors[key]}
                        />
                    </label>
                ))}
            </div>
            <div className="flex flex-wrap gap-2">
                <button
                    type="submit"
                    className="shop-btn shop-btn-secondary"
                    disabled={form.processing}
                >
                    {form.processing ? 'Guardando…' : 'Guardar dirección'}
                </button>
                {onCancel && (
                    <button
                        type="button"
                        className="shop-link min-h-11 px-2 text-sm"
                        disabled={form.processing}
                        onClick={onCancel}
                    >
                        Cerrar formulario
                    </button>
                )}
            </div>
        </form>
    );
}

export default function Checkout({
    quote,
    deliveryMethods,
    deliveryId,
    addresses,
    holdMinutes,
}: {
    quote: Quote;
    deliveryMethods: Delivery[];
    deliveryId: number | null;
    addresses: Address[];
    holdMinutes: number;
}) {
    const { auth } = usePage().props;
    const [changingDelivery, setChangingDelivery] = useState(false);
    const [addingAddress, setAddingAddress] = useState(false);
    const form = useForm({
        recipient: auth.user?.name ?? '',
        phone: '',
        address_id: '',
        delivery_method_id: '',
        token: '',
        signature: '',
        cart: '',
    });
    const delivery = deliveryMethods.find((method) => method.id === deliveryId);
    const addressId = form.data.address_id || String(addresses[0]?.id ?? '');
    const shipping = delivery?.type === 'shipping';

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform(({ recipient, phone }) => ({
            recipient,
            phone,
            address_id: shipping ? addressId : null,
            delivery_method_id: deliveryId,
            token: quote.token,
            signature: quote.signature,
        }));
        form.post(store().url, {
            preserveScroll: true,
            onError: () => focusError('confirm-purchase'),
        });
    }

    function changeDelivery(id: number) {
        router.get(
            show().url,
            { delivery: id },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setChangingDelivery(true),
                onFinish: () => setChangingDelivery(false),
            },
        );
    }

    return (
        <section className="shop-wrap space-y-6 py-7 md:py-11">
            <Head title="Confirmar compra" />
            <header className="shop-line flex flex-wrap items-end justify-between gap-3 border-b pb-5">
                <div className="space-y-2">
                    <PurchaseSteps current="checkout" />
                    <h1 className="shop-serif text-4xl md:text-6xl">
                        Confirmar compra
                    </h1>
                </div>
                <Link
                    href={cart()}
                    className="shop-link inline-flex min-h-11 items-center gap-2 text-sm"
                >
                    <ArrowLeft className="size-4" aria-hidden /> Volver al
                    carrito
                </Link>
            </header>
            {quote.lines.length ? (
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem]">
                    <div className="min-w-0 space-y-4">
                        <form
                            id="confirm-purchase"
                            onSubmit={submit}
                            aria-busy={form.processing || changingDelivery}
                            className="shop-surface space-y-5 p-4 sm:p-5"
                        >
                            <div className="space-y-3">
                                <h2 className="shop-serif text-2xl">
                                    Datos de contacto
                                </h2>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <label className="grid min-w-0 gap-1.5 text-sm">
                                        Nombre de contacto
                                        <input
                                            className="shop-input"
                                            autoComplete="name"
                                            required
                                            maxLength={120}
                                            value={form.data.recipient}
                                            aria-invalid={Boolean(
                                                form.errors.recipient,
                                            )}
                                            aria-describedby={
                                                form.errors.recipient
                                                    ? 'recipient-error'
                                                    : undefined
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'recipient',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            id="recipient-error"
                                            message={form.errors.recipient}
                                        />
                                    </label>
                                    <label className="grid min-w-0 gap-1.5 text-sm">
                                        Teléfono
                                        <input
                                            className="shop-input"
                                            type="tel"
                                            autoComplete="tel"
                                            required
                                            maxLength={32}
                                            value={form.data.phone}
                                            aria-invalid={Boolean(
                                                form.errors.phone,
                                            )}
                                            aria-describedby={
                                                form.errors.phone
                                                    ? 'phone-error'
                                                    : undefined
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'phone',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            id="phone-error"
                                            message={form.errors.phone}
                                        />
                                    </label>
                                </div>
                            </div>
                            <fieldset
                                className="shop-line min-w-0 space-y-3 border-t pt-3"
                                disabled={changingDelivery || form.processing}
                            >
                                <legend className="shop-serif pr-2 text-2xl">
                                    Entrega o recojo
                                </legend>
                                {deliveryMethods.length ? (
                                    <div className="grid gap-2 md:grid-cols-2">
                                        {deliveryMethods.map((method) => {
                                            const Icon =
                                                method.type === 'shipping'
                                                    ? Truck
                                                    : Store;
                                            return (
                                                <label
                                                    key={method.id}
                                                    className="shop-line flex min-h-16 min-w-0 cursor-pointer items-start gap-2.5 rounded-lg border p-3 has-checked:border-[var(--shop-accent)] has-checked:bg-[var(--shop-panel)]"
                                                >
                                                    <input
                                                        className="mt-1 shrink-0 accent-[var(--shop-accent)]"
                                                        type="radio"
                                                        name="delivery"
                                                        value={method.id}
                                                        checked={
                                                            deliveryId ===
                                                            method.id
                                                        }
                                                        onChange={() =>
                                                            changeDelivery(
                                                                method.id,
                                                            )
                                                        }
                                                    />
                                                    <Icon
                                                        className="shop-muted mt-0.5 size-4 shrink-0"
                                                        aria-hidden
                                                    />
                                                    <span className="min-w-0 text-sm wrap-anywhere">
                                                        <strong className="block">
                                                            {method.name}
                                                        </strong>
                                                        <span className="shop-muted">
                                                            {method.fee
                                                                ? soles(
                                                                      method.fee,
                                                                  )
                                                                : 'Sin costo'}
                                                        </span>
                                                    </span>
                                                </label>
                                            );
                                        })}
                                    </div>
                                ) : (
                                    <p className="shop-muted text-sm">
                                        La tienda aún está configurando las
                                        modalidades de entrega.
                                    </p>
                                )}
                                {changingDelivery && (
                                    <p
                                        role="status"
                                        className="shop-muted text-sm"
                                    >
                                        Actualizando la entrega y el total…
                                    </p>
                                )}
                                {delivery?.instructions && (
                                    <p className="shop-muted text-sm whitespace-pre-line">
                                        {delivery.instructions}
                                    </p>
                                )}
                                <InputError
                                    tabIndex={-1}
                                    message={form.errors.delivery_method_id}
                                />
                            </fieldset>
                            {shipping && (
                                <div className="shop-line space-y-2 border-t pt-4">
                                    {addresses.length ? (
                                        <label className="grid min-w-0 gap-1.5 text-sm">
                                            <span className="flex items-center gap-2 font-medium">
                                                <MapPin
                                                    className="size-4"
                                                    aria-hidden
                                                />{' '}
                                                Dirección de entrega
                                            </span>
                                            <select
                                                className="shop-input"
                                                required
                                                value={addressId}
                                                aria-invalid={Boolean(
                                                    form.errors.address_id,
                                                )}
                                                aria-describedby={
                                                    form.errors.address_id
                                                        ? 'checkout-address-error'
                                                        : undefined
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        'address_id',
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                {addresses.map((item) => (
                                                    <option
                                                        key={item.id}
                                                        value={item.id}
                                                    >
                                                        {item.street} ·{' '}
                                                        {item.district},{' '}
                                                        {item.region}
                                                    </option>
                                                ))}
                                            </select>
                                        </label>
                                    ) : (
                                        <p className="shop-muted text-sm">
                                            Registra una dirección para el
                                            envío.
                                        </p>
                                    )}
                                    <InputError
                                        id="checkout-address-error"
                                        message={form.errors.address_id}
                                    />
                                    {addresses.length > 0 && !addingAddress && (
                                        <button
                                            type="button"
                                            className="shop-link inline-flex min-h-11 items-center gap-2 text-sm font-semibold"
                                            onClick={() =>
                                                setAddingAddress(true)
                                            }
                                        >
                                            <Plus
                                                className="size-4"
                                                aria-hidden
                                            />{' '}
                                            Agregar dirección
                                        </button>
                                    )}
                                </div>
                            )}
                            <InputError
                                tabIndex={-1}
                                message={
                                    form.errors.cart ??
                                    form.errors.signature ??
                                    form.errors.token
                                }
                            />
                        </form>
                        {shipping && (addingAddress || !addresses.length) && (
                            <AddressForm
                                onSaved={() => {
                                    form.setData('address_id', '');
                                    setAddingAddress(false);
                                }}
                                onCancel={
                                    addresses.length
                                        ? () => setAddingAddress(false)
                                        : undefined
                                }
                            />
                        )}
                    </div>
                    <aside
                        className="shop-summary space-y-4 p-4 sm:p-5"
                        aria-labelledby="checkout-summary"
                    >
                        <h2
                            className="shop-serif text-2xl"
                            id="checkout-summary"
                        >
                            Resumen de compra
                        </h2>
                        <ul className="divide-y">
                            {quote.lines.map((line) => (
                                <li
                                    key={line.id}
                                    className="flex items-start gap-2.5 py-2.5 text-sm"
                                >
                                    {line.photo_url && (
                                        <img
                                            src={line.photo_url}
                                            alt=""
                                            loading="lazy"
                                            className="size-10 shrink-0 rounded-md object-cover"
                                        />
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium wrap-anywhere">
                                            {line.quantity} × {line.name}
                                        </p>
                                        {line.variant && (
                                            <p className="shop-muted text-xs wrap-anywhere">
                                                {line.variant}
                                            </p>
                                        )}
                                    </div>
                                    <span className="shrink-0 tabular-nums">
                                        {soles(line.unit_price * line.quantity)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <Totals {...quote} estimated={!delivery} />
                        {!quote.ready && (
                            <Link
                                href={cart()}
                                className="shop-link text-sm font-semibold text-[var(--shop-accent)]"
                            >
                                Revisa las existencias en el carrito
                            </Link>
                        )}
                        <div className="shop-muted flex items-start gap-2 text-sm">
                            <Clock3
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden
                            />
                            <p>
                                Al confirmar, reservaremos tus piezas durante{' '}
                                {holdMinutes} minutos para que completes el
                                pago.
                            </p>
                        </div>
                        <button
                            form="confirm-purchase"
                            type="submit"
                            className="shop-btn w-full"
                            disabled={
                                !quote.ready ||
                                !delivery ||
                                (shipping && !addressId) ||
                                form.processing ||
                                changingDelivery
                            }
                        >
                            {form.processing
                                ? 'Confirmando…'
                                : 'Confirmar pedido'}{' '}
                            <ArrowRight className="size-4" aria-hidden />
                        </button>
                    </aside>
                </div>
            ) : (
                <div className="shop-surface space-y-3 p-6">
                    <p className="shop-muted">
                        Agrega una pieza al carrito para comenzar una compra.
                    </p>
                    <Link href={cart()} className="shop-btn shop-btn-secondary">
                        Ver carrito
                    </Link>
                </div>
            )}
        </section>
    );
}
