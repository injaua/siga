<?php

namespace App\Modules\Identity\Requests;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Tipos de utilizador (perfis). Os criados por uma rede ou escola pertencem-lhe e destinam-se ao
 * seu nível ou a um nível abaixo (ex.: uma rede define um perfil para as suas escolas); os criados
 * pela plataforma são globais. Na edição podem alterar-se o nome, a descrição, as restrições e as
 * permissões (incluindo dos perfis do sistema); o nível não muda.
 */
class SavePerfilRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware (perfis.gerir) e, na edição, pela PerfilPolicy.
     */
    public function authorize(): bool
    {
        /** @var Perfil|null $perfil */
        $perfil = $this->route('perfil');

        return $perfil === null || $this->user()->can('update', $perfil);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Perfil|null $perfil */
        $perfil = $this->route('perfil');

        return [
            'nome' => ['required', 'string', 'max:255'],
            'grupo' => ['nullable', 'string', 'max:100'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'restricoes' => ['nullable', 'string', 'max:1000'],
            'nivel' => [$perfil ? 'prohibited' : 'required', Rule::in(array_map(fn (NivelOrganizacional $nivel) => $nivel->value, $this->niveisPermitidos()))],
            'permissoes' => ['present', 'array'],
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

            $nivel = $this->nivel();
            $aplicaveis = Permissao::doNivel($nivel)->pluck('chave')->all();

            if (array_diff($this->input('permissoes', []), $aplicaveis) !== []) {
                $validator->errors()->add('permissoes', __('Há permissões que não se aplicam a :nivel.', ['nivel' => $nivel->label()]));
            }
        }];
    }

    public function nivel(): NivelOrganizacional
    {
        /** @var Perfil|null $perfil */
        $perfil = $this->route('perfil');

        return $perfil?->nivel ?? NivelOrganizacional::from($this->input('nivel'));
    }

    /**
     * O nível de quem cria e os níveis abaixo dele.
     *
     * @return list<NivelOrganizacional>
     */
    public function niveisPermitidos(): array
    {
        return $this->user()->nivel()->abrangidos();
    }
}
