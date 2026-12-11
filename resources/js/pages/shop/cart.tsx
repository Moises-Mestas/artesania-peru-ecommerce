import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Image,
    ShoppingBag,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    PurchaseSteps,
    soles,
    Totals,
} from '@/components/purchase/purchase-ui';
import { catalog } from '@/routes/shop';
import { destroy, update } from '@/routes/shop/cart';
import { show as checkout } from '@/routes/shop/checkout';
import { show as showProduct } from '@/routes/shop/products';
import type { CartLine, Quote } from '@/types/purchase';

function Line({ line }: { line: CartLine }) {
    const form = useForm({
        quantity: String(line.quantity),
        variant_id: line.variant_id === null ? '' : String(line.variant_id),
    });
    const errorId = 'cart-error-' + line.id;
    const error = form.errors.quantity ?? form.errors.variant_id;
    const limit =
        form.data.variant_id === String(line.variant_id ?? '') &&
        line.available > 0
            ? Math.min(line.available, 999)
            : 999;

    function save(event: FormEvent) {
        event.preventDefault();
        form.patch(update(line.id).url, { preserveScroll: true });
    }

    return (
        <li className="shop-line grid gap-4 border-b py-4 last:border-0 sm:p-4 lg:grid-cols-[minmax(0,1fr)_minmax(12rem,0.8fr)]">
            <div className="grid min-w-0 grid-cols-[4.25rem_minmax(0,1fr)] gap-3 sm:grid-cols-[5rem_minmax(0,1fr)]">
                <div className="shop-panel grid aspect-square place-items-center overflow-hidden rounded-md">
                    {line.photo_url ? (
                        <img
                            src={line.photo_url}
                            alt=""
                            loading="lazy"
                            className="size-full object-cover"
                        />
                    ) : (
                        <Image className="shop-muted size-5" aria-hidden />
                    )}
                </div>
                <div className="min-w-0">
                    <Link
                        href={showProduct(line.product_id)}
                        className="shop-link font-semibold wrap-anywhere"
                    >
                        {line.name}
                    </Link>
                    <p className="shop-muted mt-0.5 text-sm wrap-anywhere">
                        {line.variant ?? line.sku}
                    </p>
                    <p className="mt-1 font-semibold tabular-nums">
                        {soles(line.unit_price * line.quantity)}
                    </p>
                    <p className="shop-muted text-xs tabular-nums">
                        {soles(line.unit_price)} por unidad
                    </p>
                    {!line.ready && (
                        <p className="mt-2 text-sm font-medium text-[var(--shop-accent)]">
                            Revisa la variante y la cantidad, o retira esta
                            pieza.
                        </p>
                    )}
                </div>
            </div>
            <form
                onSubmit={save}
                aria-busy={form.processing}
                className="grid min-w-0 content-start gap-2"
            >
                <div className="flex flex-wrap items-end gap-2">
                    {line.variants.length > 0 && (
                        <label className="min-w-0 flex-[1_1_8rem] text-sm">
                            Variante
                            <select
                                className="shop-input mt-1"
                                value={form.data.variant_id}
                                aria-invalid={Boolean(form.errors.variant_id)}
                                aria-describedby={error ? errorId : undefined}
                                onChange={(event) =>
                                    form.setData(
                                        'variant_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="" disabled>
                                    Selecciona
                                </option>
                                {line.variants.map((variant) => (
                                    <option key={variant.id} value={variant.id}>
                                        {variant.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    <label className="w-20 text-sm">
                        Unidades
                        <input
                            className="shop-input mt-1"
                            type="number"
                            min="1"
                            max={limit}
                            required
                            aria-invalid={Boolean(form.errors.quantity)}
                            aria-describedby={error ? errorId : undefined}
                            value={form.data.quantity}
                            onChange={(event) =>
                                form.setData('quantity', event.target.value)
                            }
                        />
                    </label>
                </div>
                <InputError id={errorId} message={error} />
                <div className="flex flex-wrap gap-2">
                    <button
                        type="submit"
                        className="shop-btn shop-btn-secondary"
                        disabled={!form.isDirty || form.processing}
                    >
                        {form.processing && form.isDirty
                            ? 'Actualizando…'
                            : 'Actualizar'}
                    </button>
                    <button
                        type="button"
                        className="shop-link inline-flex min-h-11 items-center gap-1.5 px-2 text-sm"
                        aria-label={'Quitar ' + line.name}
                        disabled={form.processing}
                        onClick={() =>
                            form.delete(destroy(line.id).url, {
                                preserveScroll: true,
                            })
                        }
                    >
                        <Trash2 size={16} aria-hidden /> Quitar
                    </button>
                </div>
            </form>
        </li>
    );
}

export default function Cart({ quote }: { quote: Quote }) {
    const { auth } = usePage().props;
    const units = quote.lines.reduce((sum, line) => sum + line.quantity, 0);

    return (
        <section className="shop-wrap space-y-6 py-7 md:py-11">
            <Head title="Carrito" />
            <header className="shop-line flex flex-wrap items-end justify-between gap-3 border-b pb-5">
                <div className="space-y-2">
                    <PurchaseSteps current="cart" />
                    <h1 className="shop-serif text-4xl md:text-6xl">
                        Tu carrito
                    </h1>
                    {units > 0 && (
                        <p className="shop-muted text-sm" aria-live="polite">
                            {units} {units === 1 ? 'pieza' : 'piezas'}
                        </p>
                    )}
                </div>
                <Link
                    href={catalog()}
                    className="shop-link inline-flex min-h-11 items-center gap-2 text-sm"
                >
                    <ArrowLeft className="size-4" aria-hidden /> Seguir
                    explorando
                </Link>
            </header>
            {quote.lines.length ? (
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_23rem]">
                    <ul
                        className="shop-surface px-3"
                        aria-label="Piezas del carrito"
                    >
                        {quote.lines.map((line) => (
                            <Line
                                key={
                                    line.id +
                                    ':' +
                                    line.quantity +
                                    ':' +
                                    line.variant_id
                                }
                                line={line}
                            />
                        ))}
                    </ul>
                    <aside
                        className="shop-summary space-y-4 p-4 sm:p-5"
                        aria-labelledby="cart-summary"
                    >
                        <h2 id="cart-summary" className="shop-serif text-2xl">
                            Resumen de compra
                        </h2>
                        <Totals {...quote} estimated />
                        {!quote.ready ? (
                            <p
                                className="text-sm font-medium text-[var(--shop-accent)]"
                                role="status"
                            >
                                Resuelve las incidencias de las piezas para
                                continuar.
                            </p>
                        ) : auth.user?.role !== 'administrator' ? (
                            <>
                                <Link
                                    className="shop-btn w-full"
                                    href={checkout()}
                                >
                                    Continuar a la compra{' '}
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden
                                    />
                                </Link>
                                {!auth.user && (
                                    <p className="shop-muted text-sm">
                                        Ingresa a tu cuenta para completar el
                                        pedido.
                                    </p>
                                )}
                            </>
                        ) : null}
                    </aside>
                </div>
            ) : (
                <div className="shop-surface flex flex-col items-center gap-3 p-8 text-center sm:p-12">
                    <span className="shop-panel grid size-12 place-items-center rounded-full">
                        <ShoppingBag aria-hidden />
                    </span>
                    <h2 className="shop-serif text-2xl">
                        Tu carrito está vacío
                    </h2>
                    <Link className="shop-btn" href={catalog()}>
                        Explorar el catálogo
                    </Link>
                </div>
            )}
        </section>
    );
}
