/**
 * BharatERP / DulonERP — Network Socket Hardware Driver
 * Sends ESC/POS raw bytes directly to Network / WiFi printers on Port 9100
 * through the BharatERP PHP backend relay (/api/printer_relay/print_raw).
 * Ideal for Kitchen KOT printers, Bar printers, and multi-counter shared devices.
 */
(function (global) {
    'use strict';

    class NetworkSocketDriver {
        constructor(relayUrl = '/api/printer_relay/print_raw') {
            this.relayUrl = relayUrl;
        }

        /**
         * Dispatches raw base64 byte stream to network printer IP
         * @param {string} base64Data 
         * @param {string} ipAddress 
         * @param {number} port default 9100
         */
        async print(base64Data, ipAddress, port = 9100) {
            if (!ipAddress) {
                throw new Error("NetworkSocketDriver: IP Address is required for network printing.");
            }

            const payload = {
                IP_ADDRESS: ipAddress,
                PORT: parseInt(port, 10) || 9100,
                RAW_DATA: base64Data
            };

            const res = await fetch(this.relayUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });

            if (!res.ok) {
                throw new Error(`Network Print Relay HTTP Error: ${res.status}`);
            }

            const json = await res.json();
            if (parseInt(json.SUCCESS, 10) <= 0) {
                const detail = json.ERROR || json.MASSAGE || "Failed to reach network printer.";
                throw new Error(`Network Printer (${ipAddress}:${port}) unreachable: ${detail}`);
            }

            return { success: true, message: "Printed successfully via Network Relay to " + ipAddress };
        }

        /**
         * Test socket connection to network printer IP:Port
         */
        async testConnection(ipAddress, port = 9100) {
            try {
                const res = await fetch('/api/printer_relay/test_connection', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ IP_ADDRESS: ipAddress, PORT: port })
                });
                if (!res.ok) return { connected: false, message: `HTTP Error: ${res.status}` };
                const json = await res.json();
                const ok = parseInt(json.SUCCESS, 10) > 0;
                return {
                    connected: ok,
                    message: ok ? `Network printer (${ipAddress}:${port}) is online and connected` : (json.ERROR || json.MASSAGE || "Printer unreachable")
                };
            } catch (err) {
                return { connected: false, message: err.message || String(err) };
            }
        }
    }

    global.NetworkSocketDriver = NetworkSocketDriver;
})(typeof window !== 'undefined' ? window : this);
