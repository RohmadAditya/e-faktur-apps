<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Services\InvoiceService;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'invoice_number',
        'invoice_date',
        'currency',
        'status',
        'seller_name',
        'seller_npwp',
        'seller_address',
        'buyer_name',
        'buyer_npwp',
        'buyer_address',
        'notes',
        'payment_terms',
        'include_tax',
        'tax_rate',
        'subtotal',
        'tax_amount',
        'total_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'status' => InvoiceStatus::class,
            'include_tax' => 'boolean',
            'tax_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<self>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status']) && InvoiceStatus::tryFrom((string) $filters['status']) !== null) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['currency']) && array_key_exists((string) $filters['currency'], config('invoice.currencies'))) {
            $query->where('currency', (string) $filters['currency']);
        }

        if (! empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_from']) === 1) {
            $query->whereDate('invoice_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters['date_to']) === 1) {
            $query->whereDate('invoice_date', '<=', (string) $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $filters['search']));
            $term = '%'.$escaped.'%';
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery
                    ->where('invoice_number', 'like', $term)
                    ->orWhere('buyer_name', 'like', $term);
            });
        }

        return $query;
    }

    public function formattedSubtotal(): string
    {
        return InvoiceService::formatMoney($this->subtotal, $this->currency);
    }

    public function formattedTax(): string
    {
        return InvoiceService::formatMoney($this->tax_amount, $this->currency);
    }

    public function formattedTotal(): string
    {
        return InvoiceService::formatMoney($this->total_amount, $this->currency);
    }

    public function currencyLabel(): string
    {
        return config("invoice.currencies.{$this->currency}", $this->currency);
    }

    public function formattedDate(): string
    {
        if (! $this->invoice_date) {
            return '—';
        }

        return $this->invoice_date->locale('id')->translatedFormat('d F Y');
    }
}
