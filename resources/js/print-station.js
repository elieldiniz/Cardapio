// Print station: left open on the computer next to the thermal printer. It asks the server for
// accepted orders, prints each ticket in a hidden frame and reports back. Printing without the
// dialog needs Chrome opened with --kiosk-printing and the printer set as the default one.
const root = document.querySelector('[data-station]');

if (root) {
    const base = root.dataset.station;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const log = document.querySelector('[data-station-log]');
    const status = document.querySelector('[data-station-status]');
    const frame = document.querySelector('[data-station-frame]');
    const queue = [];
    let busy = false;

    const say = (text) => {
        if (status) status.textContent = text;
    };
    const post = (path) => fetch(`${base}${path}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });

    function addLog(text) {
        if (!log) return;
        const li = document.createElement('li');
        li.textContent = `${new Date().toLocaleTimeString('pt-BR')} · ${text}`;
        log.prepend(li);
        while (log.children.length > 30) log.lastChild.remove();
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
            addLog(`Pedido ${order.code} impresso`);
        } catch {
            await post(`/pedidos/${order.id}/falhou`).catch(() => {});
            addLog(`Pedido ${order.code}: não foi possível imprimir, vou tentar de novo`);
        }
    }

    async function drain() {
        if (busy) return;
        busy = true;
        while (queue.length) await printOrder(queue.shift());
        busy = false;
    }

    async function check() {
        try {
            const response = await fetch(`${base}/pedidos`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            say(data.enabled ? 'Conectada. Aguardando pedidos…' : 'Conectada, mas a impressão automática está desligada nas Configurações.');
            queue.push(...data.orders);
            drain();
        } catch {
            say('Sem conexão com o servidor. Tentando de novo…');
        }
    }

    check();
    setInterval(check, 5000);
}
