<?php

namespace App\Shared\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Página da listagem ou, com "todos" (selecção e exportação), a lista completa até ao limite.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>|Collection<int, TModel>
     */
    protected function paginar(Builder $query, Request $request, int $porPagina = 20): LengthAwarePaginator|Collection
    {
        return $request->boolean('todos')
            ? $query->limit($request->boolean('exportacao') ? 10000 : 1000)->get()
            : $query->paginate($request->integer('per_page', $porPagina));
    }
}
