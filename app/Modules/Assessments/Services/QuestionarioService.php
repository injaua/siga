<?php

namespace App\Modules\Assessments\Services;

use App\Modules\Assessments\Models\Questao;
use App\Modules\Assessments\Models\Questionario;
use App\Modules\Assessments\Models\TentativaQuestionario;
use App\Modules\Students\Models\Aluno;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Testes online: realização pelo aluno (uma tentativa, dentro do período e da duração), correcção
 * automática das questões objectivas e correcção manual das respostas abertas. Nota de 0 a 20.
 */
class QuestionarioService
{
    /**
     * Tolerância (segundos) para a submissão depois do fim da duração (atrasos de rede).
     */
    private const TOLERANCIA = 60;

    /**
     * @throws ValidationException
     */
    public function iniciar(Questionario $questionario, Aluno $aluno): TentativaQuestionario
    {
        $existente = $questionario->tentativas()->where('aluno_id', $aluno->id)->first();

        if ($existente) {
            return $existente;
        }

        if (! $questionario->publicado || now()->lt($questionario->inicio) || now()->gt($questionario->fim)) {
            throw ValidationException::withMessages(['questionario' => __('O teste não está disponível neste momento.')]);
        }

        $ids = $questionario->questoes()->pluck('questoes.id')->all();
        if ($questionario->baralhar) {
            shuffle($ids);
        }

        $limite = $questionario->duracao_minutos ? now()->addMinutes($questionario->duracao_minutos) : null;

        return $questionario->tentativas()->create([
            'aluno_id' => $aluno->id,
            'iniciada_em' => now(),
            'limite_em' => $limite && $limite->lt($questionario->fim) ? $limite : $questionario->fim,
            'ordem' => $ids,
        ]);
    }

    /**
     * Questões da tentativa sem a solução (para o aluno responder).
     *
     * @return list<array<string, mixed>>
     */
    public function questoesParaAluno(TentativaQuestionario $tentativa): array
    {
        $questoes = $tentativa->questionario->questoes()->get()->keyBy('id');

        return collect($tentativa->ordem ?? [])->map(fn (int $id) => $questoes->get($id))->filter()->map(fn (Questao $q) => [
            'id' => $q->id,
            'tipo' => $q->tipo,
            'enunciado' => $q->enunciado,
            'cotacao' => (float) ($q->pivot->cotacao ?? $q->cotacao),
            'opcoes' => in_array($q->tipo, ['escolha_unica', 'escolha_multipla'], true) ? collect($q->opcoes ?? [])->pluck('texto')->values()->all() : null,
        ])->values()->all();
    }

    /**
     * @param  array<int|string, mixed>  $respostas  questão => índice, lista de índices, true/false ou texto
     *
     * @throws ValidationException
     */
    public function submeter(TentativaQuestionario $tentativa, array $respostas): TentativaQuestionario
    {
        if ($tentativa->submetida_em) {
            throw ValidationException::withMessages(['respostas' => __('O teste já foi submetido.')]);
        }

        if ($tentativa->limite_em && now()->gt($tentativa->limite_em->copy()->addSeconds(self::TOLERANCIA))) {
            throw ValidationException::withMessages(['respostas' => __('O tempo para responder terminou.')]);
        }

        $tentativa->forceFill(['respostas' => $respostas, 'submetida_em' => now()]);

        return $this->corrigir($tentativa);
    }

    /**
     * Correcção: automática para as questões objectivas; as abertas usam a pontuação dada pelo
     * professor (em "correccoes") e ficam pendentes até lá.
     *
     * @param  array<int|string, float|int|string>|null  $correccoes
     */
    public function corrigir(TentativaQuestionario $tentativa, ?array $correccoes = null): TentativaQuestionario
    {
        $questoes = $tentativa->questionario->questoes()->get();
        $respostas = $tentativa->respostas ?? [];
        $manuais = array_replace($tentativa->correccoes ?? [], $correccoes ?? []);
        $pontos = 0.0;
        $total = 0.0;
        $pendente = false;

        foreach ($questoes as $questao) {
            $cotacao = (float) ($questao->pivot->cotacao ?? $questao->cotacao);
            $total += $cotacao;
            $resposta = $respostas[$questao->id] ?? $respostas[(string) $questao->id] ?? null;

            if (array_key_exists($questao->id, $manuais) || array_key_exists((string) $questao->id, $manuais)) {
                $pontos += min($cotacao, max(0, (float) ($manuais[$questao->id] ?? $manuais[(string) $questao->id])));
            } elseif ($questao->tipo === 'resposta_aberta') {
                $pendente = $pendente || filled($resposta);
            } elseif ($this->correcta($questao, $resposta)) {
                $pontos += $cotacao;
            }
        }

        $tentativa->forceFill([
            'correccoes' => $manuais ?: null,
            'pontos' => round($pontos, 2),
            'total' => round($total, 2),
            'nota' => $total > 0 ? round($pontos / $total * 20, 1) : 0,
            'pendente_correcao' => $pendente,
        ])->save();

        return $tentativa;
    }

    public function correcta(Questao $questao, mixed $resposta): bool
    {
        $opcoes = collect($questao->opcoes ?? []);

        return match ($questao->tipo) {
            'escolha_unica' => is_numeric($resposta) && (bool) ($opcoes->get((int) $resposta)['correcta'] ?? false),
            'escolha_multipla' => is_array($resposta)
                && collect($resposta)->map(fn ($i) => (int) $i)->sort()->values()->all() === $opcoes->keys()->filter(fn ($i) => (bool) ($opcoes[$i]['correcta'] ?? false))->values()->all(),
            'verdadeiro_falso' => $resposta !== null && filter_var($resposta, FILTER_VALIDATE_BOOL) === filter_var($questao->resposta, FILTER_VALIDATE_BOOL),
            'resposta_curta' => is_string($resposta) && in_array($this->normalizar($resposta), array_map(fn ($r) => $this->normalizar($r), explode('|', (string) $questao->resposta)), true),
            default => false,
        };
    }

    /**
     * Converte a resposta da IA (JSON) em questões por guardar.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function questoesDeTexto(string $texto): Collection
    {
        $inicio = strpos($texto, '[');
        $fim = strrpos($texto, ']');
        $lista = $inicio !== false && $fim !== false ? json_decode(substr($texto, $inicio, $fim - $inicio + 1), true) : null;

        return collect(is_array($lista) ? $lista : [])
            ->filter(fn ($q) => is_array($q) && filled($q['enunciado'] ?? null) && in_array($q['tipo'] ?? null, Questao::TIPOS, true))
            ->map(fn (array $q) => [
                'tipo' => $q['tipo'],
                'enunciado' => Str::limit((string) $q['enunciado'], 3000, ''),
                'opcoes' => in_array($q['tipo'], ['escolha_unica', 'escolha_multipla'], true)
                    ? collect($q['opcoes'] ?? [])->filter(fn ($o) => is_array($o) && filled($o['texto'] ?? null))->map(fn ($o) => ['texto' => (string) $o['texto'], 'correcta' => (bool) ($o['correcta'] ?? false)])->values()->all()
                    : null,
                'resposta' => isset($q['resposta']) ? (is_bool($q['resposta']) ? ($q['resposta'] ? 'true' : 'false') : (string) $q['resposta']) : null,
                'cotacao' => 1,
            ])
            ->values();
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(trim(preg_replace('/\s+/', ' ', Str::ascii($texto))));
    }
}
