<?php

namespace Tests\Feature\Modules\Identity;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perfis dos órgãos de direcção e pedagógicos da escola e as permissões que lhes cabem.
 */
class PerfisOrgaosEscolaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_school_bodies_exist_with_their_permissions(): void
    {
        $esperado = [
            'director_escola' => ['desempenho.avaliar', 'planos.aprovar', 'reunioes.gerir'],
            'director_adjunto_pedagogico' => ['desempenho.avaliar', 'atribuicoes.gerir', 'horarios.gerir'],
            'director_adjunto_pedagogico_1ciclo' => ['desempenho.avaliar', 'turmas.gerir'],
            'director_adjunto_pedagogico_2ciclo' => ['desempenho.avaliar', 'turmas.gerir'],
            'director_adjunto_internato' => ['internato.gerir', 'portaria.gerir', 'tarefas_internas.gerir'],
            'membro_colectivo_direccao' => ['planos.aprovar', 'decisoes.registar', 'rh.recrutamento'],
            'chefe_secretaria' => ['tesouraria.gerir', 'refeitorio.gerir', 'instalacoes.gerir'],
            'membro_conselho_pedagogico' => ['pedagogico.orientar', 'avaliacoes.monitorar'],
            'delegado_disciplina' => ['desempenho.avaliar', 'planificacoes.gerir'],
            'coordenador_classe' => ['pedagogico.orientar', 'reunioes.gerir'],
            'gestor_caa' => ['caa.gerir', 'documentos_partilhados.gerir'],
            'funcionario_secretaria' => ['arquivo.gerir', 'correspondencia.gerir'],
            'director_classe' => ['comportamento.registar', 'actividades.gerir'],
            'chefe_turma' => ['turma.representar'],
            'professor' => ['aulas.leccionar', 'notas.lancar'],
            'aluno' => ['portal.aluno'],
            'encarregado' => ['portal.encarregado', 'biblioteca.consultar'],
        ];

        foreach ($esperado as $slug => $permissoes) {
            $user = User::factory()->comPerfil($slug)->create();
            foreach ($permissoes as $permissao) {
                $this->assertTrue($user->temPermissao($permissao), "{$slug}: {$permissao}");
            }
        }

        $this->assertSame('Director de Turma', Perfil::doSistema('director_classe')->nome);
        $this->assertFalse(User::factory()->comPerfil('chefe_turma')->create()->temPermissao('notas.lancar'));
        $this->assertFalse(User::factory()->comPerfil('director_adjunto_internato')->create()->temPermissao('notas.lancar'));
    }
}
