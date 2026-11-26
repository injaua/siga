<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Integrações externas (IA, SMS, WhatsApp) de uma escola ou rede. As credenciais ficam
     * cifradas. A escola activa a integração; pode usar as credenciais da sua rede.
     */
    public function up(): void
    {
        Schema::create('integracoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entidade_id')->constrained('entidades')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->boolean('activo')->default(false);
            $table->string('driver', 50)->nullable();
            $table->text('credenciais')->nullable();
            $table->json('opcoes')->nullable();
            $table->timestamps();

            $table->unique(['entidade_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integracoes');
    }
};
