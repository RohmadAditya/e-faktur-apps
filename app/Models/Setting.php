<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'seller_name',
        'seller_npwp',
        'seller_address',
        'payment_terms',
        'default_currency',
        'default_tax_rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        $defaults = config('invoice.defaults');

        return static::query()->first() ?? static::query()->create([
            'seller_name' => $defaults['seller_name'] ?? '',
            'seller_npwp' => $defaults['seller_npwp'] ?? '',
            'seller_address' => $defaults['seller_address'] ?? '',
            'payment_terms' => $defaults['payment_terms'] ?? '',
            'default_currency' => $defaults['currency'] ?? 'IDR',
            'default_tax_rate' => $defaults['tax_rate'] ?? 11.00,
        ]);
    }
}
