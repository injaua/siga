<?php

namespace App\Modules\AI\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pedidos ao assistente de IA. O acesso a cada funcionalidade é restringido pelo middleware
 * da rota (ia.*) e pelo IaController (âmbito dos dados).
 */
class PedidoIaRequest extends FormRequest
{
    /**
     * Tipos de texto que o assistente de redacção prepara.
     *
     * @var array<string, string>
     */
    public const TIPOS_TEXTO = [
        'comunicado' => 'um comunicado/aviso aos encarregados de educação ou à comunidade escolar',
        'oficio' => 'um ofício formal, com a estrutura usada na administração pública moçambicana',
        'acta' => 'uma acta de reunião, a partir das notas indicadas',
        'mensagem' => 'uma mensagem curta (SMS ou WhatsApp, até 300 caracteres)',
        'relatorio' => 'um relatório',
        'outro' => 'o texto pedido',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'ia.redigir' => [
                'tipo' => ['required', Rule::in(array_keys(self::TIPOS_TEXTO))],
                'pedido' => ['required', 'string', 'max:6000'],
            ],
            'ia.planificar' => [
                'disciplina' => ['required', 'string', 'max:100'],
                'classe' => ['required', 'integer', 'between:1,13'],
                'tema' => ['required', 'string', 'max:500'],
                'duracao' => ['required', 'integer', 'between:20,360'],
                'objectivos' => ['nullable', 'string', 'max:2000'],
                'observacoes' => ['nullable', 'string', 'max:2000'],
            ],
            'ia.analisar', 'ia.insights' => [
                'trimestre' => ['required', 'integer', 'between:0,3'],
                'pedido' => ['nullable', 'string', 'max:2000'],
            ],
            'ia.acompanhamento' => [
                'aluno_id' => ['nullable', 'integer'],
                'pedido' => ['nullable', 'string', 'max:2000'],
            ],
            'ia.perguntar' => [
                'mensagem' => ['required', 'string', 'max:4000'],
                'conversa_id' => ['nullable', 'integer'],
            ],
            default => [],
        };
    }
}
