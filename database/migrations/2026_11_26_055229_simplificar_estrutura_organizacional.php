<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Níveis da estrutura oficial que deixam de existir.
     *
     * @var list<string>
     */
    private const NIVEIS_REMOVIDOS = ['ministerial', 'provincial', 'distrital', 'zip'];

    /**
     * Campo da escola que guarda a designação de cada nível removido.
     *
     * @var array<string, string>
     */
    private const CAMPO_DA_ESCOLA = ['provincial' => 'provincia', 'distrital' => 'distrito', 'zip' => 'zip'];

    /**
     * A estrutura passa a ter apenas Plataforma → Rede → Escola. A província, o distrito e a ZIP
     * ficam registados nos dados de cada escola; o Super Administrador passa a Administrador
     * (conta da plataforma, sem entidade); as entidades, perfis e contas dos níveis Ministério,
     * Província, Distrito e ZIP são removidos.
     */
    public function up(): void
    {
        $this->guardarLocalizacaoNasEscolas();

        $removidas = DB::table('entidades')->whereIn('nivel', self::NIVEIS_REMOVIDOS)->pluck('id');
        $superAdmin = DB::table('perfis')->whereNull('entidade_id')->where('slug', 'super_admin')->value('id');

        $administradores = $superAdmin
            ? DB::table('perfil_user')->where('perfil_id', $superAdmin)->pluck('user_id')
            : collect();

        DB::table('users')->whereIn('id', $administradores)->update(['entidade_id' => null]);
        DB::table('users')->whereIn('entidade_id', $removidas)->whereNotIn('id', $administradores)->delete();

        if ($superAdmin) {
            DB::table('perfis')->where('id', $superAdmin)->update(['slug' => 'admin', 'nome' => 'Administrador', 'nivel' => 'plataforma']);
        }

        DB::table('perfis')->whereIn('nivel', self::NIVEIS_REMOVIDOS)->delete();
        DB::table('entidades')->whereNotNull('parent_id')->update(['parent_id' => null]);
        DB::table('entidades')->whereIn('id', $removidas)->delete();

        Schema::table('entidades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('estado_vinculo');
        });

        // Uma conta sem entidade é uma conta da plataforma: nunca resulta de eliminar uma escola.
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['entidade_id']);
            $table->foreign('entidade_id')->references('id')->on('entidades')->restrictOnDelete();
        });
    }

    /**
     * Copia para a escola as designações da estrutura superior a que estava vinculada,
     * quando a escola ainda não as tinha registadas.
     */
    private function guardarLocalizacaoNasEscolas(): void
    {
        $entidades = DB::table('entidades')->get(['id', 'nivel', 'parent_id', 'nome'])->keyBy('id');

        foreach ($entidades->where('nivel', 'escola')->whereNotNull('parent_id') as $escola) {
            $designacoes = [];
            $actual = $entidades->get($escola->parent_id);

            while ($actual !== null && count($designacoes) < 5) {
                if (isset(self::CAMPO_DA_ESCOLA[$actual->nivel])) {
                    $designacoes[self::CAMPO_DA_ESCOLA[$actual->nivel]] = $actual->nome;
                }

                $actual = $actual->parent_id ? $entidades->get($actual->parent_id) : null;
            }

            foreach ($designacoes as $campo => $nome) {
                DB::table('entidades')->where('id', $escola->id)->whereNull($campo)->update([$campo => $nome]);
            }
        }
    }

    /**
     * Repõe as colunas da estrutura oficial (as entidades removidas não são recriadas).
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['entidade_id']);
            $table->foreign('entidade_id')->references('id')->on('entidades')->nullOnDelete();
        });

        Schema::table('entidades', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('nivel')->constrained('entidades')->nullOnDelete();
            $table->string('estado_vinculo', 20)->nullable()->after('codigo');
        });

        DB::table('entidades')->where('nivel', 'escola')->update(['estado_vinculo' => 'independent']);
        DB::table('perfis')->whereNull('entidade_id')->where('slug', 'admin')->update(['slug' => 'super_admin', 'nome' => 'Super Administrador da Plataforma', 'nivel' => 'ministerial']);
    }
};
