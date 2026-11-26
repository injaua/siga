<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Cafeteria: ementas, refeicoes_servidas.
     */
    public function up(): void
    {
        Schema::create('ementas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->date('data');
            $table->string('refeicao', 20);
            $table->string('prato');
            $table->text('descricao')->nullable();
            $table->decimal('preco', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['escola_id', 'data', 'refeicao']);
        });

        Schema::create('refeicoes_servidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ementa_id')->constrained('ementas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('pago')->default(false);
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ementa_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refeicoes_servidas');
        Schema::dropIfExists('ementas');
    }
};
