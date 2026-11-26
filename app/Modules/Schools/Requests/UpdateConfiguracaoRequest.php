<?php

namespace App\Modules\Schools\Requests;

use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConfiguracaoRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware da rota (escola.configurar). As configurações são
     * sempre as da escola em contexto (a do utilizador, ou a escolhida pela plataforma ou rede).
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
            'escola_nome' => ['required', 'string', 'max:255'],
            'escola_codigo' => ['nullable', 'string', 'max:50', Rule::unique('entidades', 'codigo')->where('nivel', 'escola')->ignore(app(ContextoEscola::class)->id())],
            'escola_provincia' => ['nullable', 'string', 'max:100'],
            'escola_distrito' => ['nullable', 'string', 'max:100'],
            'escola_zip' => ['nullable', 'string', 'max:100'],
            'escola_endereco' => ['nullable', 'string', 'max:255'],
            'escola_contacto' => ['nullable', 'string', 'max:100'],
            'escola_email' => ['nullable', 'email', 'max:255'],
            'escola_tipo' => ['nullable', 'string', 'max:50'],
            'escola_nivel_ensino' => ['nullable', 'string', 'max:100'],
            'escola_director' => ['nullable', 'string', 'max:255'],
            'trimestre_actual' => ['required', 'integer', 'between:1,3'],
            'carga_lectiva_obrigatoria' => ['required', 'integer', 'between:1,40'],
            'rh_taxa_inss' => ['sometimes', 'numeric', 'between:0,100'],
            'rh_taxa_irps' => ['sometimes', 'numeric', 'between:0,100'],
            'rh_dias_mes' => ['sometimes', 'integer', 'between:20,31'],
            'moeda' => ['sometimes', 'string', 'size:3'],
            'notificacoes_sms' => ['sometimes', Rule::in(['0', '1'])],
            'financas_lembretes' => ['sometimes', Rule::in(['0', '1'])],
            'financas_lembretes_dias' => ['sometimes', 'integer', 'between:0,90'],
            'financas_lembretes_canal' => ['sometimes', Rule::in(['sms', 'whatsapp', 'plataforma'])],
            'inscricoes_abertas' => ['sometimes', Rule::in(['0', '1'])],
            'inscricoes_classes' => ['nullable', 'string', 'max:100', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*$/'],
            'inscricoes_vagas' => ['nullable', 'string', 'max:255', 'regex:/^\s*\d{1,2}\s*:\s*\d+(\s*,\s*\d{1,2}\s*:\s*\d+)*\s*$/'],
        ];
    }
}
