import { Head, Link, router, useForm } from '@inertiajs/react';
import { Layers3, Pencil, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { CatalogField, CatalogHeading } from '@/components/catalog/catalog-ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes/admin';
import { destroy, index, store, update } from '@/routes/admin/categories';
import { index as products } from '@/routes/admin/products';
import type { Category } from '@/types/catalog';

export default function CategoriesIndex({
    categories,
}: {
    categories: Category[];
}) {
    const [editing, setEditing] = useState<Category | null>(null);
    const [deleteError, setDeleteError] = useState<string>();
    const editor = useRef<HTMLFormElement>(null);
    const form = useForm({ name: '', description: '' });

    function choose(category: Category | null) {
        setEditing(category);
        setDeleteError(undefined);
        form.clearErrors();
        form.setData({
            name: category?.name ?? '',
            description: category?.description ?? '',
        });

        if (category) {
            editor.current?.scrollIntoView({ block: 'nearest' });
        }
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => choose(null) };

        if (editing) {
            form.put(update(editing.id).url, options);
        } else {
            form.post(store().url, options);
        }
    }

    function remove(category: Category) {
        if (
            !window.confirm('¿Eliminar la categoría «' + category.name + '»?')
        ) {
            return;
        }

        setDeleteError(undefined);
        router.delete(destroy(category.id).url, {
            preserveScroll: true,
            onError: (errors) => setDeleteError(errors.category),
            onSuccess: () => {
                if (editing?.id === category.id) {
                    choose(null);
                }
            },
        });
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title="Categorías" />
            <CatalogHeading
                title="Categorías"
                description="Organiza las artesanías para que sea más fácil encontrarlas."
            >
                <Button variant="outline" asChild>
                    <Link href={products()}>Ver productos</Link>
                </Button>
            </CatalogHeading>
            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1.65fr)_minmax(16rem,1fr)]">
                <div className="overflow-hidden rounded-xl border bg-card">
                    <div className="border-b p-4">
                        <h2 className="font-semibold">
                            Categorías registradas
                        </h2>
                    </div>
                    <InputError message={deleteError} className="px-4 pt-2" />
                    {categories.length ? (
                        <ul className="divide-y">
                            {categories.map((category) => (
                                <li
                                    key={category.id}
                                    className="flex flex-wrap items-start justify-between gap-3 p-4"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium break-words">
                                            {category.name}
                                        </p>
                                        {category.description && (
                                            <p className="mt-0.5 text-sm break-words text-muted-foreground">
                                                {category.description}
                                            </p>
                                        )}
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {category.products_count}{' '}
                                            {category.products_count === 1
                                                ? 'producto'
                                                : 'productos'}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => choose(category)}
                                            aria-label={
                                                'Editar ' + category.name
                                            }
                                        >
                                            <Pencil />
                                        </Button>
                                        {category.products_count === 0 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => remove(category)}
                                                aria-label={
                                                    'Eliminar ' + category.name
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <div className="grid justify-items-center gap-2 p-10 text-center text-sm text-muted-foreground">
                            <Layers3 className="size-6" aria-hidden />
                            Crea una categoría para empezar a registrar
                            productos.
                        </div>
                    )}
                </div>
                <form
                    ref={editor}
                    onSubmit={submit}
                    onReset={() => choose(null)}
                    className="space-y-4 rounded-xl border bg-card p-4 sm:p-5"
                >
                    <h2 className="font-semibold">
                        {editing ? 'Editar categoría' : 'Nueva categoría'}
                    </h2>
                    <CatalogField
                        id="category-name"
                        label="Nombre"
                        error={form.errors.name}
                    >
                        <Input
                            id="category-name"
                            value={form.data.name}
                            maxLength={120}
                            required
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </CatalogField>
                    <CatalogField
                        id="category-description"
                        label="Descripción"
                        error={form.errors.description}
                    >
                        <textarea
                            id="category-description"
                            value={form.data.description}
                            maxLength={2000}
                            rows={3}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                            className="min-h-20 resize-y rounded-md border border-input bg-background p-2.5 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                        />
                    </CatalogField>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={form.processing}>
                            {editing ? 'Guardar cambios' : 'Crear categoría'}
                        </Button>
                        {editing && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => choose(null)}
                            >
                                Cancelar
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </section>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Categorías', href: index() },
    ],
};
