/**
 * BharatERP / DulonERP — Web Bluetooth Direct Thermal Printer Driver
 * Communicates directly with Bluetooth (58mm / 80mm) thermal receipt printers via Chromium Web Bluetooth API.
 * Works natively in Google Chrome (Android, Windows, macOS) with ZERO 3rd-party apps required.
 */
(function (global) {
    'use strict';

    // Standard & Manufacturer BLE Service UUIDs used by thermal POS printers
    const KNOWN_SERVICES = [
        '000018f0-0000-1000-8000-00805f9b34fb', // Standard ESC/POS Service
        '0000ffe0-0000-1000-8000-00805f9b34fb', // HM-10 / CC254x / Generic Serial UART
        '0000ff00-0000-1000-8000-00805f9b34fb', // Common Thermal POS Printer Service
        '0000fff0-0000-1000-8000-00805f9b34fb', // Generic POS Printer Service
        '0000ae30-0000-1000-8000-00805f9b34fb', // Micropos / Zijiang / POS58
        '0000ae00-0000-1000-8000-00805f9b34fb', // POS80 / ZJ-8250
        '49535343-fe7d-4ae5-8fa9-9fafd205e455', // ISSC Microchip Transparent UART
        'e7810a71-73ae-499d-8c15-faa9aef0c3f2', // Rongta / Xprinter ESC/POS
        '0000feea-0000-1000-8000-00805f9b34fb'  // Star / Seiko / Citizen BLE
    ];

    class WebBluetoothDriver {
        constructor() {
            this.device = null;
            this.server = null;
            this.characteristic = null;
            this.chunkSize = 100; // Safe BLE MTU write size
            this.chunkDelayMs = 20; // Throttle to prevent BLE buffer overflow
        }

        /**
         * Check if browser supports Web Bluetooth API
         */
        static isSupported() {
            return typeof navigator !== 'undefined' && 'bluetooth' in navigator;
        }

        /**
         * Check if a Bluetooth printer is already paired and permitted
         */
        static async hasPairedDevice() {
            if (!WebBluetoothDriver.isSupported()) return false;
            try {
                if (typeof navigator.bluetooth.getDevices === 'function') {
                    const devices = await navigator.bluetooth.getDevices();
                    return Array.isArray(devices) && devices.length > 0;
                }
                // Fallback: check if device name was saved previously in this browser
                return !!(typeof localStorage !== 'undefined' && localStorage.getItem('dulon_bluetooth_printer_name'));
            } catch (e) {
                return false;
            }
        }

        /**
         * Prompt user to pair a Bluetooth thermal printer via native browser picker
         */
        async requestDevice() {
            if (!WebBluetoothDriver.isSupported()) {
                throw new Error("Web Bluetooth is not supported in this browser. Please use Google Chrome on Android, Windows, or Mac.");
            }

            try {
                // Request any Bluetooth device, exposing all thermal printer services
                this.device = await navigator.bluetooth.requestDevice({
                    acceptAllDevices: true,
                    optionalServices: KNOWN_SERVICES
                });

                if (this.device) {
                    if (typeof localStorage !== 'undefined' && localStorage) {
                        localStorage.setItem('dulon_bluetooth_printer_name', this.device.name || 'Bluetooth Printer');
                    }
                    this.bindDeviceEvents();
                }

                return this.device;
            } catch (e) {
                if (e.name === 'NotFoundError') {
                    throw new Error("No Bluetooth printer selected in the device prompt.");
                }
                throw e;
            }
        }

        bindDeviceEvents() {
            if (!this.device) return;
            this.device.addEventListener('gattserverdisconnected', () => {
                console.log("[WebBluetoothDriver] Printer disconnected.");
                this.server = null;
                this.characteristic = null;
            });
        }

        /**
         * Find a writable GATT characteristic for streaming ESC/POS bytes
         */
        async findWritableCharacteristic(server) {
            // 1. Try known thermal printer service UUIDs first
            for (let i = 0; i < KNOWN_SERVICES.length; i++) {
                try {
                    const service = await server.getPrimaryService(KNOWN_SERVICES[i]);
                    if (service) {
                        const characteristics = await service.getCharacteristics();
                        for (let j = 0; j < characteristics.length; j++) {
                            const c = characteristics[j];
                            if (c.properties.write || c.properties.writeWithoutResponse) {
                                return c;
                            }
                        }
                    }
                } catch (err) {
                    // Service not implemented on this peripheral, try next
                }
            }

            // 2. Scan all advertised primary services if known services failed
            try {
                const services = await server.getPrimaryServices();
                for (let i = 0; i < services.length; i++) {
                    try {
                        const characteristics = await services[i].getCharacteristics();
                        for (let j = 0; j < characteristics.length; j++) {
                            const c = characteristics[j];
                            if (c.properties.write || c.properties.writeWithoutResponse) {
                                return c;
                            }
                        }
                    } catch (e) {}
                }
            } catch (err) {
                console.warn("[WebBluetoothDriver] Scan primary services error:", err);
            }

            return null;
        }

        /**
         * Automatically set paired Bluetooth device on document ready
         * without triggering user permission prompt
         */
        async autoConnect() {
            if (!WebBluetoothDriver.isSupported()) return { connected: false, reason: 'unsupported' };
            try {
                if (typeof navigator.bluetooth.getDevices === 'function') {
                    const devices = await navigator.bluetooth.getDevices();
                    if (devices && devices.length > 0) {
                        this.device = devices[0];
                        this.bindDeviceEvents();
                        const name = this.device.name || (typeof localStorage !== 'undefined' ? localStorage.getItem('dulon_bluetooth_printer_name') : '') || 'Bluetooth Printer';
                        console.log("[WebBluetoothDriver] Automatically paired default Bluetooth printer on ready: " + name);
                        return { connected: true, device: this.device, name: name };
                    }
                }
                const savedName = (typeof localStorage !== 'undefined') ? localStorage.getItem('dulon_bluetooth_printer_name') : null;
                if (savedName) {
                    return { connected: true, paired: true, name: savedName };
                }
                return { connected: false, reason: 'no_paired_devices' };
            } catch (err) {
                console.warn("[WebBluetoothDriver] autoConnect error:", err);
                return { connected: false, error: err };
            }
        }

        /**
         * Connect to Bluetooth printer GATT server
         * @param {boolean} interactive If true, prompts picker when no device is paired
         */
        async connect(interactive = true) {
            if (!WebBluetoothDriver.isSupported()) {
                throw new Error("Web Bluetooth API is not supported in this browser.");
            }

            if (!this.device) {
                // Check if browser has authorized devices
                if (typeof navigator.bluetooth.getDevices === 'function') {
                    const devices = await navigator.bluetooth.getDevices();
                    if (devices && devices.length > 0) {
                        this.device = devices[0];
                        this.bindDeviceEvents();
                    }
                }
                // If still no device and interactive mode, prompt user
                if (!this.device && interactive) {
                    await this.requestDevice();
                }
            }

            if (!this.device) {
                throw new Error("No Bluetooth printer connected or selected.");
            }

            // Connect GATT server if not connected
            if (!this.device.gatt.connected) {
                this.server = await this.device.gatt.connect();
            } else if (!this.server) {
                this.server = this.device.gatt;
            }

            // Locate writable characteristic
            if (!this.characteristic) {
                this.characteristic = await this.findWritableCharacteristic(this.server);
            }

            if (!this.characteristic) {
                throw new Error("Connected to '" + (this.device.name || 'Bluetooth Printer') + "', but could not find a writable printer characteristic.");
            }

            return true;
        }

        /**
         * Stream binary ESC/POS payload to Bluetooth thermal printer in safe BLE MTU chunks
         * @param {Uint8Array} uint8Data
         */
        async print(uint8Data) {
            await this.connect();

            try {
                const totalBytes = uint8Data.length;
                let offset = 0;

                while (offset < totalBytes) {
                    const end = Math.min(offset + this.chunkSize, totalBytes);
                    const chunk = uint8Data.slice(offset, end);

                    if (this.characteristic.properties.writeWithoutResponse && typeof this.characteristic.writeValueWithoutResponse === 'function') {
                        await this.characteristic.writeValueWithoutResponse(chunk);
                    } else if (typeof this.characteristic.writeValueWithResponse === 'function') {
                        await this.characteristic.writeValueWithResponse(chunk);
                    } else {
                        await this.characteristic.writeValue(chunk);
                    }

                    offset = end;
                    if (offset < totalBytes) {
                        await new Promise(resolve => setTimeout(resolve, this.chunkDelayMs));
                    }
                }

                return {
                    success: true,
                    method: 'WEB_BLUETOOTH',
                    message: "Printed successfully via Direct Bluetooth to " + (this.device.name || 'Printer')
                };
            } catch (err) {
                console.error("[WebBluetoothDriver] Print Error:", err);
                // Invalidate connection cache so subsequent attempt reconnects cleanly
                this.characteristic = null;
                throw err;
            }
        }

        async disconnect() {
            if (this.device && this.device.gatt && this.device.gatt.connected) {
                try {
                    this.device.gatt.disconnect();
                } catch (e) {}
            }
            this.server = null;
            this.characteristic = null;
        }
    }

    // Export to global scope
    global.WebBluetoothDriver = WebBluetoothDriver;

})(typeof window !== 'undefined' ? window : this);

