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
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #151311; color: #f4efe9; font: 15px/1.45 system-ui, sans-serif; display: flex; justify-content: center; padding: 24px 16px; }
        main { width: 100%; max-width: 520px; display: flex; flex-direction: column; gap: 14px; }
        h1 { font-size: 20px; margin: 0; } h2 { font-size: 13px; margin: 0 0 8px; color: #a79f95; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .muted { color: #a79f95; font-size: 13px; margin: 0; }
        .box { background: #1f1c19; border-radius: 14px; padding: 16px; }
        .badge { display: flex; align-items: center; gap: 12px; border-radius: 14px; padding: 18px; font-size: 20px; font-weight: 800; background: #2a2622; }
        .badge .dot { width: 14px; height: 14px; border-radius: 50%; background: #6b645c; flex: none; }
        .badge[data-state="ok"] { background: #12301f; color: #6ee7a0; } .badge[data-state="ok"] .dot { background: #34d17c; box-shadow: 0 0 0 5px rgba(52,209,124,.2); }
        .badge[data-state="paused"] { background: #3a2e12; color: #f6c453; } .badge[data-state="paused"] .dot { background: #f6c453; }
        .badge[data-state="down"] { background: #3a1616; color: #ff8a8a; } .badge[data-state="down"] .dot { background: #ff6b6b; }
        .badge small { display: block; font-size: 13px; font-weight: 500; opacity: .85; margin-top: 2px; }
        .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .stat b { display: block; font-size: 22px; color: #fff; white-space: nowrap; } .stat span { font-size: 12px; color: #a79f95; }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; }
        label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; color: #a79f95; flex: 1; min-width: 120px; }
        select { background: #2a2622; color: #f4efe9; border: 1px solid #3a352f; border-radius: 8px; padding: 9px; font-size: 14px; }
        button { background: #ff6b3d; color: #fff; border: 0; border-radius: 9px; padding: 11px 16px; font-weight: 800; font-size: 14px; cursor: pointer; }
        button.ghost { background: transparent; color: #a79f95; border: 1px solid #3a352f; font-weight: 600; }
        ol { margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 6px; font-size: 14px; color: #d9d1c6; }
        ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 5px; font-size: 13px; color: #cfc7bc; }
        details summary { cursor: pointer; font-size: 13px; color: #a79f95; }
        iframe { position: absolute; width: 1px; height: 1px; border: 0; left: -9999px; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
<main data-station="{{ route('print-station.show', $token) }}" data-sample-url="{{ route('print-station.sample', $token) }}">
    <div>
        <h1>🖨 Impressão automática</h1>
        <p class="muted">{{ $restaurant->name }}</p>
    </div>

    <div class="badge" data-station-badge data-state="down">
        <span class="dot"></span>
        <div><span data-station-title>Conectando…</span><small data-station-detail>Aguarde um instante.</small></div>
    </div>

    <div class="box stats">
        <div class="stat"><b data-station-count>0</b><span>pedidos enviados hoje</span></div>
        <div class="stat"><b data-station-last>—</b><span>último pedido enviado</span></div>
    </div>

    <div class="box" data-station-setup>
        <h2>Configurar a impressora</h2>
        <ol>
            <li>Ligue a impressora térmica e deixe-a como <b>impressora padrão</b> do computador.</li>
            <li>Escolha abaixo o tamanho do papel.</li>
            <li>Clique em <b>Imprimir comanda de teste</b>. Ela é enviada para impressão. Se a impressora recebeu, está pronto.</li>
        </ol>
        <p class="muted" style="margin-top:10px">Se aparecer a janela de impressão do navegador a cada pedido, a impressão sem janela ainda não está liberada neste computador.</p>
    </div>

    <div class="box">
        <h2>Papel e teste</h2>
        <div class="row">
            <label>Largura do papel
                <select data-station-setting="width"><option value="58">58 mm</option><option value="80">80 mm</option></select>
            </label>
            <label>Letra
                <select data-station-setting="font"><option value="11">Pequena</option><option value="13">Média</option><option value="15">Grande</option></select>
            </label>
            <button type="button" data-station-test>Imprimir comanda de teste</button>
        </div>
        <p class="muted" style="margin-top:8px" data-station-test-result></p>
    </div>

    <div class="box">
        <details open>
            <summary>Últimos envios</summary>
            <ul data-station-log style="margin-top:10px"><li class="muted" data-station-empty>Nenhum envio ainda.</li></ul>
        </details>
    </div>

    <iframe data-station-frame title="Comanda" aria-hidden="true"></iframe>
</main>
</body>
</html>
