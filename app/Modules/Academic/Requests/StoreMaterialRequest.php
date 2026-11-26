<?php

namespace App\Modules\Academic\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
{
    /**
     * Extensões aceites para materiais de apoio (PDF, documentos, slides, folhas, imagens).
     */
    public const EXTENSOES = 'pdf,doc,docx,ppt,pptx,xls,xlsx,odt,odp,txt,jpg,jpeg,png,zip';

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
            'titulo' => ['nullable', 'string', 'max:255'],
            'ficheiro' => ['required', 'file', 'max:20480', 'mimes:'.self::EXTENSOES, 'extensions:'.self::EXTENSOES],
        ];
    }
}
