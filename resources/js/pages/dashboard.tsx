import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { dashboard } from '@/routes/customer';
import { edit } from '@/routes/profile';

export default function Dashboard() {
    return (
        <section className="space-y-5 p-6">
            <Head title="Panel de cliente" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Panel de cliente
            </h1>
            <div className="flex flex-wrap gap-3">
                <Button asChild variant="outline">
                    <Link href={edit()}>Editar mi perfil</Link>
                </Button>
                <Button asChild>
                    <Link href={home()}>Explorar la tienda</Link>
                </Button>
            </div>
        </section>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Mi panel', href: dashboard() }],
};
