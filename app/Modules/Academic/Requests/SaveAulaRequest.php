<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveAulaRequest extends FormRequest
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
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'data' => ['required', 'date'],
        ];
    }
}
