<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perfil do sistema que substitui cada papel fixo anterior.
     *
     * @var array<string, array{slug: string, nome: string}>
     */
    private const CORRESPONDENCIA = [
        'admin' => ['slug' => 'escola_admin', 'nome' => 'Administrador da Escola'],
        'secretaria' => ['slug' => 'chefe_secretaria', 'nome' => 'Chefe da Secretaria'],
        'professor' => ['slug' => 'professor', 'nome' => 'Professor'],
        'aluno' => ['slug' => 'aluno', 'nome' => 'Aluno'],
        'encarregado' => ['slug' => 'encarregado', 'nome' => 'Encarregado de Educação'],
    ];

    /**
     * Os papéis fixos (coluna users.role) passam a perfis dinâmicos. As permissões de cada
     * perfil do sistema são sincronizadas pelo AcessosSeeder a partir do catálogo.
     */
    public function up(): void
    {
        $roles = DB::table('users')->distinct()->pluck('role');

        foreach ($roles as $role) {
            $perfil = self::CORRESPONDENCIA[$role] ?? null;

            if ($perfil === null) {
                continue;
            }

            $perfilId = DB::table('perfis')->whereNull('entidade_id')->where('slug', $perfil['slug'])->value('id')
                ?? DB::table('perfis')->insertGetId([
                    'slug' => $perfil['slug'],
                    'nome' => $perfil['nome'],
                    'nivel' => 'escola',
                    'sistema' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('users')->where('role', $role)->orderBy('id')->chunkById(500, function ($users) use ($perfilId) {
                DB::table('perfil_user')->insertOrIgnore($users->map(fn ($user) => [
                    'user_id' => $user->id,
                    'perfil_id' => $perfilId,
                ])->all());
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }

    /**
     * Repõe a coluna; cada utilizador recebe o papel correspondente ao seu primeiro perfil conhecido.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('aluno')->after('password')->index();
        });

        foreach (self::CORRESPONDENCIA as $role => $perfil) {
            $userIds = DB::table('perfil_user')
                ->join('perfis', 'perfis.id', '=', 'perfil_user.perfil_id')
                ->where('perfis.slug', $perfil['slug'])
                ->pluck('perfil_user.user_id');

            DB::table('users')->whereIn('id', $userIds)->update(['role' => $role]);
        }
    }
};
