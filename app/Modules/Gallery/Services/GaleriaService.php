<?php

namespace App\Modules\Gallery\Services;

use App\Modules\Gallery\Models\Album;
use App\Modules\Gallery\Models\Foto;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Galeria: álbuns publicados visíveis para o público a que se destinam (quem gere a galeria vê
 * também os rascunhos). As fotografias ficam em disco privado.
 */
class GaleriaService
{
    /**
     * @return Builder<Album>
     */
    public function visiveisPara(User $user): Builder
    {
        $query = Album::query();

        if ($user->temPermissao('galeria.gerir')) {
            return $query;
        }

        return $query->where('publicado', true)->whereIn('publico', array_values(array_filter([
            'todos',
            $user->temPermissao('portal.aluno') ? 'alunos' : null,
            $user->temPermissao('portal.encarregado') ? 'encarregados' : null,
            $user->professor !== null ? 'professores' : null,
            ! $user->isAreaAluno() ? 'funcionarios' : null,
        ])));
    }

    public function podeVer(User $user, Album $album): bool
    {
        return $this->visiveisPara($user)->whereKey($album->id)->exists();
    }

    /**
     * @param  list<UploadedFile>  $ficheiros
     */
    public function adicionarFotos(Album $album, array $ficheiros): int
    {
        $ordem = (int) $album->fotos()->max('ordem');

        foreach ($ficheiros as $ficheiro) {
            $album->fotos()->create([
                'caminho' => $ficheiro->store("galeria/{$album->escola_id}/{$album->id}"),
                'legenda' => pathinfo($ficheiro->getClientOriginalName(), PATHINFO_FILENAME),
                'ordem' => ++$ordem,
                'tamanho' => $ficheiro->getSize(),
            ]);
        }

        return count($ficheiros);
    }

    public function eliminarFoto(Foto $foto): void
    {
        Storage::delete($foto->caminho);
        $foto->delete();
    }

    public function eliminarAlbum(Album $album): void
    {
        Storage::deleteDirectory("galeria/{$album->escola_id}/{$album->id}");
        $album->delete();
    }
}
