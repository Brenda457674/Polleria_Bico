<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pedidos') || Schema::hasColumn('pedidos', 'cliente_token')) {
            return;
        }

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('cliente_token', 64)
                ->nullable()
                ->index('idx_pedidos_cliente_token')
                ->after('nombre_cliente');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pedidos') || ! Schema::hasColumn('pedidos', 'cliente_token')) {
            return;
        }

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex('idx_pedidos_cliente_token');
            $table->dropColumn('cliente_token');
        });
    }
};
