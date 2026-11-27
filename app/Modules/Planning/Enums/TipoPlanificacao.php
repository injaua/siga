<?php

namespace App\Modules\Planning\Enums;

/**
 * Documentos da planificação pedagógica, do mais geral ao mais concreto: o programa de ensino
 * (classe e disciplina), o plano analítico (trimestre), o plano quinzenal (duas semanas) e o
 * plano de aula (do professor, subordinado ao plano quinzenal do período).
 */
enum TipoPlanificacao: string
{
    case Programa = 'programa';
    case Analitico = 'analitico';
    case Quinzenal = 'quinzenal';
    case Aula = 'aula';

    public function label(): string
    {
        return match ($this) {
            self::Programa => __('Programa de ensino'),
            self::Analitico => __('Plano analítico'),
            self::Quinzenal => __('Plano quinzenal'),
            self::Aula => __('Plano de aula'),
        };
    }

    /**
     * Documento a que este se subordina.
     */
    /**
     * Programas de ensino, planos analíticos e planos quinzenais são ficheiros (Word ou PDF)
     * guardados em pastas; só o plano de aula se elabora no sistema.
     */
    public function emArquivo(): bool
    {
        return $this !== self::Aula;
    }

    /**
     * @return list<self>
     */
    public static function doArquivo(): array
    {
        return array_values(array_filter(self::cases(), fn (self $tipo) => $tipo->emArquivo()));
    }

    public function pai(): ?self
    {
        return match ($this) {
            self::Programa => null,
            self::Analitico => self::Programa,
            self::Quinzenal => self::Analitico,
            self::Aula => self::Quinzenal,
        };
    }

    /**
     * Colunas da tabela do documento (chave => título), pela ordem em que aparecem.
     *
     * @return array<string, string>
     */
    public function colunas(): array
    {
        return match ($this) {
            self::Programa => [
                'unidade' => __('Unidade temática'),
                'objectivos' => __('Objectivos'),
                'conteudos' => __('Conteúdos'),
                'resultados_aprendizagem' => __('Resultados de aprendizagem'),
                'tempo' => __('Tempo'),
            ],
            self::Analitico => [
                'unidade_tematica' => __('Unidade temática'),
                'numero_aulas' => __('N.º de aulas'),
                'semana' => __('Semana'),
                'objectivos_especificos' => __('Objectivos específicos'),
                'conteudos' => __('Conteúdos'),
                'competencias_basicas' => __('Competências básicas'),
                'sugestoes_metodologicas' => __('Sugestões metodológicas'),
                'sugestoes_material' => __('Sugestões de material'),
            ],
            self::Quinzenal => [
                'data' => __('Data / semana'),
                'unidade_tematica' => __('Unidade temática'),
                'numero_aulas' => __('N.º de aulas'),
                'objectivos_especificos' => __('Objectivos específicos'),
                'conteudos' => __('Conteúdos'),
                'competencias_basicas' => __('Competências básicas'),
                'metodologia' => __('Metodologia / actividades'),
                'material' => __('Material'),
                'avaliacao' => __('Avaliação'),
            ],
            self::Aula => [
                'funcao_didactica' => __('Função didáctica'),
                'tempo' => __('Tempo'),
                'conteudo' => __('Conteúdo'),
                'actividades_professor' => __('Actividades do professor'),
                'actividades_aluno' => __('Actividades do aluno'),
                'metodos' => __('Métodos'),
                'meios' => __('Meios de ensino'),
            ],
        };
    }

    /**
     * Palavras que identificam cada coluna no cabeçalho da tabela de um ficheiro (sem acentos e em
     * minúsculas). A primeira coluna que corresponder é a escolhida.
     *
     * @return array<string, list<string>>
     */
    public function sinonimos(): array
    {
        return match ($this) {
            self::Programa => [
                'resultados_aprendizagem' => ['resultado'],
                'objectivos' => ['objectivo', 'objetivo'],
                'conteudos' => ['conteudo'],
                'tempo' => ['tempo', 'duracao', 'carga', 'aulas'],
                'unidade' => ['unidade', 'tema'],
            ],
            self::Analitico => [
                'numero_aulas' => ['n de aulas', 'no de aulas', 'numero de aulas', 'n.o de aulas', 'aulas'],
                'unidade_tematica' => ['unidade', 'designacao', 'tema'],
                'semana' => ['semana'],
                'objectivos_especificos' => ['objectivo', 'objetivo'],
                'conteudos' => ['conteudo'],
                'competencias_basicas' => ['competencia'],
                'sugestoes_metodologicas' => ['metodolog', 'metodo', 'estrateg'],
                'sugestoes_material' => ['material', 'meios', 'recurso'],
            ],
            self::Quinzenal => [
                'numero_aulas' => ['n de aulas', 'no de aulas', 'numero de aulas', 'n.o de aulas', 'aulas'],
                'data' => ['data', 'semana', 'dia'],
                'unidade_tematica' => ['unidade', 'tema'],
                'objectivos_especificos' => ['objectivo', 'objetivo'],
                'conteudos' => ['conteudo'],
                'competencias_basicas' => ['competencia'],
                'metodologia' => ['metodolog', 'actividade', 'atividade', 'estrateg', 'metodo'],
                'material' => ['material', 'meios', 'recurso'],
                'avaliacao' => ['avalia'],
            ],
            self::Aula => [
                'funcao_didactica' => ['funcao', 'fase', 'momento', 'etapa'],
                'tempo' => ['tempo', 'duracao', 'min'],
                'conteudo' => ['conteudo'],
                'actividades_professor' => ['professor', 'docente'],
                'actividades_aluno' => ['aluno', 'estudante'],
                'metodos' => ['metodo', 'estrateg'],
                'meios' => ['meio', 'material', 'recurso'],
            ],
        };
    }

    /**
     * Campos próprios do plano de aula (fora da tabela).
     *
     * @return array<string, string>
     */
    public function camposExtra(): array
    {
        return match ($this) {
            self::Aula => [
                'tema' => __('Tema'),
                'sumario' => __('Sumário'),
                'objectivos' => __('Objectivos'),
                'tipo_aula' => __('Tipo de aula'),
                'bibliografia' => __('Bibliografia'),
            ],
            default => [],
        };
    }

    /**
     * Nome do documento no título impresso (ex.: "PLANO ANALÍTICO").
     */
    public function tituloDocumento(): string
    {
        return match ($this) {
            self::Programa => __('PROGRAMA DE ENSINO'),
            self::Analitico => __('PLANO ANALÍTICO'),
            self::Quinzenal => __('PLANO QUINZENAL'),
            self::Aula => __('PLANO DE AULA'),
        };
    }
}
