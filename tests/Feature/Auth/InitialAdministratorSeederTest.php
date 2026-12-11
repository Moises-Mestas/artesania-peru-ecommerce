<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\InitialAdministratorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class InitialAdministratorSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string|false> */
    private array $previousEnvironment = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'INITIAL_ADMIN_EMAIL' => 'Administrator@Example.test',
            'INITIAL_ADMIN_NAME' => 'Initial Administrator',
            'INITIAL_ADMIN_PASSWORD' => 'strong-initial-password',
        ] as $name => $value) {
            $this->previousEnvironment[$name] = getenv($name);
            putenv("$name=$value");
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->previousEnvironment as $name => $value) {
            putenv($value === false ? $name : "$name=$value");
        }

        parent::tearDown();
    }

    public function test_seeding_creates_a_verified_administrator_and_is_idempotent(): void
    {
        $this->seed(InitialAdministratorSeeder::class);
        $user = User::query()->sole();
        $firstHash = $user->password;

        $this->assertSame('administrator@example.test', $user->email);
        $this->assertSame(UserRole::Administrator, $user->role);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('strong-initial-password', $firstHash));

        putenv('INITIAL_ADMIN_PASSWORD=another-strong-password');
        $this->seed(InitialAdministratorSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($firstHash, $user->refresh()->password);
    }

    public function test_seeding_cannot_promote_an_existing_customer(): void
    {
        $customer = User::factory()->create(['email' => 'Administrator@Example.test']);

        try {
            $this->seed(InitialAdministratorSeeder::class);
            $this->fail('The seeder must reject an existing customer account.');
        } catch (RuntimeException $exception) {
            $this->assertSame('El correo ya pertenece a una cuenta cliente.', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertSame(UserRole::Customer, $customer->refresh()->role);
    }

    public function test_seeding_requires_an_explicit_password(): void
    {
        putenv('INITIAL_ADMIN_PASSWORD');

        $this->expectException(ValidationException::class);
        $this->seed(InitialAdministratorSeeder::class);
    }
}
