<?php

namespace App\Modules\Academic\Policies;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\User;

/**
 * Toda a actividade pedagógica (aulas, conteúdos, tarefas, notas, presenças)
 * pertence a uma turma/disciplina, pelo que as permissões derivam desta ligação.
 */
class TurmaDisciplinaPolicy
{
    /**
     * Consultar: quem supervisiona a pedagogia da escola, o professor da disciplina, alunos matriculados na turma
     * e os respectivos encarregados de educação.
     */
    public function view(User $user, TurmaDisciplina $turmaDisciplina): bool
    {
        return ($user->supervisionaPedagogia() && $this->ambito()->abrangeTurmaDisciplina($user, $turmaDisciplina, 'pedagogico.supervisionar', 'pautas.ver'))
            || $turmaDisciplina->isLeccionadaPor($user)
            || $turmaDisciplina->temAlunoMatriculado($user)
            || $turmaDisciplina->temEducandoMatriculado($user);
    }

    /**
     * Leccionar (criar aulas, conteúdos, tarefas, registar presenças, avaliar): apenas o
     * professor atribuído, desde que o seu perfil lhe permita leccionar.
     */
    public function leccionar(User $user, TurmaDisciplina $turmaDisciplina): bool
    {
        return $turmaDisciplina->isLeccionadaPor($user) && $user->temPermissao('aulas.leccionar');
    }

    /**
     * Lançar notas: apenas o professor que lecciona a disciplina e com a permissão para o fazer.
     */
    public function lancarNotas(User $user, TurmaDisciplina $turmaDisciplina): bool
    {
        return $turmaDisciplina->isLeccionadaPor($user) && $user->temPermissao('notas.lancar');
    }

    /**
     * Consultar dados de todos os alunos (DEC, frequência, submissões): quem supervisiona a
     * pedagogia ou consulta as pautas (no seu âmbito, se o tiver), ou o professor.
     */
    public function acompanhar(User $user, TurmaDisciplina $turmaDisciplina): bool
    {
        return ($user->temPermissao('pedagogico.supervisionar', 'pautas.ver') && $this->ambito()->abrangeTurmaDisciplina($user, $turmaDisciplina, 'pedagogico.supervisionar', 'pautas.ver'))
            || $turmaDisciplina->isLeccionadaPor($user);
    }

    /**
     * Âmbito da gestão pedagógica (ciclo, classe, turma ou disciplina).
     */
    private function ambito(): AmbitoPedagogico
    {
        return app(AmbitoPedagogico::class);
    }

    /**
     * Participar como aluno (submeter tarefas). O encarregado apenas acompanha.
     */
    public function participar(User $user, TurmaDisciplina $turmaDisciplina): bool
    {
        return $user->temPermissao('tarefas.submeter') && $turmaDisciplina->temAlunoMatriculado($user);
    }
}
