<?php

namespace App\Modules\Teachers\Requests;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Teachers\Requests\Concerns\ValidaFuncoesPedagogicas;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class SaveProfessorRequest extends FormRequest
{
    use ValidaFuncoesPedagogicas;

    /**
     * O acesso é restringido à gestão (admin/secretaria) pelo middleware da rota. As funções
     * (delegado, coordenador, director de turma…) exigem quem gere as atribuições ou os perfis;
     * as permissões adicionais, quem atribui perfis e permissões.
     */
    public function authorize(): Response|bool
    {
        $autor = $this->user();

        if ($this->has('funcoes') && ! $autor->temPermissao('atribuicoes.gerir', 'perfis.atribuir')) {
            return Response::deny(__('Sem permissão para atribuir funções.'));
        }

        if ($this->has('permissoes') && ! $autor->temPermissao('perfis.atribuir')) {
            return Response::deny(__('Sem permissão para atribuir perfis e permissões.'));
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Professor|null $professor */
        $professor = $this->route('professor');
        $escola = app(ContextoEscola::class)->id();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($professor?->user_id)],
            'password' => [$professor ? 'nullable' : 'required', 'string', Password::min(6)],
            'ativo' => ['sometimes', 'boolean'],
            'disciplinas' => [$professor ? 'sometimes' : 'required', 'array', 'min:1', 'max:20'],
            'disciplinas.*' => ['integer', 'distinct', Rule::exists('disciplinas', 'id')->where('escola_id', $escola)],
            'contacto' => ['nullable', 'string', 'max:30'],
            ...$this->regrasFuncoes(),
            'permissoes' => ['sometimes', 'array'],
            'permissoes.*' => ['string', 'distinct', Rule::in(Permissao::doNivel(NivelOrganizacional::Escola)->pluck('chave')->all())],
        ];
    }

    /**
     * Cada função tem o seu âmbito: a disciplina do delegado, o nível e o ciclo do coordenador de
     * ciclo, a classe do coordenador de classe e a turma do director de turma.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validarFuncoes($validator)];
    }
}
