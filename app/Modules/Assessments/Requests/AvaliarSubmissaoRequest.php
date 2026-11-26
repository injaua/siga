<?php

namespace App\Modules\Assessments\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AvaliarSubmissaoRequest extends FormRequest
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
            'nota' => ['required', 'numeric', 'between:0,20', 'decimal:0,1'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
