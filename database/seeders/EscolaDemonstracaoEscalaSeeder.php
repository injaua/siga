<?php

namespace Database\Seeders;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use App\Modules\Timetables\Services\HorarioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Escola de demonstração em escala: 500 alunos por classe (turmas de 65), 4 professores por
 * disciplina e horários completos sem conflitos. Curso diurno (manhã e tarde) com 6 tempos de
 * 45 minutos e curso nocturno com 5. Pode correr-se de novo: só completa o que faltar e volta a
 * gerar os horários.
 *
 * php artisan db:seed --class=EscolaDemonstracaoEscalaSeeder
 */
class EscolaDemonstracaoEscalaSeeder extends Seeder
{
    public const ALUNOS_POR_CLASSE = 500;

    public const ALUNOS_POR_TURMA = 65;

    public const PROFESSORES_POR_DISCIPLINA = 4;

    /**
     * Turmas de cada classe por turno (8 turmas para 500 alunos: a nocturna é a última, a mais pequena).
     *
     * @var array<string, int>
     */
    private const TURMAS_POR_TURNO = ['Manhã' => 4, 'Tarde' => 3, 'Noite' => 1];

    /**
     * Início, número de tempos e posição do intervalo grande de cada turno (tempos de 45 min).
     *
     * @var array<string, array{inicio: string, tempos: int, intervalo_apos: int}>
     */
    public const TURNOS = [
        'Manhã' => ['inicio' => '07:00', 'tempos' => 6, 'intervalo_apos' => 3],
        'Tarde' => ['inicio' => '12:30', 'tempos' => 6, 'intervalo_apos' => 3],
        'Noite' => ['inicio' => '17:45', 'tempos' => 5, 'intervalo_apos' => 2],
    ];

    private const DIAS = 5;

    /**
     * Tempos semanais por disciplina: 30 no curso diurno (6 × 5 dias) e 25 no nocturno (5 × 5).
     *
     * @var array<string, array<string, int>>
     */
    private const PLANOS = [
        'I-diurno' => ['Português' => 5, 'Inglês' => 3, 'Matemática' => 5, 'Física' => 3, 'Química' => 3, 'Biologia' => 3,
            'Geografia' => 2, 'História' => 2, 'Educação Física' => 2, 'Tecnologias de Informação e Comunicação' => 2],
        'I-nocturno' => ['Português' => 4, 'Inglês' => 3, 'Matemática' => 4, 'Física' => 3, 'Química' => 2, 'Biologia' => 3,
            'Geografia' => 2, 'História' => 2, 'Tecnologias de Informação e Comunicação' => 2],
        'II-diurno' => ['Português' => 4, 'Inglês' => 3, 'Matemática' => 4, 'Física' => 2, 'Química' => 2, 'Biologia' => 3,
            'Geografia' => 2, 'História' => 2, 'Filosofia' => 2, 'Educação Física' => 2, 'Desenho e Geometria Descritiva' => 2,
            'Tecnologias de Informação e Comunicação' => 2],
        'II-nocturno' => ['Português' => 4, 'Inglês' => 2, 'Matemática' => 4, 'Física' => 2, 'Química' => 2, 'Biologia' => 2,
            'Geografia' => 2, 'História' => 2, 'Filosofia' => 2, 'Desenho e Geometria Descritiva' => 1,
            'Tecnologias de Informação e Comunicação' => 2],
    ];

    private const NOMES_M = ['António', 'Carlos', 'Fernando', 'Hélder', 'Inácio', 'Jaime', 'Lourenço', 'Manuel', 'Nelson', 'Paulo', 'Rui', 'Samuel', 'Tomás', 'Valter', 'Zacarias', 'Edson', 'Gildo', 'Celso', 'Abel', 'Délcio', 'Elias', 'Faustino'];

    private const NOMES_F = ['Albertina', 'Beatriz', 'Celeste', 'Dércia', 'Esperança', 'Felismina', 'Graça', 'Hortência', 'Isabel', 'Joana', 'Luísa', 'Marta', 'Nádia', 'Olga', 'Palmira', 'Rosa', 'Sónia', 'Telma', 'Amélia', 'Cátia', 'Elsa', 'Fátima'];

    private const APELIDOS = ['Macuácua', 'Cossa', 'Mondlane', 'Nhantumbo', 'Sitoe', 'Tembe', 'Mabunda', 'Chissano', 'Langa', 'Muianga', 'Bila', 'Matsinhe', 'Machava', 'Zimba', 'Cumbe', 'Novela', 'Mucavele', 'Massinga', 'Chambal', 'Uamusse', 'Guambe', 'Manhiça', 'Nhaca', 'Sumbana'];

    /** @var array<string, array<int, int>> carga de cada professor por turno */
    private array $carga = [];

    private ?string $senha = null;

    public function run(): void
    {
        fake()->seed(2027);
        $escola = Entidade::query()->escolas()->where('codigo', 'ESG-NMC-001')->first()
            ?? throw new RuntimeException('A escola de demonstração (ESG-NMC-001) não existe. Corra primeiro o DatabaseSeeder.');

        app(ContextoEscola::class)->executarEm($escola, function () {
            $ano = AnoLectivo::corrente() ?? throw new RuntimeException('Não há ano lectivo activo.');
            $estrutura = app(EstruturaEnsinoService::class)->paraApresentar();

            $this->command?->info('Tempos lectivos…');
            $this->temposLectivos();

            $this->command?->info('Professores…');
            $professores = $this->professores();

            foreach ($estrutura as $nivel) {
                foreach ($nivel['ciclos'] as $ciclo) {
                    foreach ($ciclo['classes'] as $classe) {
                        $this->command?->info("{$classe}.ª classe…");
                        $turmas = $this->turmas($ano, $classe);
                        foreach ($turmas as $turma) {
                            $this->disciplinas($turma, $ciclo['ciclo'] === 1 ? 'I' : 'II', $professores);
                        }
                        $this->alunos($turmas, $classe);
                    }
                }
            }

            $this->command?->info('Horários…');
            $this->horarios($ano);
        });
    }

    /**
     * Manhã e tarde com 6 tempos e noite com 5 (os tempos a mais e as suas aulas são retirados).
     */
    private function temposLectivos(): void
    {
        foreach (self::TURNOS as $turno => $definicao) {
            $minutos = (int) substr($definicao['inicio'], 0, 2) * 60 + (int) substr($definicao['inicio'], 3, 2);

            for ($numero = 1; $numero <= $definicao['tempos']; $numero++) {
                TempoLectivo::query()->updateOrCreate(['turno' => Turno::from($turno)->value, 'numero' => $numero], [
                    'hora_inicio' => sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60),
                    'hora_fim' => sprintf('%02d:%02d', intdiv($minutos + 45, 60), ($minutos + 45) % 60),
                ]);
                $minutos += 45 + ($numero === $definicao['intervalo_apos'] ? 20 : 5);
            }

            $aMais = TempoLectivo::query()->where('turno', $turno)->where('numero', '>', $definicao['tempos'])->pluck('id');
            Horario::query()->whereIn('tempo_lectivo_id', $aMais)->delete();
            TempoLectivo::query()->whereIn('id', $aMais)->delete();
        }
    }

    /**
     * Quatro professores por disciplina (os que já a leccionam contam).
     *
     * @return array<string, Collection<int, Professor>>
     */
    private function professores(): array
    {
        $porDisciplina = [];
        $numero = (int) User::query()->where('email', 'like', 'prof.%@siga.test')->get(['email'])
            ->map(fn (User $u) => (int) preg_replace('/\D/', '', $u->email))->max();

        foreach (Disciplina::query()->orderBy('nome')->get() as $disciplina) {
            $existentes = Professor::query()->whereHas('disciplinas', fn ($q) => $q->whereKey($disciplina->id))->with('user')->get();

            for ($i = $existentes->count(); $i < self::PROFESSORES_POR_DISCIPLINA; $i++) {
                $feminino = fake()->boolean();
                $user = $this->utilizador('professor', $this->nome($feminino), 'prof.'.(++$numero).'@siga.test');
                $professor = $user->professor()->create(['especialidade' => $disciplina->nome, 'contacto' => fake()->numerify('84#######')]);
                $professor->disciplinas()->attach($disciplina->id);
                $existentes->push($professor);
            }

            $porDisciplina[$disciplina->nome] = $existentes->take(self::PROFESSORES_POR_DISCIPLINA)->values();
        }

        // Carga actual por turno (as atribuições que já existem contam).
        TurmaDisciplina::query()->whereNotNull('professor_id')->with('turma:id,turno')->get()
            ->each(fn (TurmaDisciplina $td) => $this->somar($td->turma->turno, $td->professor_id, (int) $td->carga_horaria));

        return $porDisciplina;
    }

    /**
     * Oito turmas por classe: 4 de manhã, 3 de tarde e 1 nocturna (as existentes contam).
     *
     * @return Collection<int, Turma>
     */
    private function turmas(AnoLectivo $ano, int $classe): Collection
    {
        $existentes = Turma::query()->where('ano_lectivo_id', $ano->id)->where('classe', $classe)->orderBy('nome')->get();
        $letras = range('A', 'Z');
        $usadas = $existentes->map(fn (Turma $t) => mb_substr($t->nome, -1))->all();

        foreach (self::TURMAS_POR_TURNO as $turno => $quantas) {
            for ($i = $existentes->where('turno', $turno)->count(); $i < $quantas; $i++) {
                $letra = collect($letras)->first(fn (string $l) => ! in_array($l, $usadas, true));
                $usadas[] = $letra;
                $existentes->push(Turma::query()->create(['ano_lectivo_id' => $ano->id, 'nome' => "{$classe}ª {$letra}", 'classe' => $classe, 'turno' => $turno]));
            }
        }

        // A nocturna fica no fim (é a que recebe o resto dos alunos).
        return $existentes->sortBy(fn (Turma $t) => [$t->turno === 'Noite' ? 1 : 0, $t->nome])->values();
    }

    /**
     * Disciplinas do plano do ciclo e do turno, cada uma com o professor menos carregado nesse turno.
     *
     * @param  array<string, Collection<int, Professor>>  $professores
     */
    private function disciplinas(Turma $turma, string $ciclo, array $professores): void
    {
        $plano = self::PLANOS[$ciclo.'-'.($turma->turno === 'Noite' ? 'nocturno' : 'diurno')];
        $ids = Disciplina::query()->whereIn('nome', array_keys($plano))->pluck('id', 'nome');

        foreach ($plano as $nome => $carga) {
            $td = TurmaDisciplina::query()->firstOrNew(['turma_id' => $turma->id, 'disciplina_id' => $ids[$nome]]);
            $anterior = (int) $td->carga_horaria;

            if ($td->professor_id === null) {
                $td->professor_id = $professores[$nome]
                    ->sortBy(fn (Professor $p) => [$this->carga[$turma->turno][$p->id] ?? 0, array_sum(array_column($this->carga, $p->id))])
                    ->first()->id;
                $anterior = 0;
            }

            $td->carga_horaria = $carga;
            $td->save();
            $this->somar($turma->turno, $td->professor_id, $carga - $anterior);
        }
    }

    /**
     * Completa a classe até 500 alunos, enchendo as turmas até 65 pela ordem (a nocturna por último).
     *
     * @param  Collection<int, Turma>  $turmas
     */
    private function alunos(Collection $turmas, int $classe): void
    {
        $emFalta = self::ALUNOS_POR_CLASSE - Matricula::query()->whereIn('turma_id', $turmas->modelKeys())->where('estado', 'activa')->count();

        foreach ($turmas as $turma) {
            $vagas = min($emFalta, self::ALUNOS_POR_TURMA - $turma->matriculasActivas()->count());

            for ($i = 0; $i < $vagas; $i++) {
                $sexo = fake()->boolean() ? 'F' : 'M';
                $numero = Aluno::gerarNumeroMatricula(2026);
                $user = $this->utilizador('aluno', $this->nome($sexo === 'F', 2), "aluno.{$numero}@siga.test");
                $aluno = $user->aluno()->create([
                    'numero_matricula' => $numero,
                    'sexo' => $sexo,
                    'data_nascimento' => Carbon::create(2026 - $classe - 6 - ($turma->turno === 'Noite' ? fake()->numberBetween(4, 12) : 0), fake()->numberBetween(1, 12), fake()->numberBetween(1, 28)),
                    'naturalidade' => fake()->randomElement(['Maputo', 'Matola', 'Namaacha', 'Boane', 'Xai-Xai', 'Moamba']),
                    'morada' => 'Bairro '.fake()->randomElement(['Central', 'Marracuene', 'Mahlampsene', 'Djuba', 'Mafuiane', 'Kakhomeni']),
                    'encarregado_nome' => $this->nome(fake()->boolean()),
                    'encarregado_contacto' => fake()->numerify('8########'),
                ]);
                Matricula::query()->create(['aluno_id' => $aluno->id, 'turma_id' => $turma->id, 'ano_lectivo_id' => $turma->ano_lectivo_id, 'data_matricula' => '2026-01-20']);
            }

            $emFalta -= $vagas;
        }
    }

    /**
     * Horários de todas as turmas do ano, turno a turno, por coloração das aulas (turma × professor)
     * com uma "cor" por tempo da semana: nenhuma turma nem nenhum professor fica com duas aulas
     * ao mesmo tempo, e cada turma fica com o horário completo. As salas repetem-se de turno para
     * turno (os horários não se sobrepõem).
     */
    private function horarios(AnoLectivo $ano): void
    {
        $servico = app(HorarioService::class);
        Horario::query()->whereHas('turma', fn ($q) => $q->where('ano_lectivo_id', $ano->id))->delete();

        foreach (self::TURNOS as $turno => $definicao) {
            $turmas = Turma::query()->where('ano_lectivo_id', $ano->id)->where('turno', $turno)->orderBy('classe')->orderBy('nome')->get();
            $turmas->values()->each(fn (Turma $turma, int $i) => $turma->update(['sala' => 'Sala '.($i + 1)]));
            $tempos = TempoLectivo::query()->where('turno', $turno)->orderBy('numero')->get()->values();
            $cores = $tempos->count() * self::DIAS;

            $turmaDisciplinas = TurmaDisciplina::query()->whereIn('turma_id', $turmas->modelKeys())->whereNotNull('professor_id')
                ->with(['turma', 'disciplina', 'professor.user'])->orderByDesc('carga_horaria')->get();
            $arestas = [];
            foreach ($turmaDisciplinas as $td) {
                for ($i = 0; $i < $td->carga_horaria; $i++) {
                    $arestas[] = ['t'.$td->turma_id, 'p'.$td->professor_id, $td];
                }
            }

            $cor = $this->colorir($arestas, $cores);
            $falhas = 0;
            // Cada dia tem a sua ordem dos tempos (a cor guarda o dia; o tempo baralha-se por dia),
            // para a mesma disciplina não cair sempre no mesmo tempo da semana.
            $ordem = array_map(fn () => fake()->shuffleArray(range(0, $tempos->count() - 1)), range(0, self::DIAS - 1));

            DB::transaction(function () use ($arestas, $cor, $tempos, $ordem, $servico, &$falhas) {
                foreach ($arestas as $i => [, , $td]) {
                    $dia = $cor[$i] % self::DIAS;
                    try {
                        $servico->alocar($td, DiaSemana::from($dia + 1), $tempos[$ordem[$dia][intdiv($cor[$i], self::DIAS)]]);
                    } catch (ValidationException) {
                        $falhas++;
                    }
                }
            });

            $this->command?->info(sprintf('  %s: %d turmas, %d aulas, %d por colocar', $turno, $turmas->count(), count($arestas), $falhas));
        }
    }

    /**
     * Coloração das arestas de um multigrafo bipartido com Δ cores (teorema de Kőnig): para cada
     * aula escolhe-se uma cor livre na turma e outra no professor; se diferirem, troca-se o caminho
     * alternado dessas duas cores a partir do professor. Prefere cores de dias em que a disciplina
     * ainda não tem aula na turma, para espalhar as aulas pela semana.
     *
     * @param  list<array{0: string, 1: string, 2: TurmaDisciplina}>  $arestas
     * @return array<int, int>
     */
    private function colorir(array $arestas, int $cores): array
    {
        $em = [];
        $cor = [];
        $diasDa = [];

        foreach ($arestas as $i => [$u, $v, $td]) {
            $livresU = array_values(array_filter(range(0, $cores - 1), fn (int $c) => ! isset($em[$u][$c])));
            $livresV = array_values(array_filter(range(0, $cores - 1), fn (int $c) => ! isset($em[$v][$c])));

            if ($livresU === [] || $livresV === []) {
                throw new RuntimeException("Sem tempos livres para {$td->disciplina->nome} na turma {$td->turma->nome}: o professor ou a turma excede os tempos do turno.");
            }

            $comuns = array_values(array_intersect($livresU, $livresV));
            $novoDia = fn (int $c) => ! isset($diasDa[$td->id][$c % self::DIAS]);
            $escolha = collect($comuns)->first($novoDia) ?? $comuns[0] ?? null;

            if ($escolha === null) {
                $a = collect($livresU)->first($novoDia) ?? $livresU[0];
                $b = $livresV[0];
                $this->inverterCaminho($em, $cor, $arestas, $v, $a, $b);
                $escolha = $a;
            }

            $cor[$i] = $escolha;
            $em[$u][$escolha] = $i;
            $em[$v][$escolha] = $i;
            $diasDa[$td->id][$escolha % self::DIAS] = true;
        }

        return $cor;
    }

    /**
     * Troca as cores a e b no caminho alternado que parte do vértice indicado pela aresta de cor a.
     *
     * @param  array<string, array<int, int>>  $em
     * @param  array<int, int>  $cor
     * @param  list<array{0: string, 1: string, 2: TurmaDisciplina}>  $arestas
     */
    private function inverterCaminho(array &$em, array &$cor, array $arestas, string $inicio, int $a, int $b): void
    {
        $caminho = [];
        $x = $inicio;
        $c = $a;

        while (isset($em[$x][$c])) {
            $e = $em[$x][$c];
            $caminho[] = $e;
            $x = $arestas[$e][0] === $x ? $arestas[$e][1] : $arestas[$e][0];
            $c = $c === $a ? $b : $a;
        }

        foreach ($caminho as $e) {
            unset($em[$arestas[$e][0]][$cor[$e]], $em[$arestas[$e][1]][$cor[$e]]);
        }

        foreach ($caminho as $e) {
            $cor[$e] = $cor[$e] === $a ? $b : $a;
            $em[$arestas[$e][0]][$cor[$e]] = $e;
            $em[$arestas[$e][1]][$cor[$e]] = $e;
        }
    }

    private function somar(?string $turno, ?int $professorId, int $tempos): void
    {
        if ($turno !== null && $professorId !== null) {
            $this->carga[$turno][$professorId] = ($this->carga[$turno][$professorId] ?? 0) + $tempos;
        }
    }

    private function nome(bool $feminino, int $apelidos = 1): string
    {
        return fake()->randomElement($feminino ? self::NOMES_F : self::NOMES_M).' '.implode(' ', fake()->randomElements(self::APELIDOS, $apelidos));
    }

    /**
     * Conta com o perfil indicado (a senha de demonstração é "password").
     */
    private function utilizador(string $perfil, string $nome, string $email): User
    {
        $this->senha ??= Hash::make('password');
        $user = User::query()->create(['name' => $nome, 'email' => $email, 'password' => $this->senha, 'ativo' => true, 'entidade_id' => app(ContextoEscola::class)->id()]);
        $user->perfis()->attach(Perfil::doSistema($perfil)->id);

        return $user;
    }
}
