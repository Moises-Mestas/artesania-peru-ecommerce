import { Head } from '@inertiajs/react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { CustomerAddresses } from '@/components/customer-addresses';
import { destroy, store, update } from '@/routes/customer/addresses';
import type { Address } from '@/types/purchase';

export default function Addresses({ addresses }: { addresses: Address[] }) {
    return (
        <section className="mx-auto w-full max-w-4xl space-y-5 p-4 sm:p-7">
            <Head title="Mis direcciones" />
            <CatalogHeading
                title="Mis direcciones"
                description="Administra las direcciones que puedes usar en el checkout."
            />
            <CustomerAddresses
                addresses={addresses}
                createUrl={store().url}
                updateUrl={(id) => update(id).url}
                deleteUrl={(id) => destroy(id).url}
            />
        </section>
    );
}
