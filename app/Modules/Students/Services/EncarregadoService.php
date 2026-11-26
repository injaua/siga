<?php

namespace App\Modules\Students\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\ContaService;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Models\Encarregado;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Encarregados de educação e a sua ligação aos educandos.
 */
class EncarregadoService
{
    public function __construct(private readonly ContaService $contas) {}

    /**
     * Associa um encarregado de educação ao aluno. Se já existir uma conta de encarregado com
     * o mesmo email, é reutilizada (um encarregado pode ter vários educandos); caso contrário
     * cria-se a conta.
     *
     * @param  array{name: string, email: string, password?: string|null, contacto?: string|null, profissao?: string|null, parentesco?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function vincular(Aluno $aluno, array $dados): Encarregado
    {
        return DB::transaction(function () use ($aluno, $dados) {
            $user = User::query()->where('email', $dados['email'])->first();

            if ($user !== null && $user->encarregado === null && ! $user->temPerfil('encarregado')) {
                throw ValidationException::withMessages([
                    'email' => __('Este email pertence a uma conta que não é de encarregado de educação.'),
                ]);
            }

            if ($user === null) {
                if (blank($dados['password'] ?? null)) {
                    throw ValidationException::withMessages(['password' => __('Defina a palavra-passe da nova conta.')]);
                }

                $user = $this->contas->criar(Arr::only($dados, ['name', 'email', 'password']), 'encarregado');
            }

            $encarregado = $user->encarregado()->firstOrCreate([], Arr::only($dados, ['contacto', 'profissao']));

            $aluno->encarregados()->syncWithoutDetaching([
                $encarregado->id => ['parentesco' => $dados['parentesco'] ?? null],
            ]);

            return $encarregado;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Aluno $aluno, Encarregado $encarregado, array $dados): Encarregado
    {
        return DB::transaction(function () use ($aluno, $encarregado, $dados) {
            $this->contas->actualizar($encarregado->user, $dados);
            $encarregado->update(Arr::only($dados, ['contacto', 'profissao']));
            $aluno->encarregados()->updateExistingPivot($encarregado->id, ['parentesco' => $dados['parentesco'] ?? null]);

            return $encarregado;
        });
    }
}
