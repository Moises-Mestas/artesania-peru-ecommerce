import { Head, Link, router } from '@inertiajs/react';
import { Image, Megaphone, Plus } from 'lucide-react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes/admin';
import { create, destroy, edit, index } from '@/routes/admin/publications';
import type { Paged, PublicationRow, PublicationType } from '@/types/store';

const types = {
    banner: 'Banner',
    announcement: 'Anuncio',
    promotion: 'Promoción',
} satisfies Record<PublicationType, string>;

const visibility = {
    visible: 'Visible',
    scheduled: 'Programada',
    expired: 'Finalizada',
    draft: 'Borrador',
    inactive: 'Inactiva',
};

export default function PublicationsIndex({
    publications,
}: {
    publications: Paged<PublicationRow>;
}) {
    function remove(publication: PublicationRow) {
        if (window.confirm('¿Eliminar «' + publication.title + '»?')) {
            router.delete(destroy(publication.id).url, {
                preserveScroll: true,
            });
        }
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title="Publicaciones comerciales" />
            <CatalogHeading
                title="Publicaciones"
                description="Gestiona los banners, anuncios y promociones de la tienda pública."
            >
                <Button asChild>
                    <Link href={create()}>
                        <Plus />
                        Nueva publicación
                    </Link>
                </Button>
            </CatalogHeading>
            <div className="overflow-hidden rounded-xl border bg-card">
                <div className="flex items-center justify-between gap-2 border-b p-4">
                    <h2 className="font-semibold">Contenido de la tienda</h2>
                    <span className="text-sm text-muted-foreground">
                        {publications.total} publicaciones
                    </span>
                </div>
                {publications.data.length ? (
                    <ul className="divide-y">
                        {publications.data.map((publication) => (
                            <li
                                key={publication.id}
                                className="grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
                            >
                                <div className="flex min-w-0 gap-3">
                                    {publication.image_url ? (
                                        <img
                                            src={publication.image_url}
                                            alt=""
                                            className="size-12 shrink-0 rounded-md border object-cover sm:size-14"
                                        />
                                    ) : (
                                        <span className="grid size-12 shrink-0 place-items-center rounded-md border bg-muted sm:size-14">
                                            <Image
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                        </span>
                                    )}
                                    <div className="min-w-0 space-y-0.5">
                                        <Link
                                            href={edit(publication.id)}
                                            className="block font-medium break-words hover:underline"
                                        >
                                            {publication.title}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            {types[publication.type]} · Orden{' '}
                                            {publication.position}
                                        </p>
                                        {(publication.starts_at ||
                                            publication.ends_at) && (
                                            <p className="text-xs text-muted-foreground">
                                                {publication.starts_at?.replace(
                                                    'T',
                                                    ' ',
                                                ) ?? 'Sin inicio'}{' '}
                                                →{' '}
                                                {publication.ends_at?.replace(
                                                    'T',
                                                    ' ',
                                                ) ?? 'Sin fin'}{' '}
                                                · Lima
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span
                                        className={
                                            publication.visibility === 'visible'
                                                ? 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200'
                                                : 'rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground'
                                        }
                                    >
                                        {visibility[publication.visibility]}
                                    </span>
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={edit(publication.id)}>
                                            Editar
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => remove(publication)}
                                    >
                                        Eliminar
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <div className="grid justify-items-center gap-2 p-10 text-center text-sm text-muted-foreground">
                        <Megaphone className="size-6" aria-hidden />
                        Aún no hay publicaciones comerciales.
                    </div>
                )}
                {publications.last_page > 1 && (
                    <nav
                        className="flex flex-wrap items-center justify-between gap-2 border-t p-4"
                        aria-label="Páginas de publicaciones"
                    >
                        <span className="text-sm text-muted-foreground">
                            Página {publications.current_page} de{' '}
                            {publications.last_page}
                        </span>
                        <div className="flex gap-2">
                            {publications.prev_page_url && (
                                <Button asChild size="sm" variant="outline">
                                    <Link href={publications.prev_page_url}>
                                        Anterior
                                    </Link>
                                </Button>
                            )}
                            {publications.next_page_url && (
                                <Button asChild size="sm" variant="outline">
                                    <Link href={publications.next_page_url}>
                                        Siguiente
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </nav>
                )}
            </div>
        </section>
    );
}

PublicationsIndex.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Publicaciones', href: index() },
    ],
};
