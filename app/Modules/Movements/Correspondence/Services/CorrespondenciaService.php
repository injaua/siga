<?php

namespace App\Modules\Movements\Correspondence\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Movements\Correspondence\Models\Correspondencia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Livro de registo de entrada e saída de correspondência: numeração sequencial por ano e
 * sentido (E-2026/0001, S-2026/0001), digitalização, despacho e encaminhamento.
 */
class CorrespondenciaService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function registar(array $dados, ?UploadedFile $ficheiro, ?int $userId): Correspondencia
    {
        return DB::transaction(function () use ($dados, $ficheiro, $userId) {
            $correspondencia = Correspondencia::query()->create([
                ...$dados,
                'numero' => $this->proximoNumero($dados['sentido'], (int) substr((string) $dados['data'], 0, 4)),
                'user_id' => $userId,
            ]);

            $this->guardarFicheiro($correspondencia, $ficheiro);

            $this->auditoria->registar('correspondencia.registada', __('Correspondência :numero registada: :assunto', [
                'numero' => $correspondencia->numero,
                'assunto' => $correspondencia->assunto,
            ]), $correspondencia);

            return $correspondencia;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Correspondencia $correspondencia, array $dados, ?UploadedFile $ficheiro): Correspondencia
    {
        $correspondencia->update(collect($dados)->except(['sentido'])->all());
        $this->guardarFicheiro($correspondencia, $ficheiro);

        return $correspondencia;
    }

    /**
     * @param  array{despacho: string, encaminhado_para_id?: int|null, estado: string}  $dados
     */
    public function despachar(Correspondencia $correspondencia, array $dados): Correspondencia
    {
        $correspondencia->update($dados);

        $this->auditoria->registar('correspondencia.despachada', __('Correspondência :numero despachada', ['numero' => $correspondencia->numero]), $correspondencia, $dados);

        return $correspondencia;
    }

    public function eliminar(Correspondencia $correspondencia): void
    {
        if ($correspondencia->ficheiro_path) {
            Storage::delete($correspondencia->ficheiro_path);
        }

        $this->auditoria->registar('correspondencia.eliminada', __('Correspondência :numero eliminada', ['numero' => $correspondencia->numero]), $correspondencia);

        $correspondencia->delete();
    }

    private function guardarFicheiro(Correspondencia $correspondencia, ?UploadedFile $ficheiro): void
    {
        if ($ficheiro === null) {
            return;
        }

        if ($correspondencia->ficheiro_path) {
            Storage::delete($correspondencia->ficheiro_path);
        }

        $correspondencia->update([
            'ficheiro_path' => $ficheiro->store("correspondencia/{$correspondencia->escola_id}"),
            'nome_original' => $ficheiro->getClientOriginalName(),
        ]);
    }

    private function proximoNumero(string $sentido, int $ano): string
    {
        $prefixo = ($sentido === 'entrada' ? 'E' : 'S')."-{$ano}/";
        $ultimo = Correspondencia::query()->where('numero', 'like', "{$prefixo}%")->lockForUpdate()->orderByDesc('id')->value('numero');

        return $prefixo.str_pad((string) ((int) substr((string) $ultimo, strlen($prefixo)) + 1), 4, '0', STR_PAD_LEFT);
    }
}
