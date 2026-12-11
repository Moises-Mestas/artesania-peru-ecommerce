import { usePage } from '@inertiajs/react';

export default function AppLogo() {
    const { name, business } = usePage().props;

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                {business.logo_url ? (
                    <img
                        className="size-8 rounded-md bg-white object-contain"
                        src={business.logo_url}
                        alt=""
                    />
                ) : (
                    <span className="text-base" aria-hidden>
                        ◆
                    </span>
                )}
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {name === 'Laravel' ? 'Artesanía' : name}
                </span>
            </div>
        </>
    );
}
