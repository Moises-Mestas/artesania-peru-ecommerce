import { Head, useForm } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    CatalogField,
    CatalogHeading,
    CatalogSelect,
} from '@/components/catalog/catalog-ui';
import { soles } from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/admin/delivery';
import type { Delivery } from '@/types/purchase';

export default function DeliveryMethods({ methods }: { methods: Delivery[] }) {
    const [editing, setEditing] = useState<number | null>(null);
    const form = useForm({
        name: '',
        type: 'pickup' as Delivery['type'],
        price: '0.00',
        active: true,
        instructions: '',
    });

    function choose(method?: Delivery) {
        setEditing(method?.id ?? null);
        form.clearErrors();
        form.setData({
            name: method?.name ?? '',
            type: method?.type ?? 'pickup',
            price: method ? (method.fee / 100).toFixed(2) : '0.00',
            active: method?.active ?? true,
            instructions: method?.instructions ?? '',
        });
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => choose() };
        if (editing !== null) {
            form.patch(update(editing).url, options);
        } else {
            form.post(store().url, options);
        }
    }

    return (
        <section className="mx-auto w-full max-w-6xl space-y-5 p-4 sm:p-7">
            <Head title="Modalidades de entrega" />
            <CatalogHeading
                title="Modalidades de entrega"
                description="Configura los costos y las instrucciones de envío o recojo que verá el cliente."
            />
            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,1fr)]">
                <div className="overflow-hidden rounded-xl border bg-card">
                    {methods.length ? (
                        <ul className="divide-y">
                            {methods.map((method) => (
                                <li
                                    key={method.id}
                                    className="flex items-center justify-between gap-2 p-4"
                                >
                                    <div className="min-w-0">
                                        <p className="font-semibold break-words">
                                            {method.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {method.type === 'pickup'
                                                ? 'Recojo'
                                                : 'Envío'}{' '}
                                            · {soles(method.fee)} ·{' '}
                                            {method.active
                                                ? 'Activa'
                                                : 'Inactiva'}
                                        </p>
                                    </div>
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        type="button"
                                        onClick={() => choose(method)}
                                        aria-label={'Editar ' + method.name}
                                    >
                                        <Pencil />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="p-7 text-center text-sm text-muted-foreground">
                            Registra la primera modalidad para habilitar los
                            pedidos.
                        </p>
                    )}
                </div>
                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-xl border bg-card p-4"
                >
                    <h2 className="font-semibold">
                        {editing ? 'Editar modalidad' : 'Nueva modalidad'}
                    </h2>
                    <CatalogField
                        id="delivery-name"
                        label="Nombre"
                        error={form.errors.name}
                    >
                        <Input
                            id="delivery-name"
                            required
                            maxLength={100}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </CatalogField>
                    <CatalogField
                        id="delivery-type"
                        label="Tipo"
                        error={form.errors.type}
                    >
                        <CatalogSelect
                            id="delivery-type"
                            value={form.data.type}
                            onChange={(event) =>
                                form.setData(
                                    'type',
                                    event.target.value as Delivery['type'],
                                )
                            }
                        >
                            <option value="pickup">Recojo</option>
                            <option value="shipping">Envío</option>
                        </CatalogSelect>
                    </CatalogField>
                    <CatalogField
                        id="delivery-price"
                        label="Costo (S/)"
                        error={form.errors.price}
                    >
                        <Input
                            id="delivery-price"
                            type="number"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            required
                            value={form.data.price}
                            onChange={(event) =>
                                form.setData('price', event.target.value)
                            }
                        />
                    </CatalogField>
                    <CatalogField
                        id="delivery-instructions"
                        label="Instrucciones para el cliente"
                        error={form.errors.instructions}
                    >
                        <textarea
                            id="delivery-instructions"
                            rows={3}
                            className="rounded-md border border-input bg-background p-2 text-sm"
                            maxLength={500}
                            value={form.data.instructions}
                            onChange={(event) =>
                                form.setData('instructions', event.target.value)
                            }
                        />
                    </CatalogField>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.active}
                            onChange={(event) =>
                                form.setData('active', event.target.checked)
                            }
                        />
                        Modalidad activa
                    </label>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={form.processing}>
                            Guardar modalidad
                        </Button>
                        {editing !== null && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => choose()}
                            >
                                Cancelar edición
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </section>
    );
}
