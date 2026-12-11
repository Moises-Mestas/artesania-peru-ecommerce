import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Address } from '@/types/purchase';

const fields = [
    ['street', 'Calle y número', 180],
    ['district', 'Distrito', 80],
    ['province', 'Provincia', 80],
    ['region', 'Departamento', 80],
    ['reference', 'Referencia opcional', 180],
] as const;

function AddressEditor({
    address,
    url,
    deleteUrl,
}: {
    address?: Address;
    url: string;
    deleteUrl?: string;
}) {
    const form = useForm({
        street: address?.street ?? '',
        district: address?.district ?? '',
        province: address?.province ?? '',
        region: address?.region ?? '',
        reference: address?.reference ?? '',
    });

    function save(event: FormEvent) {
        event.preventDefault();
        form.submit(address ? 'patch' : 'post', url, {
            preserveScroll: true,
            onSuccess: () => {
                if (!address) {
                    form.reset();
                }
            },
        });
    }

    return (
        <form onSubmit={save} className="space-y-3">
            <div className="grid gap-3 sm:grid-cols-2">
                {fields.map(([key, label, maxLength]) => (
                    <label className="grid min-w-0 gap-1 text-sm" key={key}>
                        {label}
                        <Input
                            required={key !== 'reference'}
                            maxLength={maxLength}
                            value={form.data[key]}
                            onChange={(event) =>
                                form.setData(key, event.target.value)
                            }
                        />
                        <InputError message={form.errors[key]} />
                    </label>
                ))}
            </div>
            <div className="flex flex-wrap gap-2">
                <Button disabled={form.processing}>
                    {address ? 'Guardar cambios' : 'Guardar dirección'}
                </Button>
                {deleteUrl && (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => {
                            if (
                                window.confirm(
                                    '¿Eliminar esta dirección de la libreta?',
                                )
                            ) {
                                router.delete(deleteUrl, {
                                    preserveScroll: true,
                                });
                            }
                        }}
                    >
                        Eliminar
                    </Button>
                )}
            </div>
        </form>
    );
}

export function CustomerAddresses({
    addresses,
    createUrl,
    updateUrl,
    deleteUrl,
}: {
    addresses: Address[];
    createUrl: string;
    updateUrl: (id: number) => string;
    deleteUrl: (id: number) => string;
}) {
    return (
        <section className="space-y-3 rounded-xl border bg-card p-4 sm:p-5">
            <h2 className="font-semibold">Direcciones</h2>
            {addresses.map((address) => (
                <details
                    key={address.id}
                    className="space-y-3 rounded-lg border p-3"
                >
                    <summary className="cursor-pointer text-sm font-medium break-words">
                        {address.street} · {address.district}
                    </summary>
                    <AddressEditor
                        address={address}
                        url={updateUrl(address.id)}
                        deleteUrl={deleteUrl(address.id)}
                    />
                </details>
            ))}
            {!addresses.length && (
                <p className="text-sm text-muted-foreground">
                    No hay direcciones guardadas.
                </p>
            )}
            <details className="space-y-3 rounded-lg border p-3">
                <summary className="cursor-pointer text-sm font-medium">
                    Agregar dirección
                </summary>
                <AddressEditor url={createUrl} />
            </details>
        </section>
    );
}
