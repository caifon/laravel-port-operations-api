<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('origin_warehouse_id')->nullable()
                ->constrained('warehouses')->nullOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('aberta');
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // A regra "uma movimentacao aberta por container" consulta por container + status.
            $table->index(['container_id', 'status']);
            $table->index(['status', 'started_at']);
            $table->index(['warehouse_id', 'started_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movements');
    }
};
