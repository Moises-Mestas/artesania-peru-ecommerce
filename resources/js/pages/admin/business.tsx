import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CatalogHeading } from '@/components/catalog/catalog-ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/admin/business';
import { about } from '@/routes/shop/business';
import type { Business } from '@/types/store';

const fields = [
    ['name', 'Nombre comercial', 'text', 100],
    ['email', 'Correo de contacto', 'email', 150],
    ['phone', 'Teléfono', 'tel', 32],
    ['location', 'Ubicación', 'text', 220],
    ['instagram', 'Instagram', 'url', 500],
    ['facebook', 'Facebook', 'url', 500],
    ['tiktok', 'TikTok', 'url', 500],
] as const;

const texts = [
    ['about', 'Presentación del negocio', 3000],
    ['purchase_policy', 'Política de compra', 12000],
    ['returns_policy', 'Política de cambios y devoluciones', 12000],
    ['privacy_policy', 'Política de privacidad', 12000],
] as const;

type Settings = Business & Record<(typeof texts)[number][0], string | null>;

export default function BusinessSettings({ settings }: { settings: Settings }) {
    const form = useForm({
        name: settings.name,
        email: settings.email ?? '',
        phone: settings.phone ?? '',
        location: settings.location ?? '',
        instagram: settings.instagram ?? '',
        facebook: settings.facebook ?? '',
        tiktok: settings.tiktok ?? '',
        about: settings.about ?? '',
        purchase_policy: settings.purchase_policy ?? '',
        returns_policy: settings.returns_policy ?? '',
        privacy_policy: settings.privacy_policy ?? '',
        remove_logo: false,
        logo: null as File | null,
    });

    function save(event: FormEvent) {
        event.preventDefault();
        form.post(update().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('logo', 'remove_logo'),
        });
    }

    return (
        <section className="mx-auto w-full max-w-5xl space-y-5 p-4 sm:p-7">
            <Head title="Configuración del negocio" />
            <CatalogHeading
                title="Configuración del negocio"
                description="Identidad, contacto y políticas de la tienda. La moneda es PEN."
            >
                <Button variant="outline" asChild>
                    <Link href={about()}>Ver página pública</Link>
                </Button>
            </CatalogHeading>
            <form onSubmit={save} className="space-y-5">
                <section className="space-y-3 rounded-xl border bg-card p-4 sm:p-5">
                    <h2 className="font-semibold">Identidad y contacto</h2>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {fields.map(([field, label, type, maxLength]) => (
                            <label
                                className="grid min-w-0 gap-1 text-sm"
                                key={field}
                            >
                                {label}
                                <Input
                                    type={type}
                                    required={field === 'name'}
                                    maxLength={maxLength}
                                    value={form.data[field]}
                                    onChange={(event) =>
                                        form.setData(field, event.target.value)
                                    }
                                />
                                <InputError message={form.errors[field]} />
                            </label>
                        ))}
                    </div>
                    {settings.logo_url && (
                        <img
                            src={settings.logo_url}
                            alt="Logotipo actual"
                            className="h-20 max-w-full object-contain"
                        />
                    )}
                    <label className="grid max-w-sm gap-1 text-sm">
                        Logotipo (JPG, PNG o WebP, hasta 2 MB)
                        <Input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'logo',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <InputError message={form.errors.logo} />
                    </label>
                    {settings.logo_url && (
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.remove_logo}
                                onChange={(event) =>
                                    form.setData(
                                        'remove_logo',
                                        event.target.checked,
                                    )
                                }
                            />
                            Quitar logotipo actual
                        </label>
                    )}
                </section>
                <section className="space-y-3 rounded-xl border bg-card p-4 sm:p-5">
                    <h2 className="font-semibold">Información comercial</h2>
                    {texts.map(([field, label, maxLength]) => (
                        <label className="grid gap-1 text-sm" key={field}>
                            {label}
                            <textarea
                                rows={4}
                                className="rounded-md border bg-background p-2"
                                maxLength={maxLength}
                                value={form.data[field]}
                                onChange={(event) =>
                                    form.setData(field, event.target.value)
                                }
                            />
                            <InputError message={form.errors[field]} />
                        </label>
                    ))}
                </section>
                <Button disabled={form.processing}>
                    Guardar configuración
                </Button>
            </form>
        </section>
    );
}
