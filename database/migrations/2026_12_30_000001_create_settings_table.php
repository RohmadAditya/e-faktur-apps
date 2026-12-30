<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('seller_name')->nullable();
            $table->string('seller_npwp', 64)->nullable();
            $table->text('seller_address')->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('default_currency', 3)->default('IDR');
            $table->decimal('default_tax_rate', 5, 2)->default(11.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
