<?php

namespace App\Modules\Teachers\Requests\Concerns;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Academic\Enums\NivelEnsino;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Planning\Enums\FuncaoPedagogica;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação das funções pedagógicas de um professor (delegado de disciplina, coordenador de
 * ciclo e de classe, director de turma, membro do conselho da escola) e do seu âmbito. Quem as
 * atribui com um âmbito (o Director Adjunto Pedagógico de um ciclo) só atribui funções do seu ciclo.
 *
 * @mixin FormRequest
 */
trait ValidaFuncoesPedagogicas
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function regrasFuncoes(string $obrigatorio = 'sometimes'): array
    {
        $escola = app(ContextoEscola::class)->id();

        return [
            'funcoes' => [$obrigatorio, 'array', 'max:20'],
            'funcoes.*.funcao' => ['required', Rule::enum(FuncaoPedagogica::class)],
            'funcoes.*.nivel' => ['nullable', Rule::enum(NivelEnsino::class)],
            'funcoes.*.ciclo' => ['nullable', Rule::enum(Ciclo::class)],
            'funcoes.*.classe' => ['nullable', 'integer', 'between:1,12'],
            'funcoes.*.disciplina_id' => ['nullable', 'integer', Rule::exists('disciplinas', 'id')->where('escola_id', $escola)],
            'funcoes.*.turma_id' => ['nullable', 'integer', Rule::exists('turmas', 'id')->where('escola_id', $escola)],
        ];
    }

    /**
     * Cada função tem o seu âmbito (a disciplina do delegado, o nível e o ciclo do coordenador de
     * ciclo, a classe do coordenador de classe e a turma do director de turma), que tem de estar
     * no âmbito de quem a atribui.
     */
    protected function validarFuncoes(Validator $validator): void
    {
        $ambito = app(AmbitoPedagogico::class);

        foreach ($this->input('funcoes', []) as $indice => $dados) {
            $funcao = FuncaoPedagogica::tryFrom((string) ($dados['funcao'] ?? ''));
            $emFalta = false;

            foreach ($funcao?->ambitoObrigatorio() ?? [] as $campo) {
                if (blank($dados[$campo] ?? null)) {
                    $emFalta = true;
                    $validator->errors()->add("funcoes.{$indice}.{$campo}", __(':funcao: indique :campo.', [
                        'funcao' => $funcao->label(),
                        'campo' => ['disciplina_id' => __('a disciplina'), 'nivel' => __('o nível de ensino'), 'ciclo' => __('o ciclo'), 'classe' => __('a classe'), 'turma_id' => __('a turma')][$campo],
                    ]));
                }
            }

            if ($funcao !== null && ! $emFalta && ! $ambito->abrangeFuncao($this->user(), $dados)) {
                $validator->errors()->add("funcoes.{$indice}.funcao", __(':funcao: só pode atribuir funções do seu ciclo.', ['funcao' => $funcao->label()]));
            }
        }
    }
}
