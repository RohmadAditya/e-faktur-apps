<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Nama pengguna}
        {--email= : Email login}
        {--password= : Password baru (jika kosong akan diminta secara aman)}';

    protected $description = 'Buat atau perbarui akun admin single-user untuk aplikasi Invoice';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Nama pengguna', (string) config('invoice.admin.name', 'Rohmad Aditya')));
        $email = (string) ($this->option('email') ?: $this->ask('Email login', (string) config('invoice.admin.email', 'rohmadaditya20@gmail.com')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Password baru (minimal 8 karakter)'));

        if (strlen($password) < 8) {
            $this->error('Password minimal harus 8 karakter.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ],
        );

        $this->info("Akun admin siap digunakan: {$user->name} <{$user->email}>");

        return self::SUCCESS;
    }
}
