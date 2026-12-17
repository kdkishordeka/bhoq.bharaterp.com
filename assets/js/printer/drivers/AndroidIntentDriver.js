/**
 * BharatERP / DulonERP — Android Universal Intent Driver
 * Streams ESC/POS raw bytes to Bluetooth Classic (SPP) and USB OTG printers
 * on Android smartphones, tablets, and mobile POS devices using standard Android Intent schemes.
 * Compatible with RawBT Printer service (widely used standard in India & worldwide).
 */
(function (global) {
    'use strict';

    class AndroidIntentDriver {
        constructor(options = {}) {
            this.packageName = options.package || 'ru.a402d.rawbtprinter';
            this.scheme = options.scheme || 'rawbt';
        }

        /**
         * Check if current client OS is Android
         */
        static isAndroid() {
            return typeof navigator !== 'undefined' && /Android/i.test(navigator.userAgent);
        }

        /**
         * Attempt direct silent background printing via RawBT local WebSocket service.
         * Runs 100% in background on Android without switching apps, reloading, or closing browser.
         * @param {string} base64Data
         * @param {number} timeoutMs
         */
        printViaWebSocket(base64Data, timeoutMs = 350) {
            return new Promise((resolve, reject) => {
                if (typeof WebSocket === 'undefined') {
                    return reject(new Error("WebSocket not supported"));
                }
                let resolved = false;
                let ws;
                const finish = (fn, val) => {
                    if (!resolved) {
                        resolved = true;
                        clearTimeout(timer);
                        fn(val);
                    }
                };
                const timer = setTimeout(() => {
                    try { if (ws) ws.close(); } catch (e) {}
                    finish(reject, new Error("RawBT WebSocket connection timeout"));
                }, timeoutMs);

                try {
                    ws = new WebSocket('ws://127.0.0.1:40213/');
                    ws.binaryType = 'arraybuffer';
                } catch (e) {
                    return finish(reject, e);
                }

                ws.onopen = () => {
                    try {
                        const binaryStr = atob(base64Data);
                        const len = binaryStr.length;
                        const bytes = new Uint8Array(len);
                        for (let i = 0; i < len; i++) {
                            bytes[i] = binaryStr.charCodeAt(i);
                        }
                        ws.send(bytes.buffer);
                        setTimeout(() => {
                            try { ws.close(); } catch (e) {}
                        }, 500);
                        finish(resolve, { success: true, method: 'RawBT_WebSocket' });
                    } catch (err) {
                        finish(reject, err);
                    }
                };

                ws.onerror = (err) => {
                    finish(reject, err);
                };
            });
        }

        /**
         * Print Base64 ESC/POS payload via Android Web Intent or Background WebSocket
         * @param {string} base64Data Base64 encoded binary ESC/POS stream
         * @param {Object} options Optional print parameters
         */
        async print(base64Data, options = {}) {
            if (!base64Data) {
                throw new Error("AndroidIntentDriver: No print data provided.");
            }

            // 1. If running inside a custom WebView with injected Android interface
            if (global.AndroidPrinter && typeof global.AndroidPrinter.printRaw === 'function') {
                global.AndroidPrinter.printRaw(base64Data);
                return { success: true, method: 'AndroidNativeBridge' };
            }

            // 2. Try RawBT local WebSocket background service first (silent, no app switch, no reload, no close)
            try {
                const wsRes = await this.printViaWebSocket(base64Data, 350);
                if (wsRes && wsRes.success) {
                    return wsRes;
                }
            } catch (wsErr) {
                // WebSocket service inactive or disabled; fall back to Intent
            }

            // 3. Universal Android Intent URI (RawBT standard syntax without launchFlags)
            const playStoreFallback = "https://play.google.com/store/apps/details?id=" + this.packageName;
            const intentUrl = `intent:base64,${base64Data}#Intent;scheme=${this.scheme};package=${this.packageName};S.browser_fallback_url=${encodeURIComponent(playStoreFallback)};end;`;

            try {
                // Safely trigger intent via anchor click without replacing top-level location.href.
                const a = document.createElement('a');
                a.href = intentUrl;
                a.style.display = 'none';
                document.body.appendChild(a);
                a.click();
                setTimeout(() => {
                    try {
                        if (a.parentNode) {
                            a.parentNode.removeChild(a);
                        }
                    } catch (err) {}
                }, 1000);
            } catch (e) {
                // Fallback to direct rawbt: custom protocol link
                try {
                    const rawbtLink = document.createElement('a');
                    rawbtLink.href = 'rawbt:base64,' + base64Data;
                    rawbtLink.style.display = 'none';
                    document.body.appendChild(rawbtLink);
                    rawbtLink.click();
                    setTimeout(() => {
                        try {
                            if (rawbtLink.parentNode) {
                                rawbtLink.parentNode.removeChild(rawbtLink);
                            }
                        } catch (err) {}
                    }, 1000);
                } catch (err2) {
                    console.error("Android print dispatch error:", err2);
                }
            }

            return { success: true, method: 'AndroidIntent' };
        }
    }

    global.AndroidIntentDriver = AndroidIntentDriver;
})(typeof window !== 'undefined' ? window : this);
