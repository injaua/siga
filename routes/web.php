<?php

use Illuminate\Support\Facades\Route;

/*
| O frontend é uma SPA Vue: todas as rotas não-API devolvem a mesma página.
*/
Route::view('/{any?}', 'app')->where('any', '^(?!api|sanctum|up|storage).*$')->name('spa');
