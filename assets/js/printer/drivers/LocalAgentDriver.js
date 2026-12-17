/**
 * BharatERP / DulonERP — Local Desktop Print Agent Driver
 * Connects to a lightweight local background print agent on PC
 * (http://127.0.0.1:8182 or ws://127.0.0.1:8182).
 * Enables 100% silent background printing to any Windows installed spooler driver
 * (Epson, TVS, HP Laser, Canon, Zebra, POS thermal, Dot Matrix, etc.).
 */
(function (global) {
    'use strict';

    class LocalAgentDriver {
        constructor(url = 'http://127.0.0.1:8182', options = {}) {
            const rawUrl = String(url || 'http://127.0.0.1:8182');
            this.allowLegacyWebSocket = options.allowLegacyWebSocket === true || /^wss?:/i.test(rawUrl);
            this.agentUrl = rawUrl.replace(/\/$/, '');
            this.wsUrl = String(options.wsUrl || this.agentUrl.replace(/^http/i, 'ws')).replace(/\/$/, '');
            this.httpUrl = this.agentUrl.replace(/^ws:/i, 'http:').replace(/^wss:/i, 'https:');
        }

        getHttpUrl(path = '') {
            return this.httpUrl + (path ? ('/' + String(path).replace(/^\//, '')) : '');
        }

        getWsUrl() {
            return this.wsUrl;
        }

        /**
         * Test connection to local agent
         */
        async isAgentRunning() {
            try {
                const response = await fetch(this.getHttpUrl('health'), {
                    method: 'GET',
                    cache: 'no-store',
                    credentials: 'omit'
                });
                if (response.ok) return true;
            } catch (e) {
                // Fall through to the legacy WebSocket health probe.
            }

            if (!this.allowLegacyWebSocket) return false;

            return new Promise((resolve) => {
                try {
                    const ws = new WebSocket(this.getWsUrl());
                    const timeout = setTimeout(() => {
                        try { ws.close(); } catch (e) {}
                        resolve(false);
                    }, 1500);
                    ws.onopen = () => {
                        clearTimeout(timeout);
                        ws.close();
                        resolve(true);
                    };
                    ws.onerror = () => {
                        clearTimeout(timeout);
                        resolve(false);
                    };
                } catch (e) {
                    resolve(false);
                }
            });
        }

        /**
         * Send raw print job to desktop print agent
         * @param {string} base64Data 
         * @param {string} printerName Specific Windows driver name (or default)
         * @param {Object} options Additional print flags
         */
        async print(base64Data, printerName = '', options = {}) {
            const payload = {
                action: 'print_raw',
                printer: printerName || 'default',
                printerName: printerName || '',
                flavor: 'raw',
                data: base64Data,
                cut: options.cut !== false
            };

            // Prefer HTTP because it works with a small Windows PowerShell agent
            // and does not require a WebSocket dependency on the client machine.
            try {
                const response = await fetch(this.getHttpUrl('print'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    credentials: 'omit',
                    body: JSON.stringify(payload)
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || (!result.success && result.status !== 'ok')) {
                    throw new Error(result.error || result.message || ('Local Print Agent HTTP error: ' + response.status));
                }
                return { success: true, method: 'LOCAL_AGENT', message: result.message || 'Printed silently via Windows printer driver' };
            } catch (httpError) {
                // Preserve compatibility with the original WebSocket agent.
                if (!this.allowLegacyWebSocket) throw httpError;
                return new Promise((resolve, reject) => {
                try {
                    const ws = new WebSocket(this.getWsUrl());
                    const timeout = setTimeout(() => {
                        ws.close();
                        reject(httpError || new Error("Local Print Agent timeout. Make sure DulonPrint Agent is running."));
                    }, 4000);

                    ws.onopen = () => {
                        ws.send(JSON.stringify(payload));
                    };

                    ws.onmessage = (event) => {
                        clearTimeout(timeout);
                        try {
                            const res = JSON.parse(event.data);
                            ws.close();
                            if (res.status === 'ok' || res.success) {
                                resolve({ success: true, method: 'LOCAL_AGENT', message: res.message || "Printed silently via Windows printer driver" });
                            } else {
                                reject(new Error(res.error || "Agent print failed"));
                            }
                        } catch (e) {
                            resolve({ success: true });
                        }
                    };

                    ws.onerror = (err) => {
                        clearTimeout(timeout);
                        reject(httpError || new Error("Cannot connect to Local Print Agent at " + this.httpUrl));
                    };
                } catch (err) {
                    reject(httpError || err);
                }
                });
            }
        }
    }

    global.LocalAgentDriver = LocalAgentDriver;
})(typeof window !== 'undefined' ? window : this);

