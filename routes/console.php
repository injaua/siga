<?php

use App\Modules\Finance\Services\LembreteDividaService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('financas:lembrar-dividas', function (ContextoEscola $contexto, LembreteDividaService $lembretes) {
    foreach (Entidade::query()->escolas()->where('activo', true)->get() as $escola) {
        $total = $contexto->executarEm($escola, fn () => $lembretes->enviar());
        if ($total > 0) {
            $this->info("{$escola->nome}: {$total} lembrete(s)");
        }
    }
})->purpose('Envia os lembretes de dívida das escolas que os activaram');

Schedule::command('financas:lembrar-dividas')->dailyAt('08:00');
