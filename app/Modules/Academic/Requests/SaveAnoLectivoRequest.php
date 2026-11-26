<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAnoLectivoRequest extends FormRequest
{
    /**
     * O acesso é restringido ao administrador pelo middleware da rota.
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
        /** @var AnoLectivo|null $anoLectivo */
        $anoLectivo = $this->route('ano_lectivo');

        return [
            'ano' => ['required', 'integer', 'between:2000,2100', Rule::unique('anos_lectivos', 'ano')->where('escola_id', app(ContextoEscola::class)->id())->ignore($anoLectivo)],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after:data_inicio'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
