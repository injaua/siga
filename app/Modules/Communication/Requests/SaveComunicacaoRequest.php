<?php

namespace App\Modules\Communication\Requests;

use App\Modules\Communication\Models\Comunicacao;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nova comunicação. O canal exige a permissão correspondente (SMS e WhatsApp têm custo).
 */
class SaveComunicacaoRequest extends FormRequest
{
    /**
     * Permissão necessária por canal.
     *
     * @var array<string, string>
     */
    private const PERMISSAO_DO_CANAL = [
        'plataforma' => 'comunicados.enviar',
        'email' => 'comunicados.enviar',
        'sms' => 'comunicacao.sms',
        'whatsapp' => 'comunicacao.whatsapp',
    ];

    public function authorize(): bool
    {
        $permissao = self::PERMISSAO_DO_CANAL[$this->input('canal')] ?? null;

        return $permissao === null || $this->user()->temPermissao($permissao);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipo = $this->input('criterios.tipo');

        return [
            'canal' => ['required', Rule::in(Comunicacao::CANAIS)],
            'assunto' => [in_array($this->input('canal'), ['email', 'plataforma'], true) ? 'required' : 'nullable', 'string', 'max:255'],
            'mensagem' => ['required', 'string', $this->input('canal') === 'sms' ? 'max:480' : 'max:10000'],
            'criterios' => ['required', 'array'],
            'criterios.tipo' => ['required', Rule::in(['turmas', 'perfis', 'funcionarios', 'utilizadores', 'contactos'])],
            'criterios.publico' => [$tipo === 'turmas' ? 'required' : 'nullable', Rule::in(['alunos', 'encarregados', 'ambos'])],
            'criterios.turmas' => [$tipo === 'turmas' ? 'required' : 'nullable', 'array'],
            'criterios.turmas.*' => ['integer', NaEscola::existe('turmas')],
            'criterios.perfis' => [$tipo === 'perfis' ? 'required' : 'nullable', 'array'],
            'criterios.perfis.*' => ['integer', Rule::exists('perfis', 'id')],
            'criterios.utilizadores' => [$tipo === 'utilizadores' ? 'required' : 'nullable', 'array'],
            'criterios.utilizadores.*' => ['integer', NaEscola::utilizador()],
            'criterios.contactos' => [$tipo === 'contactos' ? 'required' : 'nullable', 'string', 'max:5000',
                Rule::prohibitedIf(fn () => $tipo === 'contactos' && $this->input('canal') === 'plataforma')],
        ];
    }
}
