<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Controlo de acesso dinâmico: catálogo de permissões, perfis (do sistema ou criados por
     * cada entidade) e a atribuição de perfis e permissões directas aos utilizadores.
     */
    public function up(): void
    {
        Schema::create('permissoes', function (Blueprint $table) {
            $table->id();
            $table->string('chave', 100)->unique();
            $table->string('nome');
            $table->string('modulo', 50)->index();
            $table->json('niveis');
            $table->timestamps();
        });

        Schema::create('perfis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entidade_id')->nullable()->constrained('entidades')->cascadeOnDelete();
            $table->string('slug', 100);
            $table->string('nome');
            $table->string('grupo', 100)->nullable();
            $table->string('nivel', 20)->index();
            $table->text('descricao')->nullable();
            $table->text('restricoes')->nullable();
            $table->boolean('sistema')->default(false);
            $table->timestamps();

            $table->unique(['entidade_id', 'slug']);
        });

        Schema::create('perfil_permissao', function (Blueprint $table) {
            $table->foreignId('perfil_id')->constrained('perfis')->cascadeOnDelete();
            $table->foreignId('permissao_id')->constrained('permissoes')->cascadeOnDelete();
            $table->primary(['perfil_id', 'permissao_id']);
        });

        Schema::create('perfil_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('perfil_id')->constrained('perfis')->cascadeOnDelete();
            $table->primary(['user_id', 'perfil_id']);
        });

        Schema::create('permissao_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permissao_id')->constrained('permissoes')->cascadeOnDelete();
            $table->primary(['user_id', 'permissao_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('entidade_id')->nullable()->after('id')->constrained('entidades')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entidade_id');
        });

        Schema::dropIfExists('permissao_user');
        Schema::dropIfExists('perfil_user');
        Schema::dropIfExists('perfil_permissao');
        Schema::dropIfExists('perfis');
        Schema::dropIfExists('permissoes');
    }
};
