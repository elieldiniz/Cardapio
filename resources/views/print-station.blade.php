<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Impressão automática · {{ $restaurant->name }}</title>
    @vite('resources/js/print-station.js')
    <style>
        body { margin: 0; min-height: 100vh; background: #151311; color: #f4efe9; font: 16px system-ui, sans-serif; display: flex; justify-content: center; padding: 32px 16px; box-sizing: border-box; }
        main { width: 100%; max-width: 560px; display: flex; flex-direction: column; gap: 18px; }
        h1 { font-size: 24px; margin: 0; } .muted { color: #a79f95; font-size: 14px; }
        .box { background: #1f1c19; border-radius: 14px; padding: 18px; }
        .status { font-size: 18px; font-weight: 700; color: #ff6b3d; }
        ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; font-size: 14px; color: #cfc7bc; }
        iframe { position: absolute; width: 1px; height: 1px; border: 0; left: -9999px; }
        code { background: #2a2622; padding: 2px 6px; border-radius: 6px; }
    </style>
</head>
<body>
<main data-station="{{ route('print-station.show', $token) }}">
    <div>
        <h1>🖨 Impressão automática</h1>
        <p class="muted">{{ $restaurant->name }}. Deixe esta página aberta no computador da impressora.</p>
    </div>
    <div class="box"><p class="status" data-station-status>Conectando…</p></div>
    <div class="box">
        <p class="muted" style="margin-top:0">Para imprimir sem a janela de confirmação, abra o Chrome com <code>--kiosk-printing</code> e deixe a impressora térmica como padrão do computador.</p>
        <p class="muted" style="margin-bottom:0">O tamanho do papel (58 ou 80 mm) e da letra se ajustam em <b>Comanda de teste</b>, neste mesmo computador.</p>
    </div>
    <div class="box"><p class="muted" style="margin-top:0">Últimas impressões</p><ul data-station-log></ul></div>
    <iframe data-station-frame title="Comanda" aria-hidden="true"></iframe>
</main>
</body>
</html>
