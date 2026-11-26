<?php

namespace App\Modules\Teachers\Requests;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Academic\Enums\NivelEnsino;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Planning\Enums\FuncaoPedagogica;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class SaveProfessorRequest extends FormRequest
{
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
            'especialidade' => ['nullable', 'string', 'max:255'],
            'contacto' => ['nullable', 'string', 'max:30'],
            'funcoes' => ['sometimes', 'array', 'max:20'],
            'funcoes.*.funcao' => ['required', Rule::enum(FuncaoPedagogica::class)],
            'funcoes.*.nivel' => ['nullable', Rule::enum(NivelEnsino::class)],
            'funcoes.*.ciclo' => ['nullable', Rule::enum(Ciclo::class)],
            'funcoes.*.classe' => ['nullable', 'integer', 'between:1,12'],
            'funcoes.*.disciplina_id' => ['nullable', 'integer', Rule::exists('disciplinas', 'id')->where('escola_id', $escola)],
            'funcoes.*.turma_id' => ['nullable', 'integer', Rule::exists('turmas', 'id')->where('escola_id', $escola)],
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
        return [function (Validator $validator) {
            foreach ($this->input('funcoes', []) as $indice => $dados) {
                $funcao = FuncaoPedagogica::tryFrom((string) ($dados['funcao'] ?? ''));

                foreach ($funcao?->ambitoObrigatorio() ?? [] as $campo) {
                    if (blank($dados[$campo] ?? null)) {
                        $validator->errors()->add("funcoes.{$indice}.{$campo}", __(':funcao: indique :campo.', [
                            'funcao' => $funcao->label(),
                            'campo' => ['disciplina_id' => __('a disciplina'), 'nivel' => __('o nível de ensino'), 'ciclo' => __('o ciclo'), 'classe' => __('a classe'), 'turma_id' => __('a turma')][$campo],
                        ]));
                    }
                }
            }
        }];
    }
}
