<?php

namespace App\Shared\Services;

use App\Modules\Identity\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Envio de ficheiros em partes: o navegador corta o ficheiro em partes de 1 MB, que ficam abaixo
 * do limite de upload do PHP (upload_max_filesize, 2 MB por omissão), e o servidor junta-as numa
 * pasta temporária. O formulário envia depois só o identificador do carregamento, que se converte
 * num ficheiro normal (UploadedFile) antes da validação. Os carregamentos com mais de um dia são
 * apagados.
 */
class CarregamentoService
{
    public const TAMANHO_PARTE = 1024 * 1024;

    public const TAMANHO_MAXIMO = 100 * 1024 * 1024;

    /**
     * @return array{id: string, tamanho_parte: int}
     *
     * @throws ValidationException
     */
    public function iniciar(User $user, string $nome, int $tamanho, ?string $tipo): array
    {
        $this->limparAntigos();

        if ($tamanho > self::TAMANHO_MAXIMO) {
            throw ValidationException::withMessages(['tamanho' => __('O ficheiro excede o tamanho máximo de :mb MB.', ['mb' => self::TAMANHO_MAXIMO / 1024 / 1024])]);
        }

        $id = (string) Str::uuid();
        Storage::put($this->pasta($id).'/dados', '');
        Storage::put($this->pasta($id).'/meta.json', json_encode([
            'user_id' => $user->id,
            'nome' => basename($nome),
            'tipo' => $tipo,
            'tamanho' => $tamanho,
        ]));

        return ['id' => $id, 'tamanho_parte' => self::TAMANHO_PARTE];
    }

    /**
     * Acrescenta a parte seguinte (pela ordem). Devolve os bytes já recebidos.
     *
     * @throws ValidationException
     */
    public function receberParte(User $user, string $id, int $indice, UploadedFile $parte): int
    {
        $meta = $this->meta($user, $id);
        $recebidos = Storage::size($this->pasta($id).'/dados');

        if ($indice !== intdiv($recebidos, self::TAMANHO_PARTE) || $parte->getSize() > self::TAMANHO_PARTE || $recebidos + $parte->getSize() > $meta['tamanho']) {
            throw ValidationException::withMessages(['parte' => __('Parte do ficheiro fora de ordem. Envie o ficheiro de novo.')]);
        }

        Storage::append($this->pasta($id).'/dados', (string) file_get_contents($parte->getRealPath()), '');

        return $recebidos + $parte->getSize();
    }

    /**
     * O ficheiro completo, pronto a validar e a guardar como qualquer ficheiro enviado.
     *
     * @throws ValidationException
     */
    public function ficheiro(User $user, string $id, string $campo = 'ficheiro'): UploadedFile
    {
        $meta = $this->meta($user, $id, $campo);
        $caminho = $this->pasta($id).'/dados';

        if (Storage::size($caminho) !== $meta['tamanho']) {
            throw ValidationException::withMessages([$campo => __('O envio do ficheiro não terminou. Envie-o de novo.')]);
        }

        return new UploadedFile(Storage::path($caminho), $meta['nome'], $meta['tipo'] ?: null, null, true);
    }

    public function apagar(string $id): void
    {
        if (Str::isUuid($id)) {
            Storage::deleteDirectory($this->pasta($id));
        }
    }

    /**
     * @return array{user_id: int, nome: string, tipo: ?string, tamanho: int}
     *
     * @throws ValidationException
     */
    private function meta(User $user, string $id, string $campo = 'carregamento'): array
    {
        $ficheiro = Str::isUuid($id) ? $this->pasta($id).'/meta.json' : null;
        $meta = $ficheiro && Storage::exists($ficheiro) ? json_decode((string) Storage::get($ficheiro), true) : null;

        if (! $meta || $meta['user_id'] !== $user->id) {
            throw ValidationException::withMessages([$campo => __('O envio do ficheiro expirou ou não existe. Envie-o de novo.')]);
        }

        return $meta;
    }

    private function pasta(string $id): string
    {
        return "carregamentos/{$id}";
    }

    private function limparAntigos(): void
    {
        foreach (Storage::directories('carregamentos') as $pasta) {
            if (Storage::exists("{$pasta}/meta.json") && Storage::lastModified("{$pasta}/meta.json") < now()->subDay()->getTimestamp()) {
                Storage::deleteDirectory($pasta);
            }
        }
    }
}
