<?php

namespace App\Modules\Planning\Requests;

use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Teachers\Requests\Concerns\ValidaFuncoesPedagogicas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Atribuição de uma função pedagógica a um professor (menu Funções): o professor, a função e o
 * seu âmbito, que tem de estar no âmbito de quem atribui (o ciclo do Director Adjunto Pedagógico).
 */
class AtribuirFuncaoRequest extends FormRequest
{
    use ValidaFuncoesPedagogicas;

    /**
     * O acesso é restringido pelo middleware da rota (atribuicoes.gerir).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A função vai como uma lista de um elemento, para usar as regras das funções do professor.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['funcoes' => [$this->only(['funcao', 'nivel', 'ciclo', 'classe', 'disciplina_id', 'turma_id'])]]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'professor_id' => ['required', 'integer', Rule::exists('professores', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            ...$this->regrasFuncoes('required'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validarFuncoes($validator)];
    }
}
