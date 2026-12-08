<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Nama lengkap admin}
        {--username= : rahma
        {--email= : Email admin}
        {--password= : rahma123

    protected $description = 'Membuat akun admin awal Toko Kelontong Mba Wiji secara aman';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama admin', 'Mba Wiji / Administrator');
        $username = strtolower(trim((string) ($this->option('username') ?: $this->ask('Username admin (huruf, angka, titik, garis bawah)'))));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Email admin'))));
        $password = $this->option('password') ?: $this->secret('Kata sandi admin (minimal 8 karakter)');

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'regex:/^[a-z0-9._]{4,20}$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->info("Akun admin '{$username}' berhasil dibuat.");

        return self::SUCCESS;
    }
}
