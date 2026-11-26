<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Enums\TipoConteudo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveConteudoAulaRequest extends FormRequest
{
    /**
     * A autorização (professor da disciplina) é verificada no controlador via policy.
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
        $exigeUrl = in_array($this->input('tipo'), [TipoConteudo::Video->value, TipoConteudo::Link->value], true);

        return [
            'tipo' => ['required', Rule::enum(TipoConteudo::class)],
            'titulo' => ['nullable', 'string', 'max:255'],
            'conteudo' => array_values(array_filter([
                'required', 'string', 'max:20000',
                $exigeUrl ? 'url:http,https' : null,
            ])),
        ];
    }
}
