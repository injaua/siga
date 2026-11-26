<?php

namespace App\Modules\Schools\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use App\Modules\Teachers\Models\Professor;
use Database\Factories\ConfiguracaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Configurações próprias de cada escola (dados institucionais e parâmetros), guardadas como
 * pares chave/valor. Os dados institucionais são mantidos em sincronia com a entidade da escola.
 */
#[UseFactory(ConfiguracaoFactory::class)]
#[Table('configuracoes')]
#[Fillable(['chave', 'valor'])]
class Configuracao extends Model
{
    /** @use HasFactory<ConfiguracaoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * Chaves aceites e respectivos valores por omissão.
     *
     * @var array<string, string|null>
     */
    public const PADROES = [
        'escola_nome' => 'Escola Secundária',
        'escola_codigo' => null,
        'escola_provincia' => null,
        'escola_distrito' => null,
        'escola_zip' => null,
        'escola_endereco' => null,
        'escola_contacto' => null,
        'escola_email' => null,
        'escola_tipo' => null,
        'escola_nivel_ensino' => null,
        'escola_director' => null,
        'trimestre_actual' => '1',
        // Estatuto do Professor, art. 23.º, n.º 1, al. b): 25 tempos lectivos semanais no ESG.
        'carga_lectiva_obrigatoria' => '25',
        // Recursos humanos: desconto do INSS do trabalhador (3%), retenção de IRPS (definida pela
        // escola) e dias do mês usados no desconto das faltas injustificadas.
        'rh_taxa_inss' => '3',
        'rh_taxa_irps' => '0',
        'rh_dias_mes' => '30',
        // Moeda usada nos valores financeiros.
        'moeda' => 'MZN',
        // Lembretes automáticos de dívida: activos (1/0), dias após o vencimento e canal.
        // Avisos automáticos também por SMS (além da plataforma).
        'notificacoes_sms' => '0',
        'financas_lembretes' => '0',
        'financas_lembretes_dias' => '3',
        'financas_lembretes_canal' => 'sms',
        // Pré-inscrição online: aberta (1/0), classes aceites (ex.: 8,9,10) e vagas por classe (ex.: 8:40,9:35).
        'inscricoes_abertas' => '0',
        'inscricoes_classes' => null,
        'inscricoes_vagas' => null,
    ];

    /**
     * @return array<string, string|null>
     */
    public static function todas(): array
    {
        $guardadas = static::query()->pluck('valor', 'chave')->all();

        return array_merge(self::PADROES, array_intersect_key($guardadas, self::PADROES));
    }

    public static function valor(string $chave): ?string
    {
        return static::todas()[$chave] ?? null;
    }
}
