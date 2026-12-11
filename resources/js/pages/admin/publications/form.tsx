import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Image } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { FormEvent } from 'react';
import {
    CatalogField,
    CatalogHeading,
    CatalogSelect,
} from '@/components/catalog/catalog-ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes/admin';
import { index, store, update } from '@/routes/admin/publications';
import type {
    PublicationDetails,
    PublicationStatus,
    PublicationType,
} from '@/types/store';

type Fields = {
    type: PublicationType;
    status: PublicationStatus;
    title: string;
    description: string;
    link_url: string;
    image: File | null;
    image_alt: string;
    position: string;
    starts_at: string;
    ends_at: string;
    remove_image: boolean;
};

function Preview({
    current,
    file,
}: {
    current: string | null;
    file: File | null;
}) {
    const element = useRef<HTMLImageElement>(null);
    useEffect(() => {
        if (!file || !element.current) {
            return;
        }

        const url = URL.createObjectURL(file);
        element.current.src = url;

        return () => URL.revokeObjectURL(url);
    }, [file]);

    return (
        <img
            className="aspect-[4/3] w-full rounded-md border object-contain"
            alt="Vista previa"
            ref={element}
            src={file ? undefined : (current ?? undefined)}
        />
    );
}

export default function PublicationForm({
    publication,
}: {
    publication: PublicationDetails | null;
}) {
    const form = useForm<Fields>({
        type: publication?.type ?? 'banner',
        status: publication?.status ?? 'draft',
        title: publication?.title ?? '',
        description: publication?.description ?? '',
        link_url: publication?.link_url ?? '',
        image: null,
        image_alt: publication?.image_alt ?? '',
        position: String(publication?.position ?? 0),
        starts_at: publication?.starts_at ?? '',
        ends_at: publication?.ends_at ?? '',
        remove_image: false,
    });
    const title = publication ? 'Editar publicación' : 'Nueva publicación';
    const current = form.data.remove_image
        ? null
        : (publication?.image_url ?? null);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            ...(publication ? { _method: 'put' } : {}),
        }));
        form.post(publication ? update(publication.id).url : store().url, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title={title} />
            <CatalogHeading
                title={title}
                description="Edita el contenido y el período en que aparecerá en la tienda."
            >
                <Button asChild variant="outline">
                    <Link href={index()}>
                        <ArrowLeft />
                        Volver al listado
                    </Link>
                </Button>
            </CatalogHeading>

            <form onSubmit={submit} className="space-y-5">
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(16rem,1fr)]">
                    <div className="space-y-4 rounded-xl border bg-card p-4 sm:p-5">
                        <h2 className="font-semibold">Contenido</h2>
                        <CatalogField
                            id="publication-title"
                            label="Título"
                            error={form.errors.title}
                        >
                            <Input
                                id="publication-title"
                                required
                                maxLength={140}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                            />
                        </CatalogField>
                        <CatalogField
                            id="publication-description"
                            label="Descripción"
                            error={form.errors.description}
                        >
                            <textarea
                                id="publication-description"
                                rows={5}
                                maxLength={3000}
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="resize-y rounded-md border border-input bg-background p-2.5 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                            />
                        </CatalogField>
                        <CatalogField
                            id="publication-link"
                            label="Enlace"
                            error={form.errors.link_url}
                        >
                            <Input
                                id="publication-link"
                                placeholder="/catalogo o https://…"
                                maxLength={2048}
                                value={form.data.link_url}
                                onChange={(event) =>
                                    form.setData('link_url', event.target.value)
                                }
                            />
                        </CatalogField>
                        <CatalogField
                            id="publication-image"
                            label="Imagen"
                            error={form.errors.image}
                        >
                            <Input
                                id="publication-image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(event) => {
                                    form.setData({
                                        ...form.data,
                                        image:
                                            event.currentTarget.files?.[0] ??
                                            null,
                                        remove_image: false,
                                    });
                                }}
                            />
                            <p className="text-xs text-muted-foreground">
                                JPG, PNG o WebP de hasta 5 MB. Los banners
                                publicados necesitan una imagen.
                            </p>
                            {current || form.data.image ? (
                                <Preview
                                    current={current}
                                    file={form.data.image}
                                />
                            ) : (
                                <div className="grid min-h-28 place-items-center rounded-md border border-dashed text-muted-foreground">
                                    <Image className="size-6" aria-hidden />
                                </div>
                            )}
                        </CatalogField>
                        {publication?.image_url && !form.data.image && (
                            <Label
                                htmlFor="publication-remove"
                                className="w-fit"
                            >
                                <input
                                    id="publication-remove"
                                    type="checkbox"
                                    checked={form.data.remove_image}
                                    onChange={(event) =>
                                        form.setData(
                                            'remove_image',
                                            event.target.checked,
                                        )
                                    }
                                />
                                Quitar imagen actual
                            </Label>
                        )}
                        <InputError message={form.errors.remove_image} />
                        <CatalogField
                            id="publication-alt"
                            label="Texto alternativo de la imagen"
                            error={form.errors.image_alt}
                        >
                            <Input
                                id="publication-alt"
                                maxLength={180}
                                value={form.data.image_alt}
                                onChange={(event) =>
                                    form.setData(
                                        'image_alt',
                                        event.target.value,
                                    )
                                }
                            />
                        </CatalogField>
                    </div>

                    <div className="space-y-4 rounded-xl border bg-card p-4 sm:p-5">
                        <h2 className="font-semibold">Publicación</h2>
                        <CatalogField
                            id="publication-type"
                            label="Tipo"
                            error={form.errors.type}
                        >
                            <CatalogSelect
                                id="publication-type"
                                value={form.data.type}
                                onChange={(event) =>
                                    form.setData(
                                        'type',
                                        event.target.value as PublicationType,
                                    )
                                }
                            >
                                <option value="banner">Banner</option>
                                <option value="announcement">Anuncio</option>
                                <option value="promotion">Promoción</option>
                            </CatalogSelect>
                        </CatalogField>
                        <CatalogField
                            id="publication-state"
                            label="Estado"
                            error={form.errors.status}
                        >
                            <CatalogSelect
                                id="publication-state"
                                value={form.data.status}
                                onChange={(event) =>
                                    form.setData(
                                        'status',
                                        event.target.value as PublicationStatus,
                                    )
                                }
                            >
                                <option value="draft">Borrador</option>
                                <option value="published">Publicada</option>
                                <option value="inactive">Inactiva</option>
                            </CatalogSelect>
                        </CatalogField>
                        <CatalogField
                            id="publication-order"
                            label="Orden"
                            error={form.errors.position}
                        >
                            <Input
                                id="publication-order"
                                required
                                type="number"
                                min="0"
                                max="999999"
                                value={form.data.position}
                                onChange={(event) =>
                                    form.setData('position', event.target.value)
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Los números menores aparecen primero.
                            </p>
                        </CatalogField>
                        <CatalogField
                            id="publication-start"
                            label="Inicio (hora de Lima)"
                            error={form.errors.starts_at}
                        >
                            <Input
                                id="publication-start"
                                type="datetime-local"
                                value={form.data.starts_at}
                                onChange={(event) =>
                                    form.setData(
                                        'starts_at',
                                        event.target.value,
                                    )
                                }
                            />
                        </CatalogField>
                        <CatalogField
                            id="publication-end"
                            label="Fin (hora de Lima)"
                            error={form.errors.ends_at}
                        >
                            <Input
                                id="publication-end"
                                type="datetime-local"
                                value={form.data.ends_at}
                                onChange={(event) =>
                                    form.setData('ends_at', event.target.value)
                                }
                            />
                        </CatalogField>
                    </div>
                </div>
                <div className="flex flex-wrap items-center justify-end gap-3 border-t pt-4">
                    {form.progress && (
                        <span className="text-sm text-muted-foreground">
                            Subiendo {form.progress.percentage}%
                        </span>
                    )}
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? 'Guardando…' : 'Guardar publicación'}
                    </Button>
                </div>
            </form>
        </section>
    );
}

PublicationForm.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Publicaciones', href: index() },
    ],
};
