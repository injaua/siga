<?php

namespace App\Modules\Assessments\Requests;

use App\Modules\Academic\Requests\StoreMaterialRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissaoRequest extends FormRequest
{
    /**
     * A autorização (aluno matriculado, dentro do prazo) é verificada no controlador.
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
            'resposta' => ['nullable', 'required_without:ficheiro', 'string', 'max:20000'],
            'ficheiro' => [
                'nullable', 'required_without:resposta', 'file', 'max:20480',
                'mimes:'.StoreMaterialRequest::EXTENSOES, 'extensions:'.StoreMaterialRequest::EXTENSOES,
            ],
        ];
    }
}
