<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arquivo da planificação: os programas de ensino, os planos analíticos e os planos
     * quinzenais passam a ser ficheiros (Word ou PDF) carregados em pastas, uma por tipo, com
     * subpastas. O professor só os consulta: deixa de ter a permissão de os elaborar.
     */
    public function up(): void
    {
        Schema::create('pastas_planificacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->foreignId('pasta_pai_id')->nullable()->constrained('pastas_planificacao')->restrictOnDelete();
            $table->string('nome', 120);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['escola_id', 'tipo', 'pasta_pai_id']);
        });

        Schema::create('documentos_planificacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->foreignId('pasta_id')->nullable()->constrained('pastas_planificacao')->restrictOnDelete();
            $table->string('titulo');
            $table->string('ficheiro_path');
            $table->string('nome_original');
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('tamanho')->default(0);
            // Cópia em PDF dos ficheiros Word, gerada na primeira pré-visualização.
            $table->string('pdf_path')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['escola_id', 'tipo', 'pasta_id']);
        });

        Perfil::query()->whereNull('entidade_id')->where('slug', 'professor')->first()
            ?->permissoes()->detach(Permissao::query()->where('chave', 'planificacoes.gerir')->pluck('id'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documentos_planificacao');
        Schema::dropIfExists('pastas_planificacao');

        Perfil::query()->whereNull('entidade_id')->where('slug', 'professor')->first()
            ?->permissoes()->syncWithoutDetaching(Permissao::query()->where('chave', 'planificacoes.gerir')->pluck('id'));
    }
};
