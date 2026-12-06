<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('tipo_entrega', 20)->default('domicilio');
            $table->string('metodo_pago', 20)->default('transferencia');
            $table->decimal('costo_envio', 8, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['tipo_entrega', 'metodo_pago', 'costo_envio']);
        });
    }
};
