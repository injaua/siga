<?php

namespace App\Modules\Organizations\Requests;

use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Registo (com o respectivo administrador) e edição de escolas e redes de escolas.
 *
 * A Plataforma regista redes e escolas e pode integrar uma escola numa rede (ou retirá-la);
 * uma rede regista escolas que ficam automaticamente na própria rede. A província, o distrito
 * e a ZIP são dados da escola.
 */
class SaveEntidadeRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware (estrutura.gerir) e, na edição, pela EntidadePolicy.
     */
    public function authorize(): bool
    {
        /** @var Entidade|null $entidade */
        $entidade = $this->route('entidade');

        return $entidade === null || $this->user()->can('update', $entidade);
    }

    /**
     * As escolas registadas por uma rede pertencem sempre a essa rede.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->route('entidade') && $this->user()->nivel() === NivelOrganizacional::Rede) {
            $this->merge(['rede_id' => $this->user()->entidade_id]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Entidade|null $entidade */
        $entidade = $this->route('entidade');
        $nivel = $entidade?->nivel ?? NivelOrganizacional::tryFrom((string) $this->input('nivel'));
        $criar = $entidade === null;
        $alteraRede = $criar || ($entidade->isEscola() && $this->user()->isPlataforma());

        return [
            'nivel' => [$criar ? 'required' : 'prohibited', Rule::in(array_map(fn (NivelOrganizacional $item) => $item->value, $this->user()->nivel()->criaveis()))],
            'rede_id' => [$alteraRede ? 'nullable' : 'prohibited', 'integer', Rule::exists('entidades', 'id')->where('nivel', NivelOrganizacional::Rede->value)],
            'nome' => ['required', 'string', 'max:255'],
            'codigo' => ['nullable', 'string', 'max:50', Rule::unique('entidades', 'codigo')->where('nivel', $nivel?->value)->ignore($entidade)],
            'provincia' => ['nullable', 'string', 'max:100'],
            'distrito' => ['nullable', 'string', 'max:100'],
            'zip' => ['nullable', 'string', 'max:100'],
            'localizacao' => ['nullable', 'string', 'max:255'],
            'contacto' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'tipo_escola' => ['nullable', 'string', 'max:50'],
            'nivel_ensino' => ['nullable', 'string', 'max:100'],

            'administrador' => [$criar ? 'required' : 'prohibited', 'array'],
            'administrador.name' => [$criar ? 'required' : 'prohibited', 'string', 'max:255'],
            'administrador.email' => [$criar ? 'required' : 'prohibited', 'email', 'max:255', Rule::unique('users', 'email')],
            'administrador.password' => [$criar ? 'required' : 'prohibited', 'string', Password::min(6)],

            'director' => $criar && $nivel === NivelOrganizacional::Escola ? ['nullable', 'array'] : ['prohibited'],
            'director.name' => ['required_with:director', 'string', 'max:255'],
            'director.email' => ['required_with:director', 'email', 'max:255', Rule::unique('users', 'email'), 'different:administrador.email'],
            'director.password' => ['required_with:director', 'string', Password::min(6)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('rede_id')) {
                return;
            }

            /** @var Entidade|null $entidade */
            $entidade = $this->route('entidade');
            $nivel = $entidade?->nivel ?? NivelOrganizacional::from($this->input('nivel'));

            if ($nivel !== NivelOrganizacional::Escola) {
                $validator->errors()->add('rede_id', __('Apenas escolas pertencem a uma rede.'));
            } elseif (! $this->user()->abrange($this->integer('rede_id'))) {
                $validator->errors()->add('rede_id', __('A entidade não está no seu âmbito de gestão.'));
            }
        }];
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDaEntidade(): array
    {
        return $this->safe()->except(['administrador', 'director']);
    }
}
