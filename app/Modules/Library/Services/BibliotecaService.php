<?php

namespace App\Modules\Library\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Library\Models\Emprestimo;
use App\Modules\Library\Models\Livro;
use App\Modules\Library\Models\ReservaLivro;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Empréstimos, devoluções e reservas. Um leitor tem no máximo três empréstimos em curso e não
 * pode levar livros com empréstimos em atraso; quem reservou primeiro tem prioridade.
 */
class BibliotecaService
{
    public const MAXIMO_EMPRESTIMOS = 3;

    public const DIAS_EMPRESTIMO = 14;

    /**
     * @throws ValidationException
     */
    public function emprestar(Livro $livro, User $leitor, ?string $devolverAte, ?int $registadoPor): Emprestimo
    {
        return DB::transaction(function () use ($livro, $leitor, $devolverAte, $registadoPor) {
            $livro = Livro::query()->lockForUpdate()->findOrFail($livro->id);
            $emCurso = Emprestimo::query()->where('user_id', $leitor->id)->whereNull('devolvido_em');

            if ((clone $emCurso)->whereDate('devolver_ate', '<', today())->exists()) {
                throw ValidationException::withMessages(['user_id' => __('O leitor tem empréstimos em atraso.')]);
            }

            if ((clone $emCurso)->count() >= self::MAXIMO_EMPRESTIMOS) {
                throw ValidationException::withMessages(['user_id' => __('O leitor já tem :n livros emprestados.', ['n' => self::MAXIMO_EMPRESTIMOS])]);
            }

            $reservasDeOutros = $livro->reservas()->where('estado', 'activa')->where('user_id', '!=', $leitor->id)->count();

            if ($livro->disponiveis() - $reservasDeOutros <= 0) {
                throw ValidationException::withMessages(['livro_id' => __('Não há exemplares disponíveis (ou estão reservados por outros leitores).')]);
            }

            $livro->reservas()->where('estado', 'activa')->where('user_id', $leitor->id)->update(['estado' => 'atendida']);

            return $livro->emprestimos()->create([
                'user_id' => $leitor->id,
                'emprestado_em' => today(),
                'devolver_ate' => $devolverAte ?? today()->addDays(self::DIAS_EMPRESTIMO),
                'registado_por' => $registadoPor,
            ]);
        });
    }

    /**
     * @throws ValidationException
     */
    public function devolver(Emprestimo $emprestimo, ?string $observacoes = null): Emprestimo
    {
        if ($emprestimo->devolvido_em !== null) {
            throw ValidationException::withMessages(['emprestimo' => __('O livro já foi devolvido.')]);
        }

        $emprestimo->update(['devolvido_em' => today(), 'observacoes' => $observacoes]);

        return $emprestimo;
    }

    /**
     * @throws ValidationException
     */
    public function reservar(Livro $livro, User $leitor): ReservaLivro
    {
        if ($livro->reservas()->where('user_id', $leitor->id)->where('estado', 'activa')->exists()) {
            throw ValidationException::withMessages(['livro_id' => __('Já reservou este livro.')]);
        }

        return $livro->reservas()->create(['user_id' => $leitor->id]);
    }
}
