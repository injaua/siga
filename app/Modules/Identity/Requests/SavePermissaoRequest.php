<?php

namespace App\Modules\Identity\Requests;

use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição de permissões do catálogo pela administração da plataforma.
 *
 * Das permissões do sistema (que controlam funcionalidades da aplicação) só se alteram o nome e
 * a descrição; nas permissões criadas pela administração alteram-se também o módulo e os níveis.
 */
class SavePermissaoRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware da rota (permissoes.gerir).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Permissao|null $permissao */
        $permissao = $this->route('permissao');
        $estrutural = $permissao?->sistema ? 'prohibited' : 'required';

        return [
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'modulo' => [$estrutural, Rule::in(array_keys(CatalogoAcessos::MODULOS))],
            'niveis' => [$estrutural, 'array', 'min:1'],
            'niveis.*' => ['distinct', Rule::in(array_map(fn (NivelOrganizacional $nivel) => $nivel->value, NivelOrganizacional::entidades()))],
        ];
    }
}
