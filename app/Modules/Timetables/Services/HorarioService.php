<?php

namespace App\Modules\Timetables\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Regras da grelha horária: cada turma tem uma disciplina por tempo, o professor não pode
 * estar em duas turmas ao mesmo tempo, a sala não pode ser partilhada em simultâneo e não
 * se ultrapassa a carga horária semanal definida para a disciplina na turma.
 */
class HorarioService
{
    /**
     * Valida e grava uma célula da grelha (nova ou movida).
     *
     * @throws ValidationException
     */
    public function alocar(TurmaDisciplina $turmaDisciplina, DiaSemana $dia, TempoLectivo $tempo, ?string $sala = null, ?Horario $horario = null): Horario
    {
        $turmaDisciplina->loadMissing(['turma', 'disciplina', 'professor.user']);
        $sala = filled($sala) ? trim($sala) : null;

        $this->validar($turmaDisciplina, $dia, $tempo, $sala, $horario);

        $horario ??= new Horario;
        $horario->fill([
            'turma_id' => $turmaDisciplina->turma_id,
            'turma_disciplina_id' => $turmaDisciplina->id,
            'dia_semana' => $dia,
            'tempo_lectivo_id' => $tempo->id,
            'sala' => $sala,
        ])->save();

        return $horario;
    }

    /**
     * @throws ValidationException
     */
    public function validar(TurmaDisciplina $turmaDisciplina, DiaSemana $dia, TempoLectivo $tempo, ?string $sala, ?Horario $ignorar = null): void
    {
        $turma = $turmaDisciplina->turma;
        $momento = __('no :numero.º tempo :dia', ['numero' => $tempo->numero, 'dia' => $dia->comPreposicao()]);

        if ($turma->turno !== null && $tempo->turno !== $turma->turno) {
            $this->falhar('tempo_lectivo_id', __('Este tempo lectivo pertence ao turno :turno_tempo, mas a turma :turma é do turno :turno_turma.', [
                'turno_tempo' => __($tempo->turno),
                'turma' => $turma->nome,
                'turno_turma' => __($turma->turno),
            ]));
        }

        $ocupado = Horario::query()
            ->with('turmaDisciplina.disciplina')
            ->where('turma_id', $turma->id)
            ->where('dia_semana', $dia->value)
            ->where('tempo_lectivo_id', $tempo->id)
            ->when($ignorar, fn ($query) => $query->whereKeyNot($ignorar->id))
            ->first();

        if ($ocupado) {
            $this->falhar('tempo_lectivo_id', __('A turma :turma já tem :disciplina :momento.', [
                'turma' => $turma->nome,
                'disciplina' => $ocupado->turmaDisciplina->disciplina->nome,
                'momento' => $momento,
            ]));
        }

        $this->validarCargaHoraria($turmaDisciplina, $ignorar);

        $simultaneos = $this->aulasSimultaneas($turma->ano_lectivo_id, $dia, $tempo, $ignorar);

        if ($turmaDisciplina->professor_id !== null) {
            $conflito = $simultaneos->first(fn (Horario $outro) => $outro->turmaDisciplina->professor_id === $turmaDisciplina->professor_id);

            if ($conflito) {
                $this->falhar('professor', __('O professor :professor já tem aula de :disciplina na turma :turma :dia (:inicio–:fim).', [
                    'professor' => $turmaDisciplina->professor->user->name,
                    'disciplina' => $conflito->turmaDisciplina->disciplina->nome,
                    'turma' => $conflito->turma->nome,
                    'dia' => $dia->comPreposicao(),
                    'inicio' => TempoLectivo::formatarHora($conflito->tempoLectivo->hora_inicio),
                    'fim' => TempoLectivo::formatarHora($conflito->tempoLectivo->hora_fim),
                ]));
            }
        }

        $salaEfectiva = $sala ?? $turma->sala;

        if ($salaEfectiva !== null) {
            $conflito = $simultaneos->first(fn (Horario $outro) => $outro->turma_id !== $turma->id
                && mb_strtolower($outro->sala ?? $outro->turma->sala ?? '') === mb_strtolower($salaEfectiva));

            if ($conflito) {
                $this->falhar('sala', __('A sala :sala já está ocupada pela turma :turma :momento.', [
                    'sala' => $salaEfectiva,
                    'turma' => $conflito->turma->nome,
                    'momento' => $momento,
                ]));
            }
        }
    }

    /**
     * @throws ValidationException
     */
    private function validarCargaHoraria(TurmaDisciplina $turmaDisciplina, ?Horario $ignorar): void
    {
        if ($turmaDisciplina->carga_horaria === null) {
            return;
        }

        $alocados = $turmaDisciplina->horarios()
            ->when($ignorar, fn ($query) => $query->whereKeyNot($ignorar->id))
            ->count();

        if ($alocados >= $turmaDisciplina->carga_horaria) {
            $this->falhar('turma_disciplina_id', __(':disciplina já tem os :carga tempos semanais previstos para a turma :turma. Aumente a carga horária ou retire outro tempo.', [
                'disciplina' => $turmaDisciplina->disciplina->nome,
                'carga' => $turmaDisciplina->carga_horaria,
                'turma' => $turmaDisciplina->turma->nome,
            ]));
        }
    }

    /**
     * Aulas do mesmo ano lectivo, no mesmo dia, cujo tempo se sobrepõe ao indicado (de qualquer turno).
     *
     * @return Collection<int, Horario>
     */
    private function aulasSimultaneas(int $anoLectivoId, DiaSemana $dia, TempoLectivo $tempo, ?Horario $ignorar): Collection
    {
        return Horario::query()
            ->with(['turma', 'tempoLectivo', 'turmaDisciplina.disciplina'])
            ->where('dia_semana', $dia->value)
            ->whereHas('turma', fn ($query) => $query->where('ano_lectivo_id', $anoLectivoId))
            ->whereHas('tempoLectivo', fn ($query) => $query
                ->where('hora_inicio', '<', $tempo->hora_fim)
                ->where('hora_fim', '>', $tempo->hora_inicio))
            ->when($ignorar, fn ($query) => $query->whereKeyNot($ignorar->id))
            ->get();
    }

    /**
     * Dados da grelha de uma turma: tempos do seu turno, disciplinas (com carga e tempos já
     * atribuídos) e as células preenchidas.
     *
     * @return array<string, mixed>
     */
    public function grelhaDaTurma(Turma $turma): array
    {
        $turma->loadMissing('anoLectivo');

        $turmaDisciplinas = $turma->turmaDisciplinas()
            ->with(['disciplina', 'professor.user'])
            ->withCount('horarios')
            ->get()
            ->sortBy('disciplina.nome')
            ->values();

        $aulas = $turma->horarios()->get();

        $tempos = TempoLectivo::query()
            ->when($turma->turno, fn ($query) => $query->where('turno', $turma->turno))
            ->orderBy('hora_inicio')
            ->get();

        return [
            'turma' => [
                'id' => $turma->id,
                'nome' => $turma->nome,
                'classe' => $turma->classe,
                'turno' => $turma->turno,
                'sala' => $turma->sala,
                'ano_lectivo' => $turma->anoLectivo->ano,
            ],
            'dias' => $this->dias($aulas),
            'tempos' => $tempos->map(fn (TempoLectivo $tempo) => $this->formatarTempo($tempo))->values(),
            'disciplinas' => $turmaDisciplinas->map(fn (TurmaDisciplina $turmaDisciplina) => [
                'id' => $turmaDisciplina->id,
                'disciplina' => [
                    'id' => $turmaDisciplina->disciplina->id,
                    'nome' => $turmaDisciplina->disciplina->nome,
                    'codigo' => $turmaDisciplina->disciplina->codigo,
                ],
                'professor' => $turmaDisciplina->professor ? [
                    'id' => $turmaDisciplina->professor->id,
                    'name' => $turmaDisciplina->professor->user->name,
                ] : null,
                'carga_horaria' => $turmaDisciplina->carga_horaria,
                'tempos_alocados' => $turmaDisciplina->horarios_count,
            ]),
            'aulas' => $aulas->map(fn (Horario $horario) => $this->formatarAula($horario))->values(),
        ];
    }

    /**
     * Horário semanal de um professor no ano lectivo (todas as suas turmas).
     *
     * @return array<string, mixed>
     */
    public function grelhaDoProfessor(Professor $professor, int $anoLectivoId): array
    {
        $aulas = Horario::query()
            ->with(['turma', 'tempoLectivo', 'turmaDisciplina.disciplina'])
            ->whereHas('turmaDisciplina', fn ($query) => $query->where('professor_id', $professor->id))
            ->whereHas('turma', fn ($query) => $query->where('ano_lectivo_id', $anoLectivoId))
            ->get();

        $turnos = $professor->turmaDisciplinas()
            ->whereHas('turma', fn ($query) => $query->where('ano_lectivo_id', $anoLectivoId))
            ->with('turma')
            ->get()
            ->pluck('turma.turno')
            ->filter()
            ->unique();

        $tempos = TempoLectivo::query()
            ->whereIn('turno', $turnos)
            ->orWhereIn('id', $aulas->pluck('tempo_lectivo_id'))
            ->orderBy('hora_inicio')
            ->get();

        return [
            'professor' => ['id' => $professor->id, 'name' => $professor->user->name],
            'dias' => $this->dias($aulas),
            'tempos' => $tempos->map(fn (TempoLectivo $tempo) => $this->formatarTempo($tempo))->values(),
            'aulas' => $aulas->map(fn (Horario $horario) => [
                ...$this->formatarAula($horario),
                'turma' => $horario->turma->nome,
                'disciplina' => $horario->turmaDisciplina->disciplina->nome,
                'codigo' => $horario->turmaDisciplina->disciplina->codigo,
                'sala_efectiva' => $horario->sala ?? $horario->turma->sala,
            ])->values(),
            'total_tempos' => $aulas->count(),
        ];
    }

    /**
     * Dias de segunda a sexta; o sábado só aparece se já tiver aulas.
     *
     * @param  Collection<int, Horario>  $aulas
     * @return list<array{value: int, label: string, abreviatura: string}>
     */
    private function dias(Collection $aulas): array
    {
        $temSabado = $aulas->contains(fn (Horario $horario) => $horario->dia_semana === DiaSemana::Sabado);

        return collect(DiaSemana::cases())
            ->filter(fn (DiaSemana $dia) => $dia !== DiaSemana::Sabado || $temSabado)
            ->map(fn (DiaSemana $dia) => ['value' => $dia->value, 'label' => $dia->label(), 'abreviatura' => $dia->abreviatura()])
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, turno: string, numero: int, hora_inicio: string, hora_fim: string}
     */
    public function formatarTempo(TempoLectivo $tempo): array
    {
        return [
            'id' => $tempo->id,
            'turno' => $tempo->turno,
            'numero' => $tempo->numero,
            'hora_inicio' => TempoLectivo::formatarHora($tempo->hora_inicio),
            'hora_fim' => TempoLectivo::formatarHora($tempo->hora_fim),
        ];
    }

    /**
     * @return array{id: int, turma_id: int, turma_disciplina_id: int, dia_semana: int, tempo_lectivo_id: int, sala: string|null}
     */
    public function formatarAula(Horario $horario): array
    {
        return [
            'id' => $horario->id,
            'turma_id' => $horario->turma_id,
            'turma_disciplina_id' => $horario->turma_disciplina_id,
            'dia_semana' => $horario->dia_semana->value,
            'tempo_lectivo_id' => $horario->tempo_lectivo_id,
            'sala' => $horario->sala,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function falhar(string $campo, string $mensagem): never
    {
        throw ValidationException::withMessages([$campo => $mensagem]);
    }
}
