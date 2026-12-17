/**
 * BharatERP / DulonERP — Web Serial Hardware Driver
 * USB / virtual COM and Bluetooth Classic (SPP) printing via Web Serial.
 */
(function (global) {
    'use strict';

    const SPP_SERVICE = '00001101-0000-1000-8000-00805f9b34fb';

    class WebSerialDriver {
        constructor({ bluetooth = false } = {}) {
            this.port = null;
            this.writer = null;
            this.baudRate = 9600; // Standard thermal printer baud rate
            this.bluetooth = bluetooth;
            this.printQueue = Promise.resolve();
        }

        /**
         * Check if the browser supports the wired Web Serial path.
         */
        static isSupported() {
            if (typeof navigator === 'undefined' || !('serial' in navigator)) {
                return false;
            }
            const isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) ||
                (navigator.userAgentData && navigator.userAgentData.platform === 'Android') ||
                (navigator.platform && /Linux arm|Linux aarch64/i.test(navigator.platform) && navigator.maxTouchPoints > 1);
            return !isMobile;
        }

        static supportsBluetoothClassic() {
            return typeof navigator !== 'undefined' &&
                typeof navigator.serial?.requestPort === 'function' &&
                typeof navigator.serial.getPorts === 'function';
        }

        async getAuthorizedBluetoothPort() {
            const ports = (await navigator.serial.getPorts()).filter(port => {
                const service = port.getInfo().bluetoothServiceClassId;
                return service === SPP_SERVICE || service === 0x1101;
            });
            if (ports.includes(this.port)) return this.port;
            // SPP metadata does not identify a specific printer across pages.
            return ports.length === 1 ? ports[0] : null;
        }

        /**
         * Check if any USB printer is already paired and authorized
         */
        static async hasPairedPort() {
            if (!WebSerialDriver.isSupported()) return false;
            try {
                const ports = await navigator.serial.getPorts();
                return Array.isArray(ports) && ports.length > 0;
            } catch (e) {
                return false;
            }
        }

        /**
         * Prompt user to pair a USB / Serial printer
         */
        async requestPort() {
            if (this.bluetooth) {
                this.port = await navigator.serial.requestPort({ filters: [{ bluetoothServiceClassId: SPP_SERVICE }] });
                return this.port.getInfo();
            }
            if (!WebSerialDriver.isSupported()) {
                throw new Error("Web Serial API is not supported in this browser. Please use Chrome or Edge on desktop PC.");
            }
            try {
                this.port = await navigator.serial.requestPort();
                return this.port.getInfo();
            } catch (e) {
                if (e.name === 'NotFoundError') {
                    throw new Error("No USB printer selected in the device prompt.");
                }
                throw e;
            }
        }

        /**
         * Automatically connect to previously authorized Serial / USB printer silently on document ready
         * (Runs without user gesture prompt)
         */
        async autoConnect(options = {}) {
            if (this.bluetooth) {
                const port = await this.getAuthorizedBluetoothPort();
                return { connected: !!port, port: port, name: 'Bluetooth Classic Printer' };
            }
            if (!WebSerialDriver.isSupported()) return { connected: false, reason: 'unsupported' };
            try {
                const ports = await navigator.serial.getPorts();
                if (!ports || ports.length === 0) {
                    return { connected: false, reason: 'no_paired_ports' };
                }
                this.port = ports[0];
                const info = typeof this.port.getInfo === 'function' ? this.port.getInfo() : {};
                const usbVendorId = info.usbVendorId ? '0x' + info.usbVendorId.toString(16) : 'Unknown';
                const usbProductId = info.usbProductId ? '0x' + info.usbProductId.toString(16) : 'Unknown';
                const name = "USB Serial Printer (" + usbVendorId + ":" + usbProductId + ")";

                // Open port if needed
                if (!this.port.readable || !this.port.writable) {
                    const baud = options.baudRate || this.baudRate;
                    try {
                        await this.port.open({ baudRate: baud });
                    } catch (e) {
                        if (e.name !== 'InvalidStateError') {
                            console.warn("[WebSerialDriver] Port open warning:", e);
                        }
                    }
                }

                if (typeof localStorage !== 'undefined') {
                    try {
                        localStorage.setItem('dulon_default_serial_printer', JSON.stringify({
                            name: name,
                            vendorId: usbVendorId,
                            productId: usbProductId,
                            savedAt: Date.now()
                        }));
                    } catch (e) {}
                }

                console.log("[WebSerialDriver] Automatically paired default Serial/USB printer on ready: " + name);
                return { connected: true, port: this.port, name: name, info: info };
            } catch (err) {
                console.warn("[WebSerialDriver] autoConnect failed:", err);
                return { connected: false, error: err };
            }
        }

        /**
         * Connect to already-paired or newly selected port
         * @param {object} options
         * @param {boolean} interactive If true, prompts device picker when no device is paired
         */
        async connect(options = {}, interactive = true) {
            if (this.bluetooth) {
                this.port = await this.getAuthorizedBluetoothPort();
                if (!this.port) {
                    throw new Error('Authorize one Bluetooth Classic printer in Printer Settings. If several are authorized, remove the unused printer permissions in Chrome.');
                }
                if (!this.port.writable) await this.port.open({ baudRate: options.baudRate || this.baudRate });
                return true;
            }
            if (!WebSerialDriver.isSupported()) {
                throw new Error("Web Serial USB is only supported on Chrome or Edge desktop browsers.");
            }

            if (!this.port) {
                // Check if any paired ports exist
                const ports = await navigator.serial.getPorts();
                if (ports && ports.length > 0) {
                    this.port = ports[0];
                } else if (interactive) {
                    await this.requestPort();
                } else {
                    return false;
                }
            }

            if (!this.port) {
                throw new Error("No USB thermal printer connected or paired.");
            }

            if (!this.port.readable || !this.port.writable) {
                const baud = options.baudRate || this.baudRate;
                try {
                    await this.port.open({ baudRate: baud });
                } catch (e) {
                    if (e.name !== 'InvalidStateError') {
                        throw new Error("USB Thermal Printer is not responding or disconnected. Please check the cable and power. (" + (e.message || e) + ")");
                    }
                }
            }
            return true;
        }

        /**
         * Stream binary buffer to thermal printer
         * @param {Uint8Array} uint8Data 
         */
        print(uint8Data) {
            if (!this.bluetooth) return this.send(uint8Data);
            const send = () => this.send(uint8Data);
            // RMS and the print worker can run in separate tabs on the same terminal.
            if (navigator.locks?.request) return navigator.locks.request('dulon-bluetooth-classic-printer', send);
            const job = this.printQueue.then(send);
            this.printQueue = job.catch(() => {});
            return job;
        }

        async send(uint8Data) {
            try {
                await this.connect();
                this.writer = this.port.writable.getWriter();
                await this.writer.write(uint8Data);
                this.writer.releaseLock();
                this.writer = null;
                return { success: true, message: "Printed successfully via Web Serial" };
            } catch (err) {
                if (this.writer) {
                    try { this.writer.releaseLock(); } catch (e) {}
                    this.writer = null;
                }
                throw err;
            } finally {
                if (this.bluetooth && this.port?.writable) {
                    try { await this.port.close(); }
                    catch (err) { console.warn('[WebSerialDriver] Could not close Bluetooth Classic port:', err); }
                }
            }
        }

        /**
         * Disconnect and close port
         */
        async disconnect() {
            if (this.writer) {
                try { this.writer.releaseLock(); } catch (e) {}
                this.writer = null;
            }
            if (this.port) {
                try { await this.port.close(); } catch (e) {}
                this.port = null;
            }
        }
    }

    global.WebSerialDriver = WebSerialDriver;
})(typeof window !== 'undefined' ? window : this);
