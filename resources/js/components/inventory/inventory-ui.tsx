import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { InventoryPage } from '@/types/inventory';

export const stockQuantity = new Intl.NumberFormat('es-PE');

export function StockBadge({
    available,
    minimum,
}: {
    available: number;
    minimum: number;
}) {
    const exhausted = available === 0;
    const low = !exhausted && available <= minimum;

    return (
        <span
            className={cn(
                'inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-medium',
                exhausted &&
                    'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200',
                low &&
                    'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
                !exhausted &&
                    !low &&
                    'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
            )}
        >
            {exhausted ? 'Agotado' : low ? 'Stock bajo' : 'Disponible'}
        </span>
    );
}

export function InventoryPagination({
    page,
    label,
}: {
    page: InventoryPage<unknown>;
    label: string;
}) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex flex-wrap items-center justify-between gap-3 border-t p-4"
        >
            <span className="text-sm text-muted-foreground">
                Página {page.current_page} de {page.last_page}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url ? (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={page.prev_page_url}>
                            <ChevronLeft />
                            Anterior
                        </Link>
                    </Button>
                ) : (
                    <Button size="sm" variant="outline" disabled>
                        <ChevronLeft />
                        Anterior
                    </Button>
                )}
                {page.next_page_url ? (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={page.next_page_url}>
                            Siguiente
                            <ChevronRight />
                        </Link>
                    </Button>
                ) : (
                    <Button size="sm" variant="outline" disabled>
                        Siguiente
                        <ChevronRight />
                    </Button>
                )}
            </div>
        </nav>
    );
}
