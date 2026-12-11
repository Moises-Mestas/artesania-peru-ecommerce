import { Head, Link } from '@inertiajs/react';
import { catalog } from '@/routes/shop';

type PhotoCredit = {
    file: string;
    title: string;
    source: string;
    author: string;
    license: string;
    licenseUrl: string;
    sourceResized: boolean;
};

export default function DemoCredits({ photos }: { photos: PhotoCredit[] }) {
    return (
        <section className="shop-wrap max-w-4xl space-y-5 py-8 md:py-12">
            <Head title="Créditos de la demostración" />
            <Link href={catalog()} className="shop-link text-sm">
                Volver al catálogo
            </Link>
            <h1 className="shop-serif text-4xl md:text-5xl">
                Créditos de las fotografías
            </h1>
            <p className="shop-muted max-w-prose">
                Las fotografías son referencias culturales. Incluyen piezas de
                colecciones históricas y ejemplos artesanales. Los precios y las
                variantes corresponden a la demostración.
            </p>
            <ol className="shop-line divide-y border-y">
                {photos.map((photo) => (
                    <li key={photo.file} className="space-y-1 py-3 text-sm">
                        <a
                            className="shop-link font-medium break-words"
                            href={photo.source}
                        >
                            {photo.title}
                        </a>
                        <p className="shop-muted break-words">
                            {photo.author} ·{' '}
                            <a className="shop-link" href={photo.licenseUrl}>
                                {photo.license}
                            </a>
                            {photo.sourceResized ? ' · Versión reescalada' : ''}
                        </p>
                    </li>
                ))}
            </ol>
        </section>
    );
}
