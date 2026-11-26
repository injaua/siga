<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documento->titulo }} n.º {{ $documento->numero }}</title>
    <style>
        @page { size: A4; margin: 18mm 18mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: "Times New Roman", Georgia, serif; font-size: 12.5pt; line-height: 1.55; color: #111; margin: 0; background: #f2f2f2; }
        .folha { background: #fff; max-width: 210mm; min-height: 297mm; margin: 12px auto; padding: 18mm; position: relative; }
        .cabecalho { text-align: center; text-transform: uppercase; font-size: 10.5pt; line-height: 1.35; }
        .cabecalho img { max-height: 70px; margin-bottom: 6px; }
        .cabecalho .escola { font-weight: bold; font-size: 12pt; margin-top: 4px; }
        h1 { text-align: center; font-size: 15pt; letter-spacing: .04em; margin: 28px 0 4px; text-decoration: underline; }
        .numero { text-align: center; font-size: 10.5pt; margin-bottom: 22px; }
        .corpo p { text-align: justify; margin: 0 0 12px; }
        table.notas { width: 100%; border-collapse: collapse; margin: 8px 0 14px; font-size: 11pt; }
        table.notas th, table.notas td { border: 1px solid #555; padding: 3px 6px; }
        table.notas th { background: #eee; text-align: left; }
        table.notas .num { text-align: center; width: 14%; }
        .local { margin-top: 26px; }
        .assinatura { margin-top: 38px; text-align: center; }
        .assinatura .linha { width: 60%; margin: 46px auto 4px; border-top: 1px solid #111; }
        .aprovacao { font-size: 9.5pt; color: #444; text-align: center; margin-top: 6px; }
        .verificacao { display: flex; align-items: center; gap: 14px; margin-top: 34px; padding-top: 10px; border-top: 1px solid #bbb; font-size: 9pt; color: #333; font-family: Arial, sans-serif; }
        .verificacao svg { flex: none; }
        .marca-agua { position: absolute; top: 42%; left: 0; right: 0; text-align: center; font: bold 44pt Arial, sans-serif; color: rgba(200, 0, 0, .16); transform: rotate(-24deg); pointer-events: none; }
        .rodape-modelo { font-size: 10pt; color: #333; }
        .barra { max-width: 210mm; margin: 12px auto 0; text-align: right; font-family: Arial, sans-serif; }
        .barra button { padding: 6px 14px; font-size: 14px; cursor: pointer; }
        @media print { body { background: #fff; } .folha { margin: 0; padding: 0; min-height: auto; max-width: none; } .barra { display: none; } }
    </style>
</head>
<body>
    <div class="barra"><button type="button" onclick="window.print()">{{ __('Imprimir / guardar como PDF') }}</button></div>
    <main class="folha">
        @if ($documento->estado !== 'emitido')
            <div class="marca-agua">{{ $documento->estado === 'anulado' ? __('ANULADO') : __('RASCUNHO — AGUARDA APROVAÇÃO') }}</div>
        @endif

        <header class="cabecalho">
            @if (! empty($identidade['logo_url']))
                <img src="{{ $identidade['logo_url'] }}" alt="">
            @endif
            <div>República de Moçambique</div>
            @if ($escola?->provincia)
                <div>Governo da Província de {{ $escola->provincia }}</div>
            @endif
            @if ($escola?->distrito)
                <div>Serviço Distrital de Educação, Juventude e Tecnologia de {{ $escola->distrito }}</div>
            @endif
            <div class="escola">{{ $escola?->nome ?? $identidade['nome'] }}</div>
        </header>

        <h1>{{ $documento->titulo }}</h1>
        <div class="numero">N.º {{ $documento->numero }}</div>

        <section class="corpo">{!! $documento->conteudo !!}</section>

        <p class="local">{{ $escola?->distrito ?? $escola?->provincia ?? '' }}{{ ($escola?->distrito ?? $escola?->provincia) ? ', ' : '' }}{{ ($documento->aprovado_em ?? $documento->created_at)->format('d/m/Y') }}</p>

        <div class="assinatura">
            <div>{{ __('O(A) Director(a) da Escola') }}</div>
            <div class="linha"></div>
            <div>{{ $director ?: '' }}</div>
            @if ($documento->estado === 'emitido' && $documento->aprovador)
                <div class="aprovacao">{{ __('Aprovado electronicamente por :nome em :data.', ['nome' => $documento->aprovador->name, 'data' => $documento->aprovado_em->format('d/m/Y H:i')]) }}</div>
            @endif
        </div>

        <footer class="verificacao">
            {!! $qr !!}
            <div>
                {{ __('Verifique a autenticidade deste documento lendo o código QR ou em') }}<br>
                <strong>{{ $urlVerificacao }}</strong><br>
                {{ __('Código de verificação') }}: <strong>{{ $documento->codigo }}</strong>
                @if ($documento->estado === 'anulado')
                    <br><strong>{{ __('Documento anulado em :data: :motivo', ['data' => $documento->anulado_em?->format('d/m/Y'), 'motivo' => $documento->motivo_anulacao]) }}</strong>
                @endif
            </div>
        </footer>
    </main>
</body>
</html>
