<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public static function formatMoney(float|int|string|null $amount, string $currency = 'IDR'): string
    {
        $value = max(0, (float) ($amount ?? 0));

        if ($currency === 'USD') {
            return '$'.number_format($value, 2, '.', ',');
        }

        return 'Rp '.number_format($value, 0, ',', '.');
    }

    public function generateNextNumber(?int $year = null): string
    {
        $targetYear = $year ?? now()->year;
        $prefix = "INV-{$targetYear}-";

        $existingNumbers = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->pluck('invoice_number');

        $maxSequence = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

        foreach ($existingNumbers as $number) {
            if (preg_match($pattern, $number, $matches) === 1) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        return $prefix.str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     items: list<array{sort_order: int, description: string, quantity: float, unit_price: float, line_total: float}>,
     *     subtotal: float,
     *     tax_rate: float,
     *     tax_amount: float,
     *     total_amount: float
     * }
     */
    public function calculateTotals(array $items, bool $includeTax, float $taxRate, string $currency): array
    {
        $precision = $currency === 'USD' ? 2 : 0;
        $normalizedItems = [];
        $subtotal = 0.0;

        $sortOrder = 1;
        foreach ($items as $item) {
            $quantity = round(max(0, (float) ($item['quantity'] ?? 0)), 2);
            $unitPrice = round(max(0, (float) ($item['unit_price'] ?? 0)), 2);
            $lineTotal = round($quantity * $unitPrice, $precision);
            $subtotal += $lineTotal;

            $normalizedItems[] = [
                'sort_order' => $sortOrder++,
                'description' => trim((string) ($item['description'] ?? '')),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        $subtotal = round($subtotal, $precision);
        $appliedTaxRate = $includeTax ? round(min(100, max(0, $taxRate)), 2) : 0.0;
        $taxAmount = $includeTax ? round($subtotal * $appliedTaxRate / 100, $precision) : 0.0;
        $totalAmount = round($subtotal + $taxAmount, $precision);

        return [
            'items' => $normalizedItems,
            'subtotal' => $subtotal,
            'tax_rate' => $appliedTaxRate,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(User $user, array $data): Invoice
    {
        return DB::transaction(function () use ($user, $data): Invoice {
            $currency = (string) $data['currency'];
            $includeTax = (bool) ($data['include_tax'] ?? false);
            $taxRate = (float) ($data['tax_rate'] ?? 0);
            $calculated = $this->calculateTotals($data['items'], $includeTax, $taxRate, $currency);

            $invoice = Invoice::query()->create([
                'user_id' => $user->id,
                'invoice_number' => trim((string) $data['invoice_number']),
                'invoice_date' => $data['invoice_date'],
                'currency' => $currency,
                'status' => $data['status'] ?? InvoiceStatus::Draft->value,
                'seller_name' => trim((string) $data['seller_name']),
                'seller_npwp' => $this->nullableTrim($data['seller_npwp'] ?? null),
                'seller_address' => $this->nullableTrim($data['seller_address'] ?? null),
                'buyer_name' => trim((string) $data['buyer_name']),
                'buyer_npwp' => $this->nullableTrim($data['buyer_npwp'] ?? null),
                'buyer_address' => $this->nullableTrim($data['buyer_address'] ?? null),
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'payment_terms' => $this->nullableTrim($data['payment_terms'] ?? null),
                'include_tax' => $includeTax,
                'tax_rate' => $calculated['tax_rate'],
                'subtotal' => $calculated['subtotal'],
                'tax_amount' => $calculated['tax_amount'],
                'total_amount' => $calculated['total_amount'],
            ]);

            $invoice->items()->createMany($calculated['items']);

            return $invoice->load('items');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateInvoice(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            $currency = (string) $data['currency'];
            $includeTax = (bool) ($data['include_tax'] ?? false);
            $taxRate = (float) ($data['tax_rate'] ?? 0);
            $calculated = $this->calculateTotals($data['items'], $includeTax, $taxRate, $currency);

            $invoice->update([
                'invoice_number' => trim((string) $data['invoice_number']),
                'invoice_date' => $data['invoice_date'],
                'currency' => $currency,
                'status' => $data['status'] ?? $invoice->status->value,
                'seller_name' => trim((string) $data['seller_name']),
                'seller_npwp' => $this->nullableTrim($data['seller_npwp'] ?? null),
                'seller_address' => $this->nullableTrim($data['seller_address'] ?? null),
                'buyer_name' => trim((string) $data['buyer_name']),
                'buyer_npwp' => $this->nullableTrim($data['buyer_npwp'] ?? null),
                'buyer_address' => $this->nullableTrim($data['buyer_address'] ?? null),
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'payment_terms' => $this->nullableTrim($data['payment_terms'] ?? null),
                'include_tax' => $includeTax,
                'tax_rate' => $calculated['tax_rate'],
                'subtotal' => $calculated['subtotal'],
                'tax_amount' => $calculated['tax_amount'],
                'total_amount' => $calculated['total_amount'],
            ]);

            $invoice->items()->delete();
            $invoice->items()->createMany($calculated['items']);

            return $invoice->fresh('items');
        });
    }

    public function duplicateInvoice(Invoice $source, User $user): Invoice
    {
        return DB::transaction(function () use ($source, $user): Invoice {
            $source->loadMissing('items');
            $today = Carbon::today();
            $nextNumber = $this->generateNextNumber($today->year);

            $items = $source->items->map(fn ($item): array => [
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->all();

            return $this->createInvoice($user, [
                'invoice_number' => $nextNumber,
                'invoice_date' => $today->toDateString(),
                'currency' => $source->currency,
                'status' => InvoiceStatus::Draft->value,
                'seller_name' => $source->seller_name,
                'seller_npwp' => $source->seller_npwp,
                'seller_address' => $source->seller_address,
                'buyer_name' => $source->buyer_name,
                'buyer_npwp' => $source->buyer_npwp,
                'buyer_address' => $source->buyer_address,
                'notes' => $source->notes,
                'payment_terms' => $source->payment_terms,
                'include_tax' => $source->include_tax,
                'tax_rate' => (float) $source->tax_rate,
                'items' => $items,
            ]);
        });
    }

    /**
     * @param  Builder<Invoice>|null  $baseQuery
     * @return array{
     *     total_count: int,
     *     counts: array{draft: int, sent: int, paid: int, cancelled: int},
     *     totals: array{
     *         IDR: array{all: string, paid: string, unpaid: string, count: int},
     *         USD: array{all: string, paid: string, unpaid: string, count: int}
     *     }
     * }
     */
    public function getSummaryStats(?Builder $baseQuery = null): array
    {
        $query = $baseQuery ? clone $baseQuery : Invoice::query();

        $totalCount = (clone $query)->count();

        $statusRows = (clone $query)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [
            'draft' => (int) ($statusRows[InvoiceStatus::Draft->value] ?? 0),
            'sent' => (int) ($statusRows[InvoiceStatus::Sent->value] ?? 0),
            'paid' => (int) ($statusRows[InvoiceStatus::Paid->value] ?? 0),
            'cancelled' => (int) ($statusRows[InvoiceStatus::Cancelled->value] ?? 0),
        ];

        $currencyRows = (clone $query)
            ->selectRaw('currency, status, COUNT(*) as cnt, SUM(total_amount) as total_sum')
            ->groupBy('currency', 'status')
            ->get();

        $rawTotals = [
            'IDR' => ['all' => 0.0, 'paid' => 0.0, 'unpaid' => 0.0, 'count' => 0],
            'USD' => ['all' => 0.0, 'paid' => 0.0, 'unpaid' => 0.0, 'count' => 0],
        ];

        foreach ($currencyRows as $row) {
            $currency = (string) $row->currency;
            if (! isset($rawTotals[$currency])) {
                continue;
            }

            $status = $row->status instanceof InvoiceStatus ? $row->status->value : (string) $row->status;
            $sum = (float) $row->total_sum;
            $cnt = (int) $row->cnt;

            $rawTotals[$currency]['count'] += $cnt;
            if ($status !== InvoiceStatus::Cancelled->value) {
                $rawTotals[$currency]['all'] += $sum;
            }
            if ($status === InvoiceStatus::Paid->value) {
                $rawTotals[$currency]['paid'] += $sum;
            } elseif (in_array($status, [InvoiceStatus::Draft->value, InvoiceStatus::Sent->value], true)) {
                $rawTotals[$currency]['unpaid'] += $sum;
            }
        }

        return [
            'total_count' => $totalCount,
            'counts' => $counts,
            'totals' => [
                'IDR' => [
                    'all' => self::formatMoney($rawTotals['IDR']['all'], 'IDR'),
                    'paid' => self::formatMoney($rawTotals['IDR']['paid'], 'IDR'),
                    'unpaid' => self::formatMoney($rawTotals['IDR']['unpaid'], 'IDR'),
                    'count' => $rawTotals['IDR']['count'],
                ],
                'USD' => [
                    'all' => self::formatMoney($rawTotals['USD']['all'], 'USD'),
                    'paid' => self::formatMoney($rawTotals['USD']['paid'], 'USD'),
                    'unpaid' => self::formatMoney($rawTotals['USD']['unpaid'], 'USD'),
                    'count' => $rawTotals['USD']['count'],
                ],
            ],
        ];
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }
}
