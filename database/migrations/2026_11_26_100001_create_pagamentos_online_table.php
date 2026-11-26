<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Finance: pagamentos_online.
     */
    public function up(): void
    {
        Schema::create('pagamentos_online', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('cobranca_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('metodo', 20);
            $table->string('telefone', 20);
            $table->decimal('valor', 14, 2);
            $table->string('referencia', 30)->unique();
            $table->string('id_externo', 80)->nullable();
            $table->string('estado', 20)->default('pendente');
            $table->string('mensagem')->nullable();
            $table->foreignId('pagamento_id')->nullable()->constrained('pagamentos')->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos_online');
    }
};
