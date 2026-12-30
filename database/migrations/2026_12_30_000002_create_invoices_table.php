<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 100)->unique();
            $table->date('invoice_date')->index();
            $table->string('currency', 3)->default('IDR')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->string('seller_name');
            $table->string('seller_npwp', 64)->nullable();
            $table->text('seller_address')->nullable();
            $table->string('buyer_name')->index();
            $table->string('buyer_npwp', 64)->nullable();
            $table->text('buyer_address')->nullable();
            $table->text('notes')->nullable();
            $table->string('payment_terms')->nullable();
            $table->boolean('include_tax')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('tax_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
