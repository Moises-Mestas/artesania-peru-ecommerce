import { Head, usePage } from '@inertiajs/react';

export default function BusinessPage({
    about,
    policies,
}: {
    about: string | null;
    policies: {
        purchase_policy: string | null;
        returns_policy: string | null;
        privacy_policy: string | null;
    };
}) {
    const { business } = usePage().props;

    return (
        <section className="shop-wrap max-w-4xl space-y-7 py-9 md:py-14">
            <Head title={business.name} />
            <h1 className="shop-serif text-5xl break-words">{business.name}</h1>
            {about && (
                <p className="shop-muted leading-relaxed break-words whitespace-pre-wrap">
                    {about}
                </p>
            )}
            {(business.email || business.phone || business.location) && (
                <section className="shop-line space-y-2 border-t pt-5">
                    <h2 className="shop-serif text-3xl">Contacto</h2>
                    {business.location && <p>{business.location}</p>}
                    {business.email && (
                        <a
                            className="shop-link block break-all"
                            href={'mailto:' + business.email}
                        >
                            {business.email}
                        </a>
                    )}
                    {business.phone && (
                        <a
                            className="shop-link block"
                            href={
                                'tel:' + business.phone.replace(/[^+0-9]/g, '')
                            }
                        >
                            {business.phone}
                        </a>
                    )}
                </section>
            )}
            {(
                [
                    ['purchase_policy', 'Política de compra'],
                    ['returns_policy', 'Cambios y devoluciones'],
                    ['privacy_policy', 'Privacidad'],
                ] as const
            ).map(
                ([key, title]) =>
                    policies[key] && (
                        <section
                            className="shop-line space-y-2 border-t pt-5"
                            key={key}
                            id={key}
                        >
                            <h2 className="shop-serif text-3xl">{title}</h2>
                            <p className="shop-muted break-words whitespace-pre-wrap">
                                {policies[key]}
                            </p>
                        </section>
                    ),
            )}
        </section>
    );
}
