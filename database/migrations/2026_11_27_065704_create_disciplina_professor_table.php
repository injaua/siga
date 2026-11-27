<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Disciplinas que cada professor lecciona (escolhidas entre as da escola), em vez da
     * especialidade escrita à mão. A especialidade de cada professor existente é convertida nas
     * disciplinas da escola com o mesmo nome (ex.: "Matemática, Física").
     */
    public function up(): void
    {
        Schema::create('disciplina_professor', function (Blueprint $table) {
            $table->foreignId('professor_id')->constrained('professores')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas')->cascadeOnDelete();
            $table->primary(['professor_id', 'disciplina_id']);
        });

        DB::table('professores')->whereNotNull('especialidade')->orderBy('id')->each(function (object $professor) {
            // O nome completo primeiro (ex.: "Desenho e Geometria Descritiva"), depois cada parte.
            $nomes = [trim($professor->especialidade), ...array_filter(array_map('trim', preg_split('/[,;\/]| e /u', $professor->especialidade)))];

            $disciplinas = DB::table('disciplinas')
                ->where('escola_id', $professor->escola_id)
                ->whereIn('nome', $nomes)
                ->pluck('id');

            DB::table('disciplina_professor')->insert($disciplinas->map(fn (int $id) => ['professor_id' => $professor->id, 'disciplina_id' => $id])->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disciplina_professor');
    }
};
