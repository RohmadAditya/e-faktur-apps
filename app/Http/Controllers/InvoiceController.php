<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\InvoiceRequest;
use App\Http\Requests\InvoiceStatusRequest;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function index(Request $request): View
    {
        $userScope = Invoice::query()->where('user_id', $request->user()->id);

        return view('invoices.index', [
            'stats' => $this->invoiceService->getSummaryStats($userScope),
            'statusOptions' => InvoiceStatus::options(),
            'currencies' => config('invoice.currencies'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $draw = max(0, (int) $request->input('draw', 0));
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;

        $baseQuery = Invoice::query()->where('user_id', $request->user()->id);
        $recordsTotal = (clone $baseQuery)->count();

        $searchValue = (string) $request->input('search.value', '');
        $filters = [
            'status' => $request->input('status'),
            'currency' => $request->input('currency'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'search' => $searchValue,
        ];

        $filteredQuery = (clone $baseQuery)->filter($filters);
        $recordsFiltered = (clone $filteredQuery)->count();
        $stats = $this->invoiceService->getSummaryStats(clone $filteredQuery);

        $orderableColumns = [
            0 => 'invoice_number',
            1 => 'invoice_date',
            2 => 'buyer_name',
            3 => 'currency',
            4 => 'status',
            5 => 'total_amount',
        ];

        $orderIndex = (int) $request->input('order.0.column', 1);
        $orderColumn = $orderableColumns[$orderIndex] ?? 'invoice_date';
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $invoices = (clone $filteredQuery)
            ->orderBy($orderColumn, $orderDirection)
            ->orderByDesc('id')
            ->skip($start)
            ->take($length)
            ->get();

        $rows = $invoices->map(fn (Invoice $invoice): array => [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => $invoice->invoice_date?->format('d M Y') ?? '—',
            'buyer_name' => $invoice->buyer_name,
            'currency' => $invoice->currency,
            'status' => $invoice->status->value,
            'status_label' => $invoice->status->label(),
            'status_badge_class' => $invoice->status->badgeClass(),
            'total_formatted' => $invoice->formattedTotal(),
            'include_tax' => $invoice->include_tax,
            'tax_rate' => rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', '.'), '0'), ','),
            'show_url' => route('invoices.show', $invoice),
            'edit_url' => route('invoices.edit', $invoice),
            'print_url' => route('invoices.print', $invoice),
            'pdf_url' => route('invoices.pdf', $invoice),
            'duplicate_url' => route('invoices.duplicate', $invoice),
            'delete_url' => route('invoices.destroy', $invoice),
        ])->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        $setting = Setting::current();

        return view('invoices.create', [
            'invoice' => new Invoice([
                'invoice_number' => $this->invoiceService->generateNextNumber(),
                'invoice_date' => now()->toDateString(),
                'currency' => $setting->default_currency ?: 'IDR',
                'status' => InvoiceStatus::Draft,
                'seller_name' => $setting->seller_name ?? '',
                'seller_npwp' => $setting->seller_npwp ?? '',
                'seller_address' => $setting->seller_address ?? '',
                'payment_terms' => $setting->payment_terms ?? '',
                'include_tax' => false,
                'tax_rate' => $setting->default_tax_rate ?? 11.00,
            ]),
            'defaultTaxRate' => (float) ($setting->default_tax_rate ?? 11.00),
            'statusOptions' => InvoiceStatus::options(),
            'currencies' => config('invoice.currencies'),
        ]);
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->invoiceService->createInvoice($request->user(), $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->invoice_number} berhasil dibuat.");
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $invoice->load('items');

        return view('invoices.show', [
            'invoice' => $invoice,
            'statusOptions' => InvoiceStatus::options(),
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        Gate::authorize('update', $invoice);
        $invoice->load('items');
        $setting = Setting::current();

        return view('invoices.edit', [
            'invoice' => $invoice,
            'defaultTaxRate' => $invoice->include_tax ? (float) $invoice->tax_rate : (float) ($setting->default_tax_rate ?? 11.00),
            'statusOptions' => InvoiceStatus::options(),
            'currencies' => config('invoice.currencies'),
        ]);
    }

    public function update(InvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);
        $updated = $this->invoiceService->updateInvoice($invoice, $request->validated());

        return redirect()
            ->route('invoices.show', $updated)
            ->with('status', "Invoice {$updated->invoice_number} berhasil diperbarui.");
    }

    public function updateStatus(InvoiceStatusRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);
        $status = InvoiceStatus::from($request->validated('status'));
        $invoice->update(['status' => $status]);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Status invoice {$invoice->invoice_number} diubah menjadi {$status->label()}.");
    }

    public function duplicate(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('duplicate', $invoice);
        $copy = $this->invoiceService->duplicateInvoice($invoice, $request->user());

        return redirect()
            ->route('invoices.edit', $copy)
            ->with('status', "Invoice berhasil diduplikasi menjadi {$copy->invoice_number} (Draft). Silakan sesuaikan detailnya.");
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $invoice);
        $number = $invoice->invoice_number;
        $invoice->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Invoice {$number} berhasil dihapus.",
            ]);
        }

        return redirect()
            ->route('invoices.index')
            ->with('status', "Invoice {$number} berhasil dihapus.");
    }

    public function print(Invoice $invoice): View
    {
        Gate::authorize('print', $invoice);
        $invoice->load('items');

        return view('invoices.print', [
            'invoice' => $invoice,
        ]);
    }

    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('pdf', $invoice);
        $invoice->load('items');
        $safeNumber = Str::slug($invoice->invoice_number) ?: 'invoice';

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("invoice-{$safeNumber}.pdf");
    }
}
