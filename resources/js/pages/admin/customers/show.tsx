import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { CustomerAddresses } from '@/components/customer-addresses';
import InputError from '@/components/input-error';
import { InventoryPagination } from '@/components/inventory/inventory-ui';
import {
    orderLabels,
    purchaseDate,
    soles,
} from '@/components/purchase/purchase-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, update } from '@/routes/admin/customers';
import {
    destroy,
    store,
    update as updateAddress,
} from '@/routes/admin/customers/addresses';
import { show } from '@/routes/admin/orders';
import type { InventoryPage } from '@/types/inventory';
import type { Address, Order } from '@/types/purchase';
import type { Customer } from './index';

export default function CustomerDetail({
    customer,
    addresses,
    orders,
}: {
    customer: Omit<Customer, 'orders_count'>;
    addresses: Address[];
    orders: InventoryPage<
        Pick<Order, 'id' | 'code' | 'status' | 'created_at' | 'total' | 'phone'>
    >;
}) {
    const form = useForm({ name: customer.name });
    function save(event: FormEvent) {
        event.preventDefault();
        form.patch(update(customer.id).url, { preserveScroll: true });
    }

    return (
        <section className="mx-auto w-full max-w-5xl space-y-5 p-4 sm:p-7">
            <Head title={customer.name} />
            <CatalogHeading title={customer.name} description={customer.email}>
                <Button variant="outline" asChild>
                    <Link href={index()}>Volver a clientes</Link>
                </Button>
            </CatalogHeading>
            <form
                onSubmit={save}
                className="space-y-3 rounded-xl border bg-card p-4 sm:p-5"
            >
                <h2 className="font-semibold">Perfil</h2>
                <p className="text-sm text-muted-foreground">
                    {customer.email_verified_at
                        ? 'Correo verificado'
                        : 'Correo pendiente de verificación'}
                </p>
                <label className="grid max-w-sm gap-1 text-sm">
                    Nombre
                    <Input
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        required
                        maxLength={120}
                    />
                    <InputError message={form.errors.name} />
                </label>
                <Button disabled={form.processing || !form.isDirty}>
                    Guardar perfil
                </Button>
            </form>
            <CustomerAddresses
                addresses={addresses}
                createUrl={store(customer.id).url}
                updateUrl={(id) =>
                    updateAddress({ customer: customer.id, address: id }).url
                }
                deleteUrl={(id) =>
                    destroy({ customer: customer.id, address: id }).url
                }
            />
            <section className="rounded-xl border bg-card">
                <h2 className="border-b p-4 font-semibold">
                    Historial de compras
                </h2>
                <ul className="divide-y">
                    {orders.data.map((order) => (
                        <li key={order.id}>
                            <Link
                                href={show(order.code)}
                                className="flex flex-wrap justify-between gap-2 p-4 text-sm hover:bg-muted/60"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium break-all">
                                        {order.code}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {purchaseDate(order.created_at)} ·{' '}
                                        {order.phone}
                                    </p>
                                </div>
                                <p>
                                    {orderLabels[order.status]} ·{' '}
                                    {soles(order.total)}
                                </p>
                            </Link>
                        </li>
                    ))}
                </ul>
                {!orders.data.length && (
                    <p className="p-4 text-sm text-muted-foreground">
                        Aún no hay pedidos asociados.
                    </p>
                )}
                <InventoryPagination page={orders} label="Pedidos" />
            </section>
        </section>
    );
}
