<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\User;
use App\Services\InvoiceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_create_form_prefills_auto_number_and_default_settings(): void
    {
        Setting::query()->create([
            'seller_name' => 'Studio Desain Nusantara',
            'seller_npwp' => '1234567890123456',
            'seller_address' => 'Bandung',
            'payment_terms' => 'BCA 555-509-3058 a/n ROHMAD ADITYA',
            'default_currency' => 'IDR',
            'default_tax_rate' => 11.00,
        ]);

        $expectedNumber = 'INV-'.now()->year.'-0001';

        $this->actingAs($this->user)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee($expectedNumber)
            ->assertSee('Studio Desain Nusantara')
            ->assertSee('BCA 555-509-3058 a/n ROHMAD ADITYA');
    }

    public function test_store_recalculates_totals_on_server_and_redirects_to_detail(): void
    {
        $response = $this->actingAs($this->user)->post(route('invoices.store'), [
            'invoice_number' => 'INV-2026-0001',
            'invoice_date' => '2026-12-30',
            'currency' => 'IDR',
            'status' => 'sent',
            'seller_name' => 'Rohmad Aditya',
            'seller_npwp' => '0011223344556677',
            'seller_address' => 'Jakarta',
            'buyer_name' => 'PT Maju Bersama',
            'buyer_npwp' => '9988776655443322',
            'buyer_address' => 'Surabaya',
            'notes' => 'Pembayaran maksimal 14 hari.',
            'payment_terms' => 'BCA 555-509-3058 a/n ROHMAD ADITYA',
            'include_tax' => '1',
            'tax_rate' => '11',
            'subtotal' => 1, // tampered client value
            'total_amount' => 1, // tampered client value
            'items' => [
                ['description' => 'Desain UI/UX', 'quantity' => 2, 'unit_price' => 1500000],
                ['description' => 'Slicing HTML', 'quantity' => 1.5, 'unit_price' => 1000000],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();
        $response->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame('4500000.00', $invoice->subtotal);
        $this->assertSame('495000.00', $invoice->tax_amount);
        $this->assertSame('4995000.00', $invoice->total_amount);
        $this->assertSame(InvoiceStatus::Sent, $invoice->status);
        $this->assertCount(2, $invoice->items);

        $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Rp 4.995.000')
            ->assertSee('PT Maju Bersama');
    }

    public function test_usd_calculation_keeps_two_decimals_and_duplicate_invoice_number_rejected(): void
    {
        $this->actingAs($this->user)->post(route('invoices.store'), [
            'invoice_number' => 'INV-2026-0099',
            'invoice_date' => '2026-12-30',
            'currency' => 'USD',
            'status' => 'draft',
            'seller_name' => 'Rohmad Aditya',
            'buyer_name' => 'Acme LLC',
            'include_tax' => '1',
            'tax_rate' => '10',
            'items' => [
                ['description' => 'Consulting', 'quantity' => 2.5, 'unit_price' => 100.55],
            ],
        ])->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        // 2.5 * 100.55 = 251.375 -> rounded 251.38; 10% tax = 25.138 -> 25.14; total = 276.52
        $this->assertSame('251.38', $invoice->subtotal);
        $this->assertSame('25.14', $invoice->tax_amount);
        $this->assertSame('276.52', $invoice->total_amount);
        $this->assertSame('$276.52', $invoice->formattedTotal());

        $this->actingAs($this->user)->post(route('invoices.store'), [
            'invoice_number' => 'INV-2026-0099',
            'invoice_date' => '2026-12-30',
            'currency' => 'USD',
            'status' => 'draft',
            'seller_name' => 'Rohmad Aditya',
            'buyer_name' => 'Other Co',
            'items' => [
                ['description' => 'Item', 'quantity' => 1, 'unit_price' => 50],
            ],
        ])->assertSessionHasErrors('invoice_number');
    }

    public function test_auto_number_sequence_uses_highest_matching_suffix_for_year(): void
    {
        $service = app(InvoiceService::class);
        $year = now()->year;

        Invoice::factory()->create(['user_id' => $this->user->id, 'invoice_number' => "INV-{$year}-0003"]);
        Invoice::factory()->create(['user_id' => $this->user->id, 'invoice_number' => "INV-{$year}-0012"]);
        Invoice::factory()->create(['user_id' => $this->user->id, 'invoice_number' => 'CUSTOM-9999']);
        Invoice::factory()->create(['user_id' => $this->user->id, 'invoice_number' => 'INV-'.($year - 1).'-0099']);

        $this->assertSame("INV-{$year}-0013", $service->generateNextNumber($year));
        $this->assertSame('INV-'.($year + 1).'-0001', $service->generateNextNumber($year + 1));
    }

    public function test_paid_and_cancelled_invoices_remain_editable_and_status_updatable(): void
    {
        $invoice = Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0005',
            'status' => InvoiceStatus::Paid,
            'currency' => 'IDR',
        ]);
        $invoice->items()->create([
            'sort_order' => 1,
            'description' => 'Item lama',
            'quantity' => 1,
            'unit_price' => 1000000,
            'line_total' => 1000000,
        ]);

        $this->actingAs($this->user)->put(route('invoices.update', $invoice), [
            'invoice_number' => 'INV-2026-0005',
            'invoice_date' => '2026-12-30',
            'currency' => 'IDR',
            'status' => 'paid',
            'seller_name' => 'Rohmad Updated',
            'buyer_name' => 'Klien Updated',
            'include_tax' => '0',
            'items' => [
                ['description' => 'Item baru', 'quantity' => 3, 'unit_price' => 500000],
            ],
        ])->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('1500000.00', $invoice->total_amount);
        $this->assertCount(1, $invoice->items);
        $this->assertSame('Item baru', $invoice->items->first()->description);

        $this->actingAs($this->user)->patch(route('invoices.status', $invoice), [
            'status' => 'cancelled',
        ])->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(InvoiceStatus::Cancelled, $invoice->fresh()->status);
    }

    public function test_duplicate_creates_new_draft_and_redirects_to_edit(): void
    {
        $source = Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-'.now()->year.'-0001',
            'status' => InvoiceStatus::Paid,
            'currency' => 'IDR',
            'include_tax' => true,
            'tax_rate' => 11,
            'subtotal' => 1000000,
            'tax_amount' => 110000,
            'total_amount' => 1110000,
        ]);
        $source->items()->create([
            'sort_order' => 1,
            'description' => 'Maintenance web',
            'quantity' => 1,
            'unit_price' => 1000000,
            'line_total' => 1000000,
        ]);

        $response = $this->actingAs($this->user)->post(route('invoices.duplicate', $source));

        $this->assertDatabaseCount('invoices', 2);
        $copy = Invoice::query()->whereKeyNot($source->id)->firstOrFail();

        $response->assertRedirect(route('invoices.edit', $copy));
        $this->assertSame('INV-'.now()->year.'-0002', $copy->invoice_number);
        $this->assertSame(InvoiceStatus::Draft, $copy->status);
        $this->assertSame('1110000.00', $copy->total_amount);
        $this->assertCount(1, $copy->items);
    }

    public function test_hard_delete_via_ajax_and_redirect_cascades_items(): void
    {
        $invoiceA = Invoice::factory()->create(['user_id' => $this->user->id]);
        $invoiceA->items()->create([
            'sort_order' => 1,
            'description' => 'Item A',
            'quantity' => 1,
            'unit_price' => 100000,
            'line_total' => 100000,
        ]);

        $invoiceB = Invoice::factory()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->deleteJson(route('invoices.destroy', $invoiceA))
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('invoices', ['id' => $invoiceA->id]);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $invoiceA->id]);

        $this->actingAs($this->user)
            ->delete(route('invoices.destroy', $invoiceB))
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseMissing('invoices', ['id' => $invoiceB->id]);
    }

    public function test_datatables_endpoint_filters_searches_sorts_and_separates_currencies(): void
    {
        Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0001',
            'invoice_date' => '2026-10-01',
            'buyer_name' => 'Alpha Corp',
            'currency' => 'IDR',
            'status' => InvoiceStatus::Paid,
            'total_amount' => 2000000,
        ]);
        Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0002',
            'invoice_date' => '2026-10-15',
            'buyer_name' => 'Beta Global',
            'currency' => 'USD',
            'status' => InvoiceStatus::Sent,
            'total_amount' => 500,
        ]);
        Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0003',
            'invoice_date' => '2026-11-01',
            'buyer_name' => 'Gamma Batal',
            'currency' => 'IDR',
            'status' => InvoiceStatus::Cancelled,
            'total_amount' => 9000000,
        ]);

        // Unfiltered overview: cancelled excluded from active total, IDR & USD separated
        $all = $this->actingAs($this->user)->getJson(route('invoices.data', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'order' => [['column' => 999, 'dir' => 'invalid']], // safely handled
        ]));

        $all->assertOk()
            ->assertJsonPath('draw', 1)
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 3)
            ->assertJsonPath('stats.totals.IDR.all', 'Rp 2.000.000')
            ->assertJsonPath('stats.totals.IDR.paid', 'Rp 2.000.000')
            ->assertJsonPath('stats.totals.USD.all', '$500.00')
            ->assertJsonPath('stats.totals.USD.unpaid', '$500.00')
            ->assertJsonPath('stats.counts.cancelled', 1);

        // Filtered by currency, status, date range, and search
        $filtered = $this->actingAs($this->user)->getJson(route('invoices.data', [
            'draw' => 2,
            'currency' => 'USD',
            'status' => 'sent',
            'date_from' => '2026-10-10',
            'date_to' => '2026-10-20',
            'search' => ['value' => 'Beta'],
        ]));

        $filtered->assertOk()
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.invoice_number', 'INV-2026-0002');
    }

    public function test_print_and_pdf_endpoints_render_and_escape_output(): void
    {
        $invoice = Invoice::factory()->create([
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0077',
            'buyer_name' => '<script>alert("xss")</script>PT Aman',
            'currency' => 'IDR',
            'include_tax' => true,
            'tax_rate' => 11,
            'subtotal' => 1000000,
            'tax_amount' => 110000,
            'total_amount' => 1110000,
        ]);
        $invoice->items()->create([
            'sort_order' => 1,
            'description' => 'Pengembangan aplikasi Laravel',
            'quantity' => 1,
            'unit_price' => 1000000,
            'line_total' => 1000000,
        ]);

        $printResponse = $this->actingAs($this->user)->get(route('invoices.print', $invoice));
        $printResponse->assertOk()
            ->assertSee('INV-2026-0077')
            ->assertSee('Pengembangan aplikasi Laravel')
            ->assertSee('Rp 1.110.000')
            ->assertDontSee('<script>alert("xss")</script>', false);

        $pdfResponse = $this->actingAs($this->user)->get(route('invoices.pdf', $invoice));
        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=invoice-inv-2026-0077.pdf');

        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_settings_profile_and_password_can_be_updated(): void
    {
        $this->actingAs($this->user)->put(route('settings.update'), [
            'seller_name' => 'Aditya Creative',
            'seller_npwp' => '1122334455667788',
            'seller_address' => 'Yogyakarta',
            'payment_terms' => 'Mandiri 123-456-7890',
            'default_currency' => 'USD',
            'default_tax_rate' => 12,
        ])->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('settings', [
            'seller_name' => 'Aditya Creative',
            'default_currency' => 'USD',
        ]);

        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => 'Rohmad Baru',
            'email' => 'baru@example.test',
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame('Rohmad Baru', $this->user->fresh()->name);

        $this->actingAs($this->user)->put(route('profile.password'), [
            'current_password' => 'wrong-current',
            'password' => 'NewStrong#123',
            'password_confirmation' => 'NewStrong#123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'NewStrong#123',
            'password_confirmation' => 'NewStrong#123',
        ])->assertRedirect(route('profile.edit'));
    }

    public function test_seeder_and_create_admin_command_work_cleanly(): void
    {
        config()->set('invoice.admin.email', 'owner@example.test');
        config()->set('invoice.admin.password', 'SecureOwner#123');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // idempotent

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseHas('settings', [
            'payment_terms' => 'BCA 555-509-3058 a/n ROHMAD ADITYA',
            'default_currency' => 'IDR',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
        ]);

        $this->artisan('app:create-admin', [
            '--name' => 'CLI Admin',
            '--email' => 'cli@example.test',
            '--password' => 'CliPass#1234',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'cli@example.test',
            'name' => 'CLI Admin',
        ]);
    }
}
