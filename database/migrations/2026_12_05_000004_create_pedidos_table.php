<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pedidos')) {
            return;
        }

        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero_turno')->unique();
            $table->foreignId('mesa_id')
                ->nullable()
                ->constrained('mesas')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('nombre_cliente', 100)->nullable();
            $table->string('idioma', 5)->default('es');
            $table->enum('estado', ['pendiente', 'preparando', 'listo', 'entregado', 'cancelado'])
                ->default('pendiente')
                ->index('idx_pedidos_estado');
            $table->decimal('total', 10, 2)->default(0.00);
            $table->timestamp('llamado_en')->nullable();
            $table->timestamps();

            $table->index('created_at', 'idx_pedidos_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
