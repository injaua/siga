<?php

namespace App\Modules\Examinations\Services;

use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Examinations\Models\Exame;
use App\Modules\Examinations\Models\InscricaoExame;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Calendário de exames: sem sobreposição de exames da mesma classe nem de vigilantes; inscrição
 * dos alunos matriculados na classe; registo de presenças, ocorrências e notas.
 */
class ExameService
{
    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $vigilantes
     *
     * @throws ValidationException
     */
    public function guardar(array $dados, array $vigilantes, ?Exame $exame = null): Exame
    {
        $exame ??= new Exame;
        $exame->fill($dados);

        [$inicio, $fim] = $exame->intervalo();
        $doDia = Exame::query()->whereDate('data', $exame->data)->where('estado', '!=', 'cancelado')
            ->when($exame->exists, fn ($query) => $query->whereKeyNot($exame->id))
            ->with('vigilantes:id')
            ->get()
            ->filter(function (Exame $outro) use ($inicio, $fim) {
                [$outroInicio, $outroFim] = $outro->intervalo();

                return $outroInicio < $fim && $inicio < $outroFim;
            });

        if ($doDia->contains(fn (Exame $outro) => $outro->classe === (int) $exame->classe)) {
            throw ValidationException::withMessages(['hora_inicio' => __('A :classe.ª classe já tem outro exame a essa hora.', ['classe' => $exame->classe])]);
        }

        $ocupados = $doDia->flatMap(fn (Exame $outro) => $outro->vigilantes->pluck('id'))->intersect($vigilantes);

        if ($ocupados->isNotEmpty()) {
            throw ValidationException::withMessages(['vigilantes' => __('Há vigilantes já escalados para outro exame a essa hora.')]);
        }

        return DB::transaction(function () use ($exame, $vigilantes) {
            $exame->save();
            $exame->vigilantes()->sync($vigilantes);

            return $exame;
        });
    }

    /**
     * Inscreve os alunos com matrícula activa na classe do exame (no ano lectivo do exame).
     *
     * @return int alunos inscritos agora
     */
    public function inscreverAlunos(Exame $exame): int
    {
        $alunoIds = Matricula::query()
            ->where('ano_lectivo_id', $exame->ano_lectivo_id)
            ->where('estado', EstadoMatricula::Activa->value)
            ->whereHas('turma', fn ($query) => $query->where('classe', $exame->classe))
            ->pluck('aluno_id');

        $antes = $exame->inscricoes()->count();

        InscricaoExame::query()->insertOrIgnore($alunoIds->map(fn (int $alunoId) => [
            'exame_id' => $exame->id,
            'aluno_id' => $alunoId,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());

        return $exame->inscricoes()->count() - $antes;
    }

    /**
     * Presenças e ocorrências (vigilantes) e notas (quem gere os exames).
     *
     * @param  list<array{aluno_id: int, presente?: bool|null, nota?: float|null, ocorrencia?: string|null}>  $linhas
     */
    public function registarResultados(Exame $exame, array $linhas, User $user): void
    {
        $podeLancarNotas = $user->temPermissao('exames.gerir');

        DB::transaction(function () use ($exame, $linhas, $podeLancarNotas) {
            foreach ($linhas as $linha) {
                $dados = array_intersect_key($linha, array_flip($podeLancarNotas ? ['presente', 'nota', 'ocorrencia'] : ['presente', 'ocorrencia']));

                if (($dados['presente'] ?? null) === false) {
                    $dados['nota'] = null;
                }

                $exame->inscricoes()->where('aluno_id', $linha['aluno_id'])->update($dados);
            }

            if ($podeLancarNotas && $exame->estado === 'agendado' && $exame->data->isPast()) {
                $exame->update(['estado' => 'realizado']);
            }
        });
    }

    public function isVigilante(Exame $exame, User $user): bool
    {
        return $user->professor !== null && $exame->vigilantes()->whereKey($user->professor->id)->exists();
    }
}
