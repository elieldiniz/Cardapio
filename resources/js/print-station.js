// Print station control panel: left open (or minimised) on the computer next to the thermal printer.
// It asks the server for accepted orders, prints each ticket in a hidden frame and reports back.
// The paper width and font are choices of this computer, kept in its own localStorage and read by the ticket frame.
const root = document.querySelector('[data-station]');

if (root) {
    const base = root.dataset.station;
    const sampleUrl = root.dataset.sampleUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const $ = (selector) => document.querySelector(selector);
    const frame = $('[data-station-frame]');
    const queue = [];
    let busy = false;
    let lastGood = 0;

    // ---- paper settings (same key the ticket reads) ----
    const KEY = 'degusta-ticket';
    const readSettings = () => {
        try {
            return { width: '80', font: '13', auto: false, ...(JSON.parse(localStorage.getItem(KEY)) ?? {}) };
        } catch {
            return { width: '80', font: '13', auto: false };
        }
    };
    const settings = readSettings();
    for (const input of document.querySelectorAll('[data-station-setting]')) {
        input.value = settings[input.dataset.stationSetting];
        input.addEventListener('change', () => {
            settings[input.dataset.stationSetting] = input.value;
            try {
                localStorage.setItem(KEY, JSON.stringify(settings));
            } catch {
                // Storage disabled: the choice lasts until the page closes.
            }
        });
    }

    // ---- first-time setup box hides once a test ticket was printed on this computer ----
    const SETUP_KEY = 'degusta-station-tested';
    const setup = $('[data-station-setup]');
    try {
        if (localStorage.getItem(SETUP_KEY) === '1' && setup) setup.hidden = true;
    } catch {
        // ignore
    }

    function badge(state, title, detail) {
        const element = $('[data-station-badge]');
        element.dataset.state = state;
        $('[data-station-title]').textContent = title;
        $('[data-station-detail]').textContent = detail;
    }

    const post = (path) => fetch(`${base}${path}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });

    function addLog(text) {
        const list = $('[data-station-log]');
        $('[data-station-empty]')?.remove();
        const li = document.createElement('li');
        li.textContent = `${new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })} · ${text}`;
        list.prepend(li);
        while (list.children.length > 20) list.lastChild.remove();
    }

    function printFrame(url) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => reject(new Error('timeout')), 20000);
            const onMessage = (event) => {
                if (event.origin !== window.location.origin || event.data?.type !== 'ticket-ready') return;
                window.removeEventListener('message', onMessage);
                clearTimeout(timer);
                setTimeout(() => {
                    try {
                        frame.contentWindow.focus();
                        frame.contentWindow.print();
                        resolve();
                    } catch (error) {
                        reject(error);
                    }
                }, 250);
            };
            window.addEventListener('message', onMessage);
            frame.src = url;
        });
    }

    async function printOrder(order) {
        try {
            for (let copy = 0; copy < order.copies; copy++) {
                await printFrame(order.ticket_url);
                await new Promise((done) => setTimeout(done, 1500));
            }
            await post(`/pedidos/${order.id}/impresso`);
            addLog(`Pedido ${order.code} enviado à impressora`);
        } catch {
            await post(`/pedidos/${order.id}/falhou`).catch(() => {});
            addLog(`Pedido ${order.code}: não consegui imprimir, vou tentar de novo`);
        }
    }

    async function drain() {
        if (busy) return;
        busy = true;
        while (queue.length) await printOrder(queue.shift());
        busy = false;
    }

    // ---- test ticket ----
    $('[data-station-test]')?.addEventListener('click', async () => {
        const result = $('[data-station-test-result]');
        result.textContent = 'Enviando para a impressora…';
        busy = true;

        try {
            await printFrame(sampleUrl);
            result.textContent = 'Comanda de teste enviada para impressão.';
            try {
                localStorage.setItem(SETUP_KEY, '1');
            } catch {
                // ignore
            }
            addLog('Comanda de teste enviada');
        } catch {
            result.textContent = 'Não consegui enviar o teste. Confira se a impressora está ligada e é a padrão.';
        } finally {
            busy = false;
        }
    });

    async function check() {
        try {
            const response = await fetch(`${base}/pedidos`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            lastGood = Date.now();

            $('[data-station-count]').textContent = data.printed_today;
            $('[data-station-last]').textContent = data.last ? `${data.last.code} · ${data.last.at}` : '—';

            if (data.enabled) {
                badge('ok', 'Impressão funcionando', 'Os pedidos aceitos são enviados para impressão automaticamente.');
            } else {
                badge('paused', 'Impressão desligada', 'Ligue “Imprimir os pedidos aceitos” em Configurações do painel.');
            }

            queue.push(...data.orders);
            drain();
        } catch {
            const seconds = Math.round((Date.now() - lastGood) / 1000);
            badge('down', 'Sem conexão com o servidor', lastGood ? `Sem resposta há ${seconds}s. Tentando de novo…` : 'Verifique a internet deste computador.');
        }
    }

    check();
    setInterval(check, 5000);
}
