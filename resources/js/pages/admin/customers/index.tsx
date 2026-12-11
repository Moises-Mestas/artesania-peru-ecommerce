import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { InventoryPagination } from '@/components/inventory/inventory-ui';
import { purchaseDate } from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/admin/customers';
import type { InventoryPage } from '@/types/inventory';

export type Customer = {
    id: number;
    name: string;
    email: string;
    created_at: string;
    email_verified_at: string | null;
    orders_count: number;
};

export default function Customers({
    customers,
    q,
}: {
    customers: InventoryPage<Customer>;
    q: string;
}) {
    const form = useForm({ q });
    function search(event: FormEvent) {
        event.preventDefault();
        form.get(index().url);
    }

    return (
        <section className="mx-auto w-full max-w-6xl space-y-5 p-4 sm:p-7">
            <Head title="Clientes" />
            <CatalogHeading
                title="Clientes"
                description="Consulta contactos, direcciones y pedidos."
            />
            <form
                onSubmit={search}
                className="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4"
            >
                <label className="grid min-w-0 flex-1 gap-1 text-sm sm:max-w-sm">
                    Nombre o correo electrónico
                    <Input
                        type="search"
                        value={form.data.q}
                        maxLength={120}
                        onChange={(event) =>
                            form.setData('q', event.target.value)
                        }
                    />
                </label>
                <Button disabled={form.processing}>Buscar</Button>
            </form>
            <div className="rounded-xl border bg-card">
                <ul className="divide-y">
                    {customers.data.map((customer) => (
                        <li key={customer.id}>
                            <Link
                                href={show(customer.id)}
                                className="grid gap-1 p-4 hover:bg-muted/60 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-3"
                            >
                                <div className="min-w-0 break-words">
                                    <p className="font-medium">
                                        {customer.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {customer.email}
                                    </p>
                                </div>
                                <div className="text-sm sm:text-right">
                                    <p>{customer.orders_count} pedidos</p>
                                    <p className="text-muted-foreground">
                                        Desde{' '}
                                        {purchaseDate(customer.created_at)}
                                    </p>
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
                {!customers.data.length && (
                    <p className="p-5 text-sm text-muted-foreground">
                        No hay clientes para esta búsqueda.
                    </p>
                )}
                <InventoryPagination page={customers} label="Clientes" />
            </div>
        </section>
    );
}
