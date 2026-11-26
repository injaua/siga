<?php

namespace App\Modules\Planning\Requests;

use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Shared\Requests\Concerns\AceitaCarregamento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExtrairPlanificacaoRequest extends FormRequest
{
    use AceitaCarregamento;

    /**
     * O carregamento fica disponível para guardar o documento a seguir (sem enviar de novo).
     */
    protected function prepareForValidation(): void
    {
        $this->usarCarregamento('ficheiro', apagarNoFim: false);
    }

    /**
     * Ler um ficheiro não grava nada: basta ter acesso à planificação (middleware da rota).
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
            'tipo' => ['required', Rule::enum(TipoPlanificacao::class)],
            'ficheiro' => ['required', 'file', 'max:20480', 'extensions:pdf,doc,docx', 'mimetypes:'.SavePlanificacaoRequest::TIPOS_FICHEIRO],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ficheiro.uploaded' => __('O ficheiro não chegou ao servidor (pode exceder o limite de envio). Tente de novo.'),
            'ficheiro.max' => __('O ficheiro excede 20 MB.'),
        ];
    }
}
