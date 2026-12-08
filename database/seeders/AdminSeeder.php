<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Tidak menanam password admin permanen di source code.
        // Akun admin hanya dibuat oleh seeder jika ADMIN_INITIAL_PASSWORD diisi di .env.
        $password = env('ADMIN_INITIAL_PASSWORD');
        if (! is_string($password) || strlen($password) < 8) {
            return;
        }

        $username = strtolower(trim((string) (env('ADMIN_INITIAL_USERNAME') ?: 'admin')));
        $email = strtolower(trim((string) (env('ADMIN_INITIAL_EMAIL') ?: 'admin@tokombawiji.local')));
        $name = trim((string) (env('ADMIN_INITIAL_NAME') ?: 'Mba Wiji / Administrator'));

        User::query()->updateOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }
}
