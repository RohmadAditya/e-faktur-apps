<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_or_modify_another_users_invoice(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $invoice = Invoice::factory()->create([
            'user_id' => $owner->id,
            'invoice_number' => 'INV-2026-0101',
        ]);

        // List endpoint only returns authenticated user's own invoices
        $this->actingAs($otherUser)
            ->getJson(route('invoices.data', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('recordsFiltered', 0)
            ->assertJsonCount(0, 'data');

        // Single-resource routes deny cross-user access
        $this->actingAs($otherUser)->get(route('invoices.show', $invoice))->assertForbidden();
        $this->actingAs($otherUser)->get(route('invoices.edit', $invoice))->assertForbidden();
        $this->actingAs($otherUser)->get(route('invoices.print', $invoice))->assertForbidden();
        $this->actingAs($otherUser)->get(route('invoices.pdf', $invoice))->assertForbidden();
        $this->actingAs($otherUser)->post(route('invoices.duplicate', $invoice))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('invoices.status', $invoice), ['status' => InvoiceStatus::Paid->value])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('invoices.destroy', $invoice))->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_invoice_rejects_excessive_items_and_decimal_overflow(): void
    {
        $user = User::factory()->create();

        $tooManyItems = array_fill(0, 101, [
            'description' => 'Item jasa',
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'invoice_number' => 'INV-2026-0201',
                'invoice_date' => '2026-12-30',
                'currency' => 'IDR',
                'status' => 'draft',
                'seller_name' => 'Seller',
                'buyer_name' => 'Buyer',
                'items' => $tooManyItems,
            ])
            ->assertSessionHasErrors('items');

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'invoice_number' => 'INV-2026-0202',
                'invoice_date' => '2026-12-30',
                'currency' => 'IDR',
                'status' => 'draft',
                'seller_name' => 'Seller',
                'buyer_name' => 'Buyer',
                'items' => [
                    ['description' => 'Overflow item', 'quantity' => 1000, 'unit_price' => 999999999999],
                ],
            ])
            ->assertSessionHasErrors('items.0.unit_price');
    }

    public function test_password_change_rotates_remember_token_and_regenerates_session(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPassword#123',
            'remember_token' => 'initial-token-value',
        ]);

        $this->actingAs($user)->get(route('profile.edit'))->assertOk();
        $oldSessionId = session()->getId();

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'OldPassword#123',
                'password' => 'NewPassword#456',
                'password_confirmation' => 'NewPassword#456',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNotSame('initial-token-value', $user->fresh()->remember_token);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_security_headers_and_csp_are_present_on_web_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_malformed_dates_and_wildcard_search_do_not_error_or_leak(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-2026-0301',
            'buyer_name' => 'Alpha Studio',
        ]);

        $this->actingAs($user)
            ->getJson(route('invoices.data', [
                'draw' => 1,
                'date_from' => 'not-a-date',
                'date_to' => '2026-99-99; DROP TABLE invoices;',
                'search' => ['value' => '%'],
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 0);
    }
}
