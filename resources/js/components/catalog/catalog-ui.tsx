import type { ComponentProps, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { ProductStatus } from '@/types/catalog';

export const statuses = {
    draft: 'Borrador',
    active: 'Activo',
    inactive: 'Inactivo',
} satisfies Record<ProductStatus, string>;

const statusStyles: Record<ProductStatus, string> = {
    draft: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    active: 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    inactive: 'bg-muted text-muted-foreground',
};

export function StatusBadge({ status }: { status: ProductStatus }) {
    return (
        <span
            className={cn(
                'inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-medium',
                statusStyles[status],
            )}
        >
            {statuses[status]}
        </span>
    );
}

export function CatalogHeading({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-col justify-between gap-4 border-b pb-5 sm:flex-row sm:items-end">
            <div className="min-w-0 space-y-1">
                <h1 className="text-3xl font-semibold tracking-tight wrap-anywhere sm:text-4xl">
                    {title}
                </h1>
                <p className="max-w-2xl text-sm text-muted-foreground">
                    {description}
                </p>
            </div>
            {children}
        </header>
    );
}

export function CatalogField({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

export function CatalogSelect({
    className,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'h-9 w-full min-w-0 rounded-md border border-input bg-background px-2.5 text-sm focus-visible:outline-2 focus-visible:outline-ring',
                className,
            )}
            {...props}
        />
    );
}

export const amountInSoles = new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
});
