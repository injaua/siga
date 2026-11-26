<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Gestão das escolas e das redes de escolas.
 *
 * Regra de criação automática: ao registar uma escola ou rede, o sistema cria o respectivo
 * administrador com o perfil do nível, prepara as configurações próprias da escola (dados
 * institucionais e ano lectivo corrente) e regista a operação no histórico de auditoria.
 */
class EstruturaService
{
    /**
     * Correspondência entre parâmetros da escola (configurações) e campos da entidade.
     *
     * @var array<string, string>
     */
    public const CONFIGURACAO_DA_ENTIDADE = [
        'escola_nome' => 'nome',
        'escola_codigo' => 'codigo',
        'escola_provincia' => 'provincia',
        'escola_distrito' => 'distrito',
        'escola_zip' => 'zip',
        'escola_endereco' => 'localizacao',
        'escola_contacto' => 'contacto',
        'escola_email' => 'email',
        'escola_tipo' => 'tipo_escola',
        'escola_nivel_ensino' => 'nivel_ensino',
    ];

    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  array{name: string, email: string, password: string}  $administrador
     * @param  array{name: string, email: string, password: string}|null  $director
     */
    public function criar(array $dados, array $administrador, ?array $director = null): Entidade
    {
        return DB::transaction(function () use ($dados, $administrador, $director) {
            $nivel = NivelOrganizacional::from($dados['nivel']);
            $entidade = Entidade::query()->create($dados);

            $this->auditoria->registar('entidade.criada', __(':nivel criada: :nome', [
                'nivel' => $nivel->label(),
                'nome' => $entidade->nome,
            ]), $entidade, Arr::only($dados, ['nivel', 'rede_id', 'codigo']), $entidade->id);

            $this->criarUtilizador($entidade, $administrador, $nivel->perfilAdministrador());

            if ($entidade->isEscola()) {
                if ($director !== null) {
                    $this->criarUtilizador($entidade, $director, 'director_escola');
                }

                $this->prepararEscola($entidade);
            }

            return $entidade;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Entidade $entidade, array $dados): Entidade
    {
        $entidade->update($dados);

        if ($entidade->isEscola()) {
            $this->sincronizarConfiguracao($entidade);
        }

        $this->auditoria->registar('entidade.actualizada', __('Dados de :nome actualizados', ['nome' => $entidade->nome]), $entidade, $dados, $entidade->id);

        return $entidade;
    }

    public function alternarEstado(Entidade $entidade): Entidade
    {
        $entidade->update(['activo' => ! $entidade->activo]);

        $this->auditoria->registar(
            $entidade->activo ? 'entidade.reactivada' : 'entidade.suspensa',
            __($entidade->activo ? 'Entidade reactivada: :nome' : 'Entidade suspensa: :nome', ['nome' => $entidade->nome]),
            $entidade,
            entidadeId: $entidade->id,
        );

        return $entidade;
    }

    /**
     * Só se eliminam redes sem escolas e escolas sem utilizadores nem dados escolares; para as
     * restantes, a operação adequada é a suspensão. Com a escola saem as suas configurações.
     *
     * @throws ValidationException
     */
    public function eliminar(Entidade $entidade): void
    {
        $temDados = $entidade->isEscola() && collect([Aluno::class, Professor::class, Turma::class])
            ->contains(fn (string $modelo) => $modelo::query()->withoutGlobalScopes()->where('escola_id', $entidade->id)->exists());

        if ($temDados || $entidade->escolasDaRede()->exists() || $entidade->users()->exists()) {
            throw ValidationException::withMessages([
                'entidade' => __('A entidade tem utilizadores, escolas ou dados escolares. Suspenda-a em vez de a eliminar.'),
            ]);
        }

        DB::transaction(function () use ($entidade) {
            foreach ([Configuracao::class, AnoLectivo::class, TempoLectivo::class, Disciplina::class] as $modelo) {
                $modelo::query()->withoutGlobalScopes()->where('escola_id', $entidade->id)->delete();
            }

            $this->auditoria->registar('entidade.eliminada', __(':nivel eliminada: :nome', [
                'nivel' => $entidade->nivel->label(),
                'nome' => $entidade->nome,
            ]), $entidade, ['codigo' => $entidade->codigo]);

            // O registo da identidade visual sai em cascata; os ficheiros apagam-se aqui.
            Storage::disk(IdentidadeVisualService::DISCO)->deleteDirectory('identidade/'.$entidade->id);

            try {
                $entidade->delete();
            } catch (QueryException) {
                // Outros registos da escola (finanças, inventário, biblioteca…) impedem a eliminação.
                throw ValidationException::withMessages([
                    'entidade' => __('A entidade tem utilizadores, escolas ou dados escolares. Suspenda-a em vez de a eliminar.'),
                ]);
            }
        });
    }

    /**
     * Copia os dados institucionais da entidade para os parâmetros da escola.
     */
    public function sincronizarConfiguracao(Entidade $escola): void
    {
        $this->contexto->executarEm($escola, function () use ($escola) {
            foreach (self::CONFIGURACAO_DA_ENTIDADE as $chave => $campo) {
                Configuracao::query()->updateOrCreate(['chave' => $chave], ['valor' => $escola->{$campo}]);
            }
        });
    }

    /**
     * Inverso de sincronizarConfiguracao: os parâmetros editados pela escola actualizam a entidade.
     *
     * @param  array<string, mixed>  $configuracao
     */
    public function actualizarDaConfiguracao(Entidade $escola, array $configuracao): void
    {
        $campos = [];

        foreach (self::CONFIGURACAO_DA_ENTIDADE as $chave => $campo) {
            if (array_key_exists($chave, $configuracao)) {
                $campos[$campo] = $configuracao[$chave];
            }
        }

        $escola->update($campos);
    }

    /**
     * Configuração inicial de uma nova escola: parâmetros institucionais e o ano lectivo corrente.
     */
    private function prepararEscola(Entidade $escola): void
    {
        $this->sincronizarConfiguracao($escola);

        $this->contexto->executarEm($escola, fn () => AnoLectivo::query()->create([
            'ano' => (int) now()->format('Y'),
            'activo' => true,
        ]));
    }

    /**
     * @param  array{name: string, email: string, password: string}  $dados
     */
    private function criarUtilizador(Entidade $entidade, array $dados, string $perfil): User
    {
        $user = User::query()->create([...Arr::only($dados, ['name', 'email', 'password']), 'entidade_id' => $entidade->id]);
        $perfilDoSistema = Perfil::doSistema($perfil);

        if ($perfilDoSistema !== null) {
            $user->perfis()->attach($perfilDoSistema);
        }

        $this->auditoria->registar('utilizador.criado', __('Conta criada para :nome (:perfil)', [
            'nome' => $user->name,
            'perfil' => $perfilDoSistema->nome ?? $perfil,
        ]), $user, ['email' => $user->email, 'perfis' => [$perfil]], $entidade->id);

        return $user;
    }
}
