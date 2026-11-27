<?php

namespace App\Modules\IndividualRecords\Requests;

use App\Shared\Requests\Concerns\AceitaCarregamento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Carregamento de um documento para o processo individual de uma pessoa. O ficheiro pode chegar
 * em partes (CarregamentoService), para passar o limite de upload do PHP.
 */
class CarregarDocumentosProcessoRequest extends FormRequest
{
    use AceitaCarregamento;

    /**
     * O acesso é restringido pelo middleware da rota (processos_individuais.gerir).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->usarCarregamento('ficheiro');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ficheiro' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,odt,ods,txt,jpg,jpeg,png,webp'],
            'titulo' => ['nullable', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
        ];
    }
}
