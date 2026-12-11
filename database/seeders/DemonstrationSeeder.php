<?php

namespace Database\Seeders;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Actions\Payments\SimulateDemoPayment;
use App\Actions\Purchase\OrderLifecycle;
use App\Actions\Purchase\PlaceOrder;
use App\Actions\Purchase\QuotePurchase;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\CommercialPublication;
use App\Models\DeliveryMethod;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\User;
use App\Support\LocalDemo;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemonstrationSeeder extends Seeder
{
    public function run(): void
    {
        $root = base_path('_local/demostracion');
        if (! LocalDemo::active() || realpath(storage_path()) !== realpath($root.'/storage') || ! is_dir($root.'/storage')) {
            throw new RuntimeException('La carga solo se permite en la base y almacenamiento aislados de demostración.');
        }

        $now = Date::now()->toImmutable();
        try {
            DB::transaction(function () use ($root, $now): void {
                DB::select('select pg_advisory_xact_lock(764012133)');
                if (Schema::hasTable('demo_dataset')) {
                    return;
                }
                if (User::query()->exists() || Product::query()->exists()) {
                    throw new RuntimeException('La base de demostración ya contiene datos de origen desconocido.');
                }

                $credentials = json_decode(File::get($root.'/accesos.json'), true, flags: JSON_THROW_ON_ERROR);
                Date::setTestNow($now->subDays(31));
                $admin = $this->account('Administración de demostración', 'admin-demo@example.test', $credentials['administrador'], true);
                $customers = [
                    $this->account('Lucía Torres · Demo', 'cliente-demo@example.test', $credentials['cliente']),
                    $this->account('Martín Valdez · Demo', 'martin-demo@example.test', Str::random(30)),
                    $this->account('Elena Paredes · Demo', 'elena-demo@example.test', Str::random(30)),
                    $this->account('Diego Quispe · Demo', 'diego-demo@example.test', Str::random(30)),
                ];
                foreach ($customers as $index => $customer) {
                    $customer->addresses()->create([
                        'street' => 'Calle de Demostración '.(120 + $index), 'district' => 'Cercado',
                        'province' => 'Lima', 'region' => 'Lima', 'reference' => 'Dirección ficticia',
                    ]);
                }

                $products = $this->products($root, $admin);
                $shipping = DeliveryMethod::create([
                    'type' => 'shipping', 'name' => 'Envío Lima · Demo', 'fee' => 1250, 'active' => true,
                    'instructions' => 'Entrega de prueba en el siguiente día hábil. Dirección ficticia.',
                ]);
                $pickup = DeliveryMethod::create([
                    'type' => 'pickup', 'name' => 'Recojo en taller · Demo', 'fee' => 0, 'active' => true,
                    'instructions' => 'Recojo simulado en el taller, de lunes a sábado de 10:00 a 17:00.',
                ]);

                foreach ([
                    [26, 0, 1, 2, $pickup, 'approve', ['preparing', 'ready_for_pickup', 'delivered']],
                    [21, 1, 4, 1, $shipping, 'approve', ['preparing', 'shipped', 'delivered']],
                    [15, 2, 7, 2, $shipping, 'approve', ['preparing', 'shipped']],
                    [10, 3, 10, 1, $pickup, 'approve', ['preparing', 'ready_for_pickup']],
                    [5, 0, 11, 2, $pickup, 'approve', ['preparing']],
                    [1, 1, 14, 1, $shipping, 'approve', []],
                    [3, 2, 3, 1, $pickup, 'reject', []],
                    [0, 0, 8, 1, $pickup, 'reject', []],
                    [4, 3, 2, 1, $shipping, 'cancel', []],
                    [1, 2, 12, 1, $pickup, 'cancel', []],
                    [0, 0, 5, 1, $shipping, null, []],
                ] as [$days, $customerIndex, $productNumber, $quantity, $method, $outcome, $deliveryStates]) {
                    Date::setTestNow($now->subDays($days));
                    $customer = $customers[$customerIndex];
                    $cart = ShoppingCart::query()->firstOrCreate(['user_id' => $customer->id], ['checkout_token' => Str::uuid()->toString()]);
                    $item = $products[$productNumber]->inventoryItems()->whereNotNull('variant_id')->orderBy('id')->firstOrFail();
                    $cart->items()->create(['inventory_item_id' => $item->id, 'quantity' => $quantity]);
                    $quote = app(QuotePurchase::class)->make($cart, $method);
                    $order = app(PlaceOrder::class)->handle($customer, $cart, [
                        'recipient' => $customer->name, 'phone' => '900 000 001',
                        'delivery_method_id' => $method->id, 'address_id' => $customer->addresses()->sole()->id,
                        'token' => $quote['token'], 'signature' => $quote['signature'],
                    ]);
                    if ($outcome !== null) {
                        app(SimulateDemoPayment::class)->handle($order, $customer, $outcome, Str::uuid()->toString());
                    }
                    foreach ($deliveryStates as $state) {
                        app(OrderLifecycle::class)->transition($order, OrderStatus::from($state), $admin, 'DEMO-ENVIO-'.$order->id);
                    }
                }

                Date::setTestNow($now);
                app(OrderLifecycle::class)->expireDue();
                $customers[0]->favorites()->attach([$products[1]->id, $products[7]->id, $products[11]->id]);
                $this->publications($root);
                BusinessSetting::current()->update([
                    'name' => 'Artesanía Perú · Demo', 'email' => 'taller-demo@example.test',
                    'phone' => '+51 900 000 000', 'location' => 'Lima, Perú · Ubicación de ejemplo',
                    'about' => 'Una selección de demostración inspirada en la cerámica, el tejido andino y las artes decorativas del Perú. Las imágenes son referencias culturales y las fichas describen productos de muestra.',
                    'purchase_policy' => 'Todos los pedidos se registran para ensayar la operación de la tienda. Las transacciones son simuladas y los artículos carecen de disponibilidad comercial real.',
                    'returns_policy' => 'Las devoluciones y el recojo se usan únicamente para probar el flujo de pedidos.',
                    'privacy_policy' => 'Usa exclusivamente datos ficticios en este entorno local.',
                ]);
                DB::statement('create table demo_dataset (version integer primary key)');
                DB::table('demo_dataset')->insert(['version' => 1]);
            });
        } finally {
            Date::setTestNow();
        }
    }

    private function account(string $name, string $email, string $password, bool $admin = false): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['email_verified_at' => now(), 'role' => $admin ? UserRole::Administrator : UserRole::Customer])->save();

        return $user;
    }

    /** @return array<int, Product> */
    private function products(string $root, User $admin): array
    {
        $catalog = [
            1 => ['Cerámica', 'Jarrón de círculos de Chulucanas', '98.00', '84.00', true, 'Arcilla', 'Crema y negro', 'Bruñido', 'Mate',
                'Jarrón de muestra con círculos claros sobre fondo oscuro. La fotografía destaca el patrón y la superficie de la cerámica. Uso decorativo.'],
            2 => ['Cerámica', 'Figura costumbrista de Chulucanas', '112.00', null, true, 'Arcilla', 'Multicolor', 'Satinado', 'Bruñido',
                'Figura policromada con sombrero, vestido y vasijas, inspirada en la cerámica de Piura. Exhibición en interiores.'],
            3 => ['Cerámica', 'Botella floral de Chulucanas', '88.00', null, false, 'Arcilla cocida', 'Negro y crema', 'Mate', 'Pulido',
                'Botella decorativa de cuerpo redondeado y cuello estrecho, con motivos florales en contraste. Limpieza con paño seco.'],
            4 => ['Cerámica', 'Pareja de toritos en arcilla natural', '68.00', '59.00', false, 'Arcilla', 'Terracota', 'Natural', 'Sellado mate',
                'Pareja decorativa inspirada en los toritos de Pucará. La opción natural deja visible la textura de la arcilla.'],
            5 => ['Cerámica', 'Torito de Pucará multicolor', '79.00', null, true, 'Arcilla', 'Multicolor', 'Esmaltado brillante', 'Esmaltado satinado',
                'Torito decorativo con motivos de color y detalles en relieve. Para repisas o vitrinas bajo techo.'],
            6 => ['Cerámica', 'Vaso decorativo de inspiración Nasca', '109.00', '95.00', false, 'Arcilla', 'Rojo y ocre', 'Pintado mate', 'Pintado satinado',
                'Pieza contemporánea de muestra inspirada en patrones de la cerámica Nasca. La fotografía corresponde a una referencia museística.'],
            7 => ['Textiles', 'Chullo en tonos tierra', '55.00', '45.00', true, 'Lana', 'Marrón', 'Ribete tejido', 'Ribete liso',
                'Gorro de lana con orejeras y motivos contrastantes. Para frío seco. Lavar a mano con agua fría.'],
            8 => ['Textiles', 'Chullo de franjas multicolor', '58.00', null, false, 'Lana', 'Verde y mostaza', 'Borde trenzado', 'Borde tejido',
                'Gorro con orejeras y franjas de color. El acabado define el remate del borde.'],
            9 => ['Textiles', 'Manta andina de uso decorativo', '124.00', '108.00', false, 'Lana', 'Grana y tierra', 'Orillo tejido', 'Flecos',
                'Textil inspirado en las mantas andinas. Funciona como tapiz ligero o cubierta de una banca. Fotografía museística de referencia.'],
            10 => ['Textiles', 'Lliclla con motivos geométricos', '148.00', null, true, 'Lana', 'Rojo y grafito', 'Ribete trenzado', 'Orillo tejido',
                'Manta de muestra inspirada en las llicllas andinas y sus motivos geométricos. Fotografía museística de referencia.'],
            11 => ['Mates burilados', 'Mate burilado de escena costumbrista', '65.00', '54.00', true, 'Calabaza', 'Miel', 'Encerado', 'Natural',
                'Calabaza de muestra con trazos burilados inspirados en escenas cotidianas. Mantener seca y lejos de la luz directa.'],
            12 => ['Mates burilados', 'Cuy tallado en calabaza', '49.00', null, false, 'Calabaza', 'Ocre', 'Pulido', 'Natural',
                'Figura compacta con grabados y detalles que aprovechan la forma de la calabaza. Uso decorativo bajo techo.'],
            13 => ['Mates burilados', 'Nacimiento en calabaza tallada', '108.00', null, false, 'Calabaza', 'Marrón y crema', 'Sellado mate', 'Encerado',
                'Escena de nacimiento en soporte de calabaza, pensada para colocar en una repisa. Manipular por la base.'],
            14 => ['Retablos', 'Retablo ayacuchano de escenas populares', '159.00', '139.00', true, 'Madera y pasta moldeada', 'Multicolor', 'Pintado mate', 'Pintado satinado',
                'Caja decorativa con personajes y ornamentación inspirados en los retablos ayacuchanos. Exhibir en un espacio seco.'],
            15 => ['Retablos', 'Retablo miniatura de nacimiento', '119.00', null, false, 'Madera y pasta moldeada', 'Marfil y rojo', 'Pintado mate', 'Satinado',
                'Retablo de muestra con escena de nacimiento y detalles policromos. Referencia cultural de la tradición de Ayacucho.'],
        ];

        $products = [];
        foreach ($catalog as $number => [$group, $name, $price, $promo, $featured, $material, $color, $finish, $alternative, $description]) {
            $file = $this->photo($root, $number);
            $category = Category::query()->firstOrCreate(['name' => $group]);
            $product = app(SaveProduct::class)->handle(null, [
                'category_id' => $category->id, 'sku' => sprintf('DEMO-%03d', $number), 'name' => $name,
                'description' => $description, 'price' => $price, 'promotional_price' => $promo,
                'status' => 'active', 'featured' => $featured,
                'photos' => [['file' => new UploadedFile($file, basename($file), 'image/jpeg', test: true)]],
                'variants' => [
                    ['size' => 'Estándar', 'color' => $color, 'material' => $material, 'finish' => $finish],
                    ['size' => 'Estándar', 'color' => $color, 'material' => $material, 'finish' => $alternative],
                ],
            ]);
            $product->forceFill(['minimum_stock' => 4])->save();
            foreach ($product->inventoryItems()->whereNotNull('variant_id')->orderBy('id')->get() as $index => $item) {
                $stock = match ($number) {
                    13 => $index + 1,
                    15 => 0,
                    default => 8 + $number - 2 * $index,
                };
                if ($stock > 0) {
                    app(ManageStock::class)->move($item, InventoryMovementType::Entry, $stock, 'Existencias iniciales de demostración.', $admin, Str::uuid()->toString());
                }
            }
            $products[$number] = $product;
        }

        return $products;
    }

    private function publications(string $root): void
    {
        foreach ([
            ['banner', 'Piezas hechas a mano', 'Explora una selección de cerámica, textiles y arte popular peruano en esta tienda de demostración.', null, 5, 'Toritos de Pucará multicolores'],
            ['announcement', 'Entrega o recojo de prueba', 'Explora el catálogo y recorre una compra con el simulador local.', '/negocio', null, null],
            ['promotion', 'Cerámica y textiles en oferta', 'Los precios promocionales del catálogo se aplican al calcular el pedido de prueba.', '/catalogo?selection=offers', 2, 'Cerámica artesanal de Chulucanas'],
        ] as $position => [$type, $title, $description, $link, $photo, $alt]) {
            $publication = new CommercialPublication([
                'type' => $type, 'status' => 'published', 'title' => $title, 'description' => $description,
                'position' => $position, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(90), 'link_url' => $link, 'image_alt' => $alt,
            ]);
            if ($photo !== null) {
                $path = 'demo/'.($position + 1).'.jpg';
                Storage::disk('publications')->put($path, File::get($this->photo($root, $photo)));
                $publication->image_path = $path;
            }
            $publication->save();
        }
    }

    private function photo(string $root, int $number): string
    {
        $file = $root.'/media/'.sprintf('%02d.jpg', $number);
        if (! is_file($file) || getimagesize($file) === false) {
            throw new RuntimeException('Falta una fotografía de demostración válida: '.basename($file));
        }

        return $file;
    }
}
