<?php

namespace App\Modules\Identity\Requests;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Criação e edição de utilizadores em qualquer nível: a entidade (escola ou rede) tem de estar
 * no âmbito de quem gere, e os perfis e permissões têm de ser aplicáveis ao nível dessa entidade.
 * Sem entidade (entidade_id nulo) o utilizador é uma conta da plataforma, que só a própria
 * plataforma cria.
 */
class SaveUserRequest extends FormRequest
{
    /**
     * Perfis que exigem a ficha correspondente, criada no respectivo módulo.
     *
     * @var array<string, string>
     */
    private const PERFIS_COM_FICHA = ['aluno' => 'aluno', 'professor' => 'professor', 'encarregado' => 'encarregado'];

    /**
     * O acesso à gestão de utilizadores é restringido pelo middleware da rota (utilizadores.gerir);
     * aqui verifica-se o âmbito (UserPolicy), a atribuição de perfis e a redefinição de senhas.
     */
    public function authorize(): Response|bool
    {
        $autor = $this->user();
        $alvo = $this->alvo();

        if ($alvo !== null && ($resposta = Gate::inspect('update', $alvo))->denied()) {
            return $resposta;
        }

        if (! $this->isPropriaConta() && ($this->has('perfis') || $this->has('permissoes')) && ! $autor->temPermissao('perfis.atribuir')) {
            return Response::deny(__('Sem permissão para atribuir perfis e permissões.'));
        }

        if ($alvo !== null && ! $this->isPropriaConta() && filled($this->input('password')) && ! $autor->temPermissao('utilizadores.redefinir_senha')) {
            return Response::deny(__('Sem permissão para redefinir senhas.'));
        }

        return true;
    }

    /**
     * Utilizador em edição (nulo na criação).
     */
    public function alvo(): ?User
    {
        return $this->route('user');
    }

    /**
     * Ninguém altera o seu próprio estado, entidade ou perfis (evita perder o acesso).
     */
    public function isPropriaConta(): bool
    {
        return $this->alvo()?->is($this->user()) ?? false;
    }

    /**
     * Sem entidade indicada, o novo utilizador pertence à escola ou rede de quem o cria.
     * A plataforma tem de indicar sempre a entidade (ou nula, para uma conta da plataforma).
     */
    protected function prepareForValidation(): void
    {
        if (! $this->route('user') && ! $this->has('entidade_id') && ! $this->user()->isPlataforma()) {
            $this->merge(['entidade_id' => $this->user()->entidade_id]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(6)],
            'entidade_id' => [$user ? 'sometimes' : 'present', 'nullable', 'integer', Rule::exists('entidades', 'id')],
            'ativo' => ['sometimes', 'boolean'],
            'perfis' => ['sometimes', 'array'],
            'perfis.*' => ['integer', 'distinct', Rule::exists('perfis', 'id')],
            'permissoes' => ['sometimes', 'array'],
            'permissoes.*' => ['string', 'distinct', Rule::exists('permissoes', 'chave')],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->has('entidade_id') && ! $this->user()->abrange($this->input('entidade_id'))) {
                $validator->errors()->add('entidade_id', __('A entidade não está no seu âmbito de gestão.'));

                return;
            }

            $entidade = $this->entidadeDestino();
            $nivel = $entidade?->nivel ?? NivelOrganizacional::Plataforma;
            $atribuiveis = Perfil::query()->atribuiveisEm($entidade)->pluck('id')->all();

            if (array_diff($this->input('perfis', []), $atribuiveis) !== []) {
                $validator->errors()->add('perfis', __('Há perfis que não podem ser atribuídos em :nivel.', ['nivel' => $nivel->label()]));
            }

            $aplicaveis = Permissao::doNivel($nivel)->pluck('chave')->all();

            if (array_diff($this->input('permissoes', []), $aplicaveis) !== []) {
                $validator->errors()->add('permissoes', __('Há permissões que não se aplicam a :nivel.', ['nivel' => $nivel->label()]));
            }

            // Alunos, professores e encarregados são criados nos respectivos módulos (com a ficha).
            if (! $this->isPropriaConta() && $this->atribuiPerfilSemFicha()) {
                $validator->errors()->add('perfis', __('Crie alunos e professores nos respectivos menus, e encarregados de educação na ficha do aluno.'));
            }

            // A administração geral (ex.: Administrador) só é atribuída por quem a tem.
            if (! $this->user()->temPermissao('perfis.sistema') && $this->concedeReservadas()) {
                $validator->errors()->add('perfis', __('Apenas a administração da plataforma pode conceder permissões de administração geral.'));
            }
        }];
    }

    private function atribuiPerfilSemFicha(): bool
    {
        $slugs = Perfil::query()->whereIn('id', $this->input('perfis', []))->whereNull('entidade_id')->pluck('slug');
        $alvo = $this->alvo();

        foreach (self::PERFIS_COM_FICHA as $slug => $relacao) {
            if ($slugs->contains($slug) && ($alvo === null || $alvo->{$relacao} === null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dados da conta a guardar: sem senha vazia e, na própria conta, sem estado nem entidade.
     *
     * @return array<string, mixed>
     */
    public function dadosDaConta(): array
    {
        $dados = $this->safe()->only(['name', 'email', 'password', 'ativo', 'entidade_id']);

        if (blank($dados['password'] ?? null)) {
            unset($dados['password']);
        }

        if ($this->isPropriaConta()) {
            unset($dados['ativo'], $dados['entidade_id']);
        }

        return $dados;
    }

    /**
     * Perfis a atribuir (nulo = não alterar).
     *
     * @return list<int>|null
     */
    public function perfis(): ?array
    {
        return $this->has('perfis') && ! $this->isPropriaConta() ? $this->input('perfis', []) : null;
    }

    /**
     * Permissões directas a atribuir (nulo = não alterar).
     *
     * @return list<string>|null
     */
    public function permissoes(): ?array
    {
        return $this->has('permissoes') && ! $this->isPropriaConta() ? $this->input('permissoes', []) : null;
    }

    private function concedeReservadas(): bool
    {
        if (array_intersect($this->input('permissoes', []), CatalogoAcessos::RESERVADAS) !== []) {
            return true;
        }

        return Perfil::query()
            ->whereIn('id', $this->input('perfis', []))
            ->whereHas('permissoes', fn ($query) => $query->whereIn('chave', CatalogoAcessos::RESERVADAS))
            ->exists();
    }

    /**
     * Entidade a que o utilizador fica a pertencer (nula = conta da plataforma).
     */
    public function entidadeDestino(): ?Entidade
    {
        $user = $this->alvo();
        $id = $this->has('entidade_id') ? $this->input('entidade_id') : $user?->entidade_id;

        return $id ? Entidade::query()->find($id) : null;
    }
}
