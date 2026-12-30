<?php

namespace App\Models;

use App\Services\InvoiceService;
use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'sort_order',
        'description',
        'quantity',
        'unit_price',
        'line_total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function formattedQuantity(): string
    {
        $qty = (float) $this->quantity;
        $formatted = number_format($qty, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    public function formattedUnitPrice(string $currency): string
    {
        return InvoiceService::formatMoney($this->unit_price, $currency);
    }

    public function formattedLineTotal(string $currency): string
    {
        return InvoiceService::formatMoney($this->line_total, $currency);
    }
}
