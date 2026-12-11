import { Link, usePage } from '@inertiajs/react';
import {
    Boxes,
    ChartColumn,
    ClipboardList,
    LayoutGrid,
    Heart,
    Layers3,
    Megaphone,
    Package,
    MapPin,
    Settings,
    Store,
    TrendingUp,
    Truck,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { dashboard, home } from '@/routes';
import { edit as business } from '@/routes/admin/business';
import { index as categories } from '@/routes/admin/categories';
import { index as delivery } from '@/routes/admin/delivery';
import { index as customers } from '@/routes/admin/customers';
import { index as inventory } from '@/routes/admin/inventory';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as products } from '@/routes/admin/products';
import { index as predictive } from '@/routes/admin/predictive';
import { index as publications } from '@/routes/admin/publications';
import { index as reports } from '@/routes/admin/reports';
import { index as addresses } from '@/routes/customer/addresses';
import { index as customerOrders } from '@/routes/customer/orders';
import { index as favorites } from '@/routes/shop/favorites';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { setOpenMobile } = useSidebar();
    const panelUrl = auth.dashboardUrl ?? dashboard().url;
    const isAdmin = auth.user?.role === 'administrator';
    const start = {
        title: isAdmin ? 'Resumen' : 'Mi panel',
        href: panelUrl,
        icon: LayoutGrid,
    };
    const store = { title: 'Tienda', href: home(), icon: Store };
    const groups: { label: string; items: NavItem[] }[] = isAdmin
        ? [
              { label: 'Panel', items: [start] },
              {
                  label: 'Catálogo',
                  items: [
                      {
                          title: 'Productos',
                          href: products(),
                          icon: Package,
                          isActive: isCurrentOrParentUrl(products()),
                      },
                      {
                          title: 'Categorías',
                          href: categories(),
                          icon: Layers3,
                      },
                      {
                          title: 'Inventario',
                          href: inventory(),
                          icon: Boxes,
                          isActive: isCurrentOrParentUrl(inventory()),
                      },
                      {
                          title: 'Publicaciones',
                          href: publications(),
                          icon: Megaphone,
                          isActive: isCurrentOrParentUrl(publications()),
                      },
                  ],
              },
              {
                  label: 'Operación',
                  items: [
                      {
                          title: 'Pedidos',
                          href: adminOrders(),
                          icon: ClipboardList,
                          isActive: isCurrentOrParentUrl(adminOrders()),
                      },
                      {
                          title: 'Modalidades de entrega',
                          href: delivery(),
                          icon: Truck,
                      },
                      {
                          title: 'Clientes',
                          href: customers(),
                          icon: Users,
                          isActive: isCurrentOrParentUrl(customers()),
                      },
                  ],
              },
              {
                  label: 'Negocio',
                  items: [
                      { title: 'Reportes', href: reports(), icon: ChartColumn },
                      {
                          title: 'Análisis predictivo',
                          href: predictive(),
                          icon: TrendingUp,
                      },
                      { title: 'Negocio', href: business(), icon: Settings },
                      store,
                  ],
              },
          ]
        : [
              {
                  label: 'Mi cuenta',
                  items: [
                      start,
                      {
                          title: 'Mis pedidos',
                          href: customerOrders(),
                          icon: ClipboardList,
                          isActive: isCurrentOrParentUrl(customerOrders()),
                      },
                      { title: 'Direcciones', href: addresses(), icon: MapPin },
                      { title: 'Favoritos', href: favorites(), icon: Heart },
                      store,
                  ],
              },
          ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="pr-11 md:pr-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={panelUrl}
                                prefetch
                                onSuccess={() => setOpenMobile(false)}
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {groups.map(({ label, items }) => (
                    <NavMain key={label} label={label} items={items} />
                ))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
