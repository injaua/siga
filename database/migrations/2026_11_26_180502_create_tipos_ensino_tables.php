<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Níveis de ensino que cada escola oferece (primário, secundário) e os dois ciclos de cada um,
     * com as classes que abrangem. As escolas com turmas recebem a estrutura do Sistema Nacional
     * de Educação correspondente às classes que já leccionam.
     */
    public function up(): void
    {
        Schema::create('tipos_ensino', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->timestamps();

            $table->unique(['escola_id', 'tipo']);
        });

        Schema::create('ciclos_ensino', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_ensino_id')->constrained('tipos_ensino')->cascadeOnDelete();
            $table->unsignedTinyInteger('ciclo');
            $table->unsignedTinyInteger('classe_inicial');
            $table->unsignedTinyInteger('classe_final');
            $table->timestamps();

            $table->unique(['tipo_ensino_id', 'ciclo']);
        });

        $padroes = [
            'primario' => [1 => [1, 3], 2 => [4, 6]],
            'secundario' => [1 => [7, 9], 2 => [10, 12]],
        ];
        $agora = now();

        DB::table('turmas')
            ->select('escola_id')
            ->selectRaw('MIN(classe) as menor, MAX(classe) as maior')
            ->groupBy('escola_id')
            ->get()
            ->each(function (object $escola) use ($padroes, $agora) {
                $tipos = array_filter([
                    'primario' => $escola->menor <= 6,
                    'secundario' => $escola->maior >= 7,
                ]);

                foreach (array_keys($tipos) as $tipo) {
                    $tipoId = DB::table('tipos_ensino')->insertGetId([
                        'escola_id' => $escola->escola_id, 'tipo' => $tipo, 'created_at' => $agora, 'updated_at' => $agora,
                    ]);

                    foreach ($padroes[$tipo] as $ciclo => [$inicial, $final]) {
                        DB::table('ciclos_ensino')->insert([
                            'tipo_ensino_id' => $tipoId, 'ciclo' => $ciclo, 'classe_inicial' => $inicial, 'classe_final' => $final,
                            'created_at' => $agora, 'updated_at' => $agora,
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ciclos_ensino');
        Schema::dropIfExists('tipos_ensino');
    }
};
