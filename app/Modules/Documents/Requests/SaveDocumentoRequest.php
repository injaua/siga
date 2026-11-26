<?php

namespace App\Modules\Documents\Requests;

use App\Modules\Documents\Models\Documento;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Requests\Concerns\AceitaCarregamento;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Carregamento ou edição de um documento e da sua partilha (enviado como multipart).
 */
class SaveDocumentoRequest extends FormRequest
{
    use AceitaCarregamento;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * O ficheiro chega em partes (CarregamentoService), para aceitar documentos maiores do que o
     * limite de upload do PHP.
     */
    protected function prepareForValidation(): void
    {
        $this->usarCarregamento('ficheiro');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $escola = app(ContextoEscola::class)->escola();

        return [
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'visibilidade' => ['required', Rule::in(Documento::VISIBILIDADES)],
            'ficheiro' => [$this->route('documento') ? 'nullable' : 'required', 'file', 'max:51200',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,odp,txt,csv,jpg,jpeg,png,webp,zip'],
            'pasta_id' => ['nullable', 'integer', Rule::exists('pastas_documentos', 'id')->where('user_id', $this->user()->id)],
            'perfis' => ['sometimes', 'array'],
            'perfis.*' => ['integer', Rule::exists('perfis', 'id')->where(fn ($query) => $query
                ->where('nivel', 'escola')
                ->where(fn ($sub) => $sub->whereNull('entidade_id')->orWhereIn('entidade_id', $escola?->idsAscendentes() ?? [])))],
            'utilizadores' => ['sometimes', 'array'],
            'utilizadores.*' => ['integer', NaEscola::utilizador()],
        ];
    }
}
