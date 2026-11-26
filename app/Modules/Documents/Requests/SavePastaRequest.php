<?php

namespace App\Modules\Documents\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criar, renomear ou mover uma pasta (dentro das pastas do próprio utilizador).
 */
class SavePastaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120', 'not_regex:/[\/\\\\]/'],
            'pasta_pai_id' => ['nullable', 'integer', Rule::exists('pastas_documentos', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
