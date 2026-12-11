import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Camera, Image, Plus, Star, Trash2 } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import {
    CatalogField,
    CatalogHeading,
    CatalogSelect,
    statuses,
} from '@/components/catalog/catalog-ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes/admin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { show as showInventory } from '@/routes/admin/inventory';
import { index, store, update } from '@/routes/admin/products';
import type {
    CategoryOption,
    ProductDetails,
    ProductStatus,
} from '@/types/catalog';

type PhotoDraft = { key: string; id?: number; url?: string; file?: File };
type VariantDraft = {
    key: string;
    id?: number;
    size: string;
    color: string;
    material: string;
    finish: string;
};
type ProductFields = {
    name: string;
    sku: string;
    description: string;
    category_id: string;
    price: string;
    promotional_price: string;
    status: ProductStatus;
    featured: boolean;
    version: number | null;
    variants: VariantDraft[];
    photos: PhotoDraft[];
};

type Props = {
    product: ProductDetails | null;
    categories: CategoryOption[];
    limits: { photos: number; variants: number };
};

const variantFields = [
    { name: 'size', label: 'Tamaño' },
    { name: 'color', label: 'Color' },
    { name: 'material', label: 'Material' },
    { name: 'finish', label: 'Acabado' },
] as const;

function PhotoPreview({ photo }: { photo: PhotoDraft }) {
    const element = useRef<HTMLImageElement>(null);

    useEffect(() => {
        if (!photo.file || !element.current) {
            return;
        }

        const image = element.current;
        const url = URL.createObjectURL(photo.file);
        image.src = url;

        return () => URL.revokeObjectURL(url);
    }, [photo.file]);

    return (
        <img
            ref={element}
            src={photo.url}
            alt=""
            className="aspect-square w-full rounded-t-lg bg-muted object-cover"
        />
    );
}

export default function ProductFormPage(props: Props) {
    return (
        <ProductEditor
            key={
                props.product
                    ? props.product.id + ':' + props.product.version
                    : 'new'
            }
            {...props}
        />
    );
}

function ProductEditor({ product, categories, limits }: Props) {
    const form = useForm<ProductFields>({
        name: product?.name ?? '',
        sku: product?.sku ?? '',
        description: product?.description ?? '',
        category_id: product ? String(product.category_id) : '',
        price: product?.price ?? '',
        promotional_price: product?.promotional_price ?? '',
        status: product?.status ?? 'draft',
        featured: product?.featured ?? false,
        version: product?.version ?? null,
        variants:
            product?.variants.map((variant) => ({
                key: 'variant-' + variant.id,
                id: variant.id,
                size: variant.size ?? '',
                color: variant.color ?? '',
                material: variant.material ?? '',
                finish: variant.finish ?? '',
            })) ?? [],
        photos:
            product?.photos.map((photo) => ({
                ...photo,
                key: 'photo-' + photo.id,
            })) ?? [],
    });
    const title = product ? 'Editar producto' : 'Nuevo producto';
    const photoErrors = Object.entries(form.errors).filter(
        ([field]) => field === 'photos' || field.startsWith('photos.'),
    );

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform(({ photos, variants, version, ...fields }) => ({
            ...fields,
            ...(product ? { version, _method: 'put' } : {}),
            variants: variants.map(({ id, size, color, material, finish }) => ({
                id,
                size,
                color,
                material,
                finish,
            })),
            photos: photos.map((photo) =>
                photo.file ? { file: photo.file } : { id: photo.id },
            ),
        }));
        form.post(product ? update(product.id).url : store().url, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    function addVariant() {
        form.setData('variants', [
            ...form.data.variants,
            {
                key: crypto.randomUUID(),
                size: '',
                color: '',
                material: '',
                finish: '',
            },
        ]);
    }

    function addPhotos(event: ChangeEvent<HTMLInputElement>) {
        const incoming = Array.from(event.currentTarget.files ?? []);
        const available = limits.photos - form.data.photos.length;
        event.currentTarget.value = '';

        if (incoming.length > available) {
            form.setError(
                'photos',
                'Puedes añadir hasta ' + available + ' fotografías más.',
            );
            return;
        }

        form.clearErrors('photos');
        form.setData('photos', [
            ...form.data.photos,
            ...incoming.map((file) => ({ file, key: crypto.randomUUID() })),
        ]);
    }

    return (
        <section className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-7">
            <Head title={title} />
            <CatalogHeading
                title={title}
                description="Configura la ficha, los precios y la publicación de la artesanía."
            >
                <div className="flex flex-wrap gap-2">
                    <Button asChild variant="outline">
                        <Link href={index()}>
                            <ArrowLeft />
                            Volver al listado
                        </Link>
                    </Button>
                    {product && (
                        <Button asChild variant="outline">
                            <Link href={showInventory(product.id)}>
                                Ver existencias
                            </Link>
                        </Button>
                    )}
                </div>
            </CatalogHeading>
            {form.errors.version && (
                <div
                    role="alert"
                    className="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive"
                >
                    {form.errors.version}
                </div>
            )}
            {!categories.length && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/50 p-4 text-sm">
                    Crea una categoría para guardar este producto.
                    <Button asChild variant="outline" size="sm">
                        <Link href={categoriesIndex()}>Ir a categorías</Link>
                    </Button>
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
                    <div className="space-y-5">
                        <div className="space-y-4 rounded-xl border bg-card p-4 sm:p-5">
                            <h2 className="font-semibold">
                                Datos del producto
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <CatalogField
                                    id="product-name"
                                    label="Nombre"
                                    error={form.errors.name}
                                >
                                    <Input
                                        id="product-name"
                                        value={form.data.name}
                                        required
                                        maxLength={160}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </CatalogField>
                                <CatalogField
                                    id="product-sku"
                                    label="SKU"
                                    error={form.errors.sku}
                                >
                                    <Input
                                        id="product-sku"
                                        value={form.data.sku}
                                        required
                                        maxLength={64}
                                        onChange={(event) =>
                                            form.setData(
                                                'sku',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </CatalogField>
                            </div>
                            <CatalogField
                                id="product-category"
                                label="Categoría"
                                error={form.errors.category_id}
                            >
                                <CatalogSelect
                                    id="product-category"
                                    required
                                    value={form.data.category_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'category_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Selecciona una categoría
                                    </option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </CatalogSelect>
                            </CatalogField>
                            <CatalogField
                                id="product-description"
                                label="Descripción"
                                error={form.errors.description}
                            >
                                <textarea
                                    id="product-description"
                                    rows={5}
                                    value={form.data.description}
                                    required={form.data.status === 'active'}
                                    maxLength={10000}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                    className="resize-y rounded-md border border-input bg-background p-2.5 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                                />
                            </CatalogField>
                        </div>
                        <div className="space-y-4 rounded-xl border bg-card p-4 sm:p-5">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">Variantes</h2>
                                    <p className="text-sm text-muted-foreground">
                                        Combina tamaño, color o material cuando
                                        corresponda.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={
                                        form.data.variants.length >=
                                        limits.variants
                                    }
                                    onClick={addVariant}
                                >
                                    <Plus />
                                    Agregar variante
                                </Button>
                            </div>
                            <InputError message={form.errors.variants} />
                            {form.data.variants.map((variant, position) => (
                                <fieldset
                                    key={variant.key}
                                    className="grid gap-3 rounded-lg border p-3 sm:grid-cols-2 xl:grid-cols-4"
                                >
                                    <legend className="px-1 text-xs text-muted-foreground">
                                        Variante {position + 1}
                                    </legend>
                                    {variantFields.map(({ name, label }) => (
                                        <CatalogField
                                            id={variant.key + '-' + name}
                                            key={name}
                                            label={label}
                                            error={
                                                form.errors[
                                                    ('variants.' +
                                                        position +
                                                        '.' +
                                                        name) as keyof typeof form.errors
                                                ]
                                            }
                                        >
                                            <Input
                                                id={variant.key + '-' + name}
                                                value={variant[name]}
                                                maxLength={80}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'variants',
                                                        form.data.variants.map(
                                                            (item) =>
                                                                item.key ===
                                                                variant.key
                                                                    ? {
                                                                          ...item,
                                                                          [name]: event
                                                                              .target
                                                                              .value,
                                                                      }
                                                                    : item,
                                                        ),
                                                    )
                                                }
                                            />
                                        </CatalogField>
                                    ))}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="w-fit sm:col-span-3"
                                        onClick={() =>
                                            form.setData(
                                                'variants',
                                                form.data.variants.filter(
                                                    (item) =>
                                                        item.key !==
                                                        variant.key,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                        Quitar variante
                                    </Button>
                                </fieldset>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-5">
                        <div className="space-y-4 rounded-xl border bg-card p-4 sm:p-5">
                            <h2 className="font-semibold">
                                Precios y publicación
                            </h2>
                            <CatalogField
                                id="product-price"
                                label="Precio normal (S/)"
                                error={form.errors.price}
                            >
                                <Input
                                    id="product-price"
                                    type="number"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    required
                                    value={form.data.price}
                                    onChange={(event) =>
                                        form.setData(
                                            'price',
                                            event.target.value,
                                        )
                                    }
                                />
                            </CatalogField>
                            <CatalogField
                                id="product-promotion"
                                label="Precio promocional (S/)"
                                error={form.errors.promotional_price}
                            >
                                <Input
                                    id="product-promotion"
                                    type="number"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    value={form.data.promotional_price}
                                    onChange={(event) =>
                                        form.setData(
                                            'promotional_price',
                                            event.target.value,
                                        )
                                    }
                                />
                            </CatalogField>
                            <CatalogField
                                id="product-status"
                                label="Estado"
                                error={form.errors.status}
                            >
                                <CatalogSelect
                                    id="product-status"
                                    value={form.data.status}
                                    onChange={(event) =>
                                        form.setData(
                                            'status',
                                            event.target.value as ProductStatus,
                                        )
                                    }
                                >
                                    {Object.entries(statuses).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </CatalogSelect>
                            </CatalogField>
                            <Label
                                htmlFor="product-featured"
                                className="cursor-pointer rounded-lg border p-3"
                            >
                                <input
                                    id="product-featured"
                                    type="checkbox"
                                    className="size-4 accent-primary"
                                    checked={form.data.featured}
                                    onChange={(event) =>
                                        form.setData(
                                            'featured',
                                            event.target.checked,
                                        )
                                    }
                                />
                                <Star className="size-4" aria-hidden /> Producto
                                destacado
                            </Label>
                            <InputError message={form.errors.featured} />
                        </div>

                        <div className="space-y-3 rounded-xl border bg-card p-4 sm:p-5">
                            <h2 className="font-semibold">Fotografías</h2>
                            <p className="text-xs text-muted-foreground">
                                Hasta {limits.photos} imágenes JPG, PNG o WebP
                                de 5 MB cada una.
                            </p>
                            <label className="flex cursor-pointer flex-wrap items-center gap-2 rounded-lg border border-dashed p-3 text-sm font-medium focus-within:outline-2 focus-within:outline-ring hover:bg-muted/50">
                                <Camera className="size-4" aria-hidden />
                                Agregar fotografías
                                <input
                                    type="file"
                                    className="sr-only"
                                    multiple
                                    accept="image/jpeg,image/png,image/webp"
                                    disabled={
                                        form.data.photos.length >= limits.photos
                                    }
                                    onChange={addPhotos}
                                />
                            </label>
                            {photoErrors.map(([field, error]) => (
                                <InputError key={field} message={error} />
                            ))}
                            {form.data.photos.length ? (
                                <div className="grid grid-cols-2 gap-2">
                                    {form.data.photos.map((photo, position) => (
                                        <div
                                            key={photo.key}
                                            className="min-w-0 overflow-hidden rounded-lg border"
                                        >
                                            <PhotoPreview photo={photo} />
                                            <div className="flex flex-wrap items-center justify-between gap-1 p-1.5">
                                                {position === 0 ? (
                                                    <span className="px-1 text-xs font-medium">
                                                        Principal
                                                    </span>
                                                ) : (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={
                                                            'Elegir fotografía ' +
                                                            (position + 1) +
                                                            ' como principal'
                                                        }
                                                        title="Elegir como principal"
                                                        onClick={() =>
                                                            form.setData(
                                                                'photos',
                                                                [
                                                                    photo,
                                                                    ...form.data.photos.filter(
                                                                        (
                                                                            item,
                                                                        ) =>
                                                                            item.key !==
                                                                            photo.key,
                                                                    ),
                                                                ],
                                                            )
                                                        }
                                                    >
                                                        <Star />
                                                    </Button>
                                                )}
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={
                                                        'Quitar fotografía ' +
                                                        (position + 1)
                                                    }
                                                    onClick={() =>
                                                        form.setData(
                                                            'photos',
                                                            form.data.photos.filter(
                                                                (item) =>
                                                                    item.key !==
                                                                    photo.key,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="flex items-center gap-2 py-2 text-sm text-muted-foreground">
                                    <Image className="size-4" aria-hidden />
                                    Aún no hay fotografías.
                                </p>
                            )}
                        </div>
                    </div>
                </div>
                <div className="flex flex-wrap items-center justify-end gap-3 border-t pt-4">
                    {form.progress && (
                        <span className="text-sm text-muted-foreground">
                            Subiendo {form.progress.percentage}%
                        </span>
                    )}
                    <Button variant="outline" asChild>
                        <Link href={index()}>Cancelar</Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing || !categories.length}
                    >
                        {form.processing ? 'Guardando…' : 'Guardar producto'}
                    </Button>
                </div>
            </form>
        </section>
    );
}

ProductFormPage.layout = {
    breadcrumbs: [
        { title: 'Administración', href: dashboard() },
        { title: 'Productos', href: index() },
    ],
};
