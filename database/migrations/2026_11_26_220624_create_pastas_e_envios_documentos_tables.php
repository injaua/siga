<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documentos: pastas de cada utilizador (com subpastas) e envios de documentos a pessoas,
     * com mensagem e estado de leitura (caixa de recebidos e de enviados).
     */
    public function up(): void
    {
        Schema::create('pastas_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pasta_pai_id')->nullable()->constrained('pastas_documentos')->cascadeOnDelete();
            $table->string('nome', 120);
            $table->timestamps();

            $table->index(['user_id', 'pasta_pai_id']);
        });

        Schema::table('documentos', function (Blueprint $table) {
            $table->foreignId('pasta_id')->nullable()->after('user_id')->constrained('pastas_documentos')->nullOnDelete();
        });

        Schema::create('documento_envios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $table->foreignId('remetente_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('destinatario_id')->constrained('users')->cascadeOnDelete();
            $table->text('mensagem')->nullable();
            $table->timestamp('lido_em')->nullable();
            $table->timestamps();

            $table->index(['destinatario_id', 'lido_em']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documento_envios');
        Schema::table('documentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pasta_id');
        });
        Schema::dropIfExists('pastas_documentos');
    }
};
