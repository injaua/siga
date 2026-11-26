<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo HumanResources: funcionarios, vagas, candidaturas, faltas_funcionarios, ausencias, processamentos_salariais, recibos_salario.
     */
    public function up(): void
    {
        Schema::create('funcionarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('professor_id')->nullable()->constrained('professores')->nullOnDelete();
            $table->string('nome');
            $table->string('bi', 30)->nullable();
            $table->string('nuit', 20)->nullable();
            $table->char('sexo', 1)->nullable();
            $table->date('data_nascimento')->nullable();
            $table->string('contacto', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('cargo');
            $table->string('departamento', 100)->nullable();
            $table->string('tipo_vinculo', 20)->default('efectivo');
            $table->date('data_admissao');
            $table->date('data_saida')->nullable();
            $table->decimal('salario_base', 14, 2)->default(0);
            $table->decimal('subsidios', 14, 2)->default(0);
            $table->string('banco', 100)->nullable();
            $table->string('nib', 40)->nullable();
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
        });

        Schema::create('vagas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->string('cargo');
            $table->text('descricao')->nullable();
            $table->text('requisitos')->nullable();
            $table->unsignedSmallInteger('quantidade')->default(1);
            $table->date('data_limite')->nullable();
            $table->string('estado', 20)->default('aberta');
            $table->timestamps();
        });

        Schema::create('candidaturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('vaga_id')->constrained('vagas')->cascadeOnDelete();
            $table->string('nome');
            $table->string('contacto', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('nome_original')->nullable();
            $table->string('estado', 20)->default('recebida');
            $table->text('observacoes')->nullable();
            $table->foreignId('funcionario_id')->nullable()->constrained('funcionarios')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('faltas_funcionarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->cascadeOnDelete();
            $table->date('data');
            $table->string('tipo', 20)->default('injustificada');
            $table->decimal('dias', 4, 1)->default(1);
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ausencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->date('inicio');
            $table->date('fim');
            $table->unsignedSmallInteger('dias');
            $table->string('motivo')->nullable();
            $table->string('estado', 20)->default('pedida');
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decidido_em')->nullable();
            $table->string('observacao_decisao')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('processamentos_salariais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('referencia', 7);
            $table->string('estado', 20)->default('rascunho');
            $table->decimal('total_bruto', 14, 2)->default(0);
            $table->decimal('total_descontos', 14, 2)->default(0);
            $table->decimal('total_liquido', 14, 2)->default(0);
            $table->dateTime('fechado_em')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['escola_id', 'referencia']);
        });

        Schema::create('recibos_salario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processamento_salarial_id')->constrained('processamentos_salariais')->cascadeOnDelete();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->restrictOnDelete();
            $table->decimal('salario_base', 14, 2);
            $table->decimal('subsidios', 14, 2)->default(0);
            $table->decimal('dias_falta', 4, 1)->default(0);
            $table->decimal('desconto_faltas', 14, 2)->default(0);
            $table->decimal('inss', 14, 2)->default(0);
            $table->decimal('irps', 14, 2)->default(0);
            $table->decimal('outros_descontos', 14, 2)->default(0);
            $table->decimal('liquido', 14, 2);
            $table->timestamps();

            $table->unique(['processamento_salarial_id', 'funcionario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recibos_salario');
        Schema::dropIfExists('processamentos_salariais');
        Schema::dropIfExists('ausencias');
        Schema::dropIfExists('faltas_funcionarios');
        Schema::dropIfExists('candidaturas');
        Schema::dropIfExists('vagas');
        Schema::dropIfExists('funcionarios');
    }
};
