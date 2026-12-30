<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = config('invoice.defaults');

        Setting::query()->firstOrCreate([], [
            'seller_name' => $defaults['seller_name'] ?? '',
            'seller_npwp' => $defaults['seller_npwp'] ?? '',
            'seller_address' => $defaults['seller_address'] ?? '',
            'payment_terms' => $defaults['payment_terms'] ?? 'BCA 555-509-3058 a/n ROHMAD ADITYA',
            'default_currency' => $defaults['currency'] ?? 'IDR',
            'default_tax_rate' => $defaults['tax_rate'] ?? 11.00,
        ]);

        $adminEmail = (string) config('invoice.admin.email', 'rohmadaditya20@gmail.com');
        $adminName = (string) config('invoice.admin.name', 'Rohmad Aditya');
        $configuredPassword = config('invoice.admin.password');

        if (! User::query()->where('email', $adminEmail)->exists()) {
            $generated = empty($configuredPassword);
            $plainPassword = $generated ? Str::password(16) : (string) $configuredPassword;

            User::query()->create([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => $plainPassword,
            ]);

            if ($generated && $this->command) {
                $this->command->warn("Akun admin dibuat: {$adminEmail}");
                $this->command->warn("Password sementara (simpan segera): {$plainPassword}");
                $this->command->info('Anda dapat menggantinya lewat menu Profil atau perintah: php artisan app:create-admin');
            }
        }
    }
}
