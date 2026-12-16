<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            // Codigo no padrao ISO 6346, ex.: MSCU1234567. Unique no banco, nao so na validacao.
            $table->string('code', 11)->unique();
            $table->string('type', 20);
            $table->string('status', 20)->default('disponivel');
            $table->decimal('gross_weight_kg', 10, 2)->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['client_id', 'status']);
            $table->index(['warehouse_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
