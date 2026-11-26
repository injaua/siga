<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <script>
        (() => {
            let modo = 'auto';
            try { modo = localStorage.getItem('siga.modo') || 'auto'; } catch {}
            const escuro = modo === 'escuro' || (modo !== 'claro' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-bs-theme', escuro ? 'dark' : 'light');
        })();
    </script>
    <title>{{ config('app.name') }} — Sistema Integrado de Gestão Académica</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app"></div>
</body>
</html>
