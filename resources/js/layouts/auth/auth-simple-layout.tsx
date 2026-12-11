import { Link, usePage } from '@inertiajs/react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { business } = usePage().props;
    return (
        <main
            id="contenido-principal"
            tabIndex={-1}
            className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-4 sm:p-6 md:p-10"
        >
            <div className="w-full max-w-md rounded-2xl border bg-card p-5 sm:p-8">
                <div className="flex flex-col gap-6">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex items-center gap-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-ring"
                            aria-label={business.name + ', inicio de la tienda'}
                        >
                            {business.logo_url ? (
                                <img
                                    className="size-9 object-contain"
                                    src={business.logo_url}
                                    alt=""
                                />
                            ) : (
                                <span
                                    className="grid size-8 place-items-center rounded-full bg-primary text-primary-foreground"
                                    aria-hidden
                                >
                                    ◆
                                </span>
                            )}
                            <span className="min-w-0 wrap-anywhere">
                                {business.name}
                            </span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </main>
    );
}
