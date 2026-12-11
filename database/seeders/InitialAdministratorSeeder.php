<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InitialAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $credentials = Validator::make([
            'name' => getenv('INITIAL_ADMIN_NAME') ?: 'Administrador inicial',
            'email' => Str::lower(trim((string) getenv('INITIAL_ADMIN_EMAIL'))),
            'password' => getenv('INITIAL_ADMIN_PASSWORD'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:16'],
        ])->validate();

        if (strlen($credentials['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'La contraseña inicial debe tener como máximo 72 bytes.']);
        }

        $existingUser = User::query()->whereRaw('lower(email) = ?', [$credentials['email']])->first();
        $user = $existingUser ?? User::unguarded(fn (): User => User::query()->firstOrCreate(
            ['email' => $credentials['email']],
            fn (): array => [
                'name' => $credentials['name'],
                'password' => $credentials['password'],
                'role' => UserRole::Administrator,
                'email_verified_at' => now(),
            ],
        ));

        if ($user->role !== UserRole::Administrator) {
            throw new RuntimeException('El correo ya pertenece a una cuenta cliente.');
        }
    }
}
