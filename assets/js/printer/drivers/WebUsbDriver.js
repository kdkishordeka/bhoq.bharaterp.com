/**
 * BharatERP / DulonERP — WebUSB Direct Thermal Printer Driver
 * Communicates directly with USB & USB-OTG thermal receipt printers via Chromium WebUSB API.
 * Works natively on Google Chrome (Android & PC) with ZERO 3rd-party apps required.
 */
(function (global) {
    'use strict';

    class WebUsbDriver {
        constructor() {
            this.device = null;
            this.endpointNumber = null;
            this.interfaceNumber = null;
            this.alternateSetting = 0;
            this.selectedInterface = null;
        }

        /**
         * Check if browser supports WebUSB API
         */
        static isSupported() {
            return typeof navigator !== 'undefined' && 'usb' in navigator;
        }

        /**
         * Check if any USB printer is already paired and authorized
         */
        static async hasPairedDevice() {
            if (!WebUsbDriver.isSupported()) return false;
            try {
                const devices = await navigator.usb.getDevices();
                return Array.isArray(devices) && devices.length > 0;
            } catch (e) {
                return false;
            }
        }

        /**
         * Prompt user to pair a USB / USB-OTG printer
         */
        async requestDevice() {
            if (!WebUsbDriver.isSupported()) {
                throw new Error("WebUSB API is not supported in this browser. Please use Google Chrome or Microsoft Edge.");
            }
            try {
                // Request any connected USB device (filters: [] permits any thermal printer brand)
                this.device = await navigator.usb.requestDevice({ filters: [] });
                if (this.device && typeof localStorage !== 'undefined') {
                    try {
                        localStorage.setItem('dulon_default_usb_printer', JSON.stringify({
                            name: this.device.productName || 'USB Thermal Printer',
                            vendorId: this.device.vendorId,
                            productId: this.device.productId,
                            savedAt: Date.now()
                        }));
                    } catch (e) {}
                }
                // Reset cached interface and endpoint bindings
                this.endpointNumber = null;
                this.interfaceNumber = null;
                this.alternateSetting = 0;
                this.selectedInterface = null;
                return this.device;
            } catch (e) {
                if (e.name === 'NotFoundError') {
                    throw new Error("No USB / OTG printer selected in the device prompt.");
                }
                throw e;
            }
        }

        /**
         * Automatically connect to previously paired USB / OTG printer silently on document ready
         * (Runs without user gesture prompt)
         */
        async autoConnect() {
            if (!WebUsbDriver.isSupported()) return { connected: false, reason: 'unsupported' };
            try {
                const devices = await navigator.usb.getDevices();
                if (!devices || devices.length === 0) {
                    return { connected: false, reason: 'no_paired_devices' };
                }
                if (this.device && this.device.opened && this.interfaceNumber !== null && this.endpointNumber !== null) {
                    return {
                        connected: true,
                        device: this.device,
                        name: this.device.productName || 'USB Thermal Printer'
                    };
                }
                this.device = devices[0];
                await this.connect(false);
                const name = this.device.productName || 'USB Thermal Printer';
                if (typeof localStorage !== 'undefined') {
                    try {
                        localStorage.setItem('dulon_default_usb_printer', JSON.stringify({
                            name: name,
                            vendorId: this.device.vendorId,
                            productId: this.device.productId,
                            savedAt: Date.now()
                        }));
                    } catch (e) {}
                }
                console.log("[WebUsbDriver] Automatically paired default USB printer on ready: " + name);
                return { connected: true, device: this.device, name: name };
            } catch (err) {
                console.warn("[WebUsbDriver] autoConnect failed:", err);
                return { connected: false, error: err };
            }
        }

        /**
         * Intelligent descriptor scanner:
         * Accurately finds the thermal printer interface and bulk OUT endpoint across all configurations & alternates.
         * Handles Class 7 (USB Printer standard) and Class 255 (Vendor Specific used by 90% of POS-58/POS-80 models).
         */
        findPrinterInterfaceAndEndpoint() {
            if (!this.device || !this.device.configuration) {
                return null;
            }

            const conf = this.device.configuration;
            if (!conf.interfaces || conf.interfaces.length === 0) {
                return null;
            }

            let candidate = null;
            let bestScore = -1;

            for (const iface of conf.interfaces) {
                // Examine all alternate settings for this interface
                const alternates = iface.alternates || (iface.alternate ? [iface.alternate] : []);

                for (const alt of alternates) {
                    if (!alt || !alt.endpoints || alt.endpoints.length === 0) {
                        continue;
                    }

                    for (const ep of alt.endpoints) {
                        if (ep.direction !== 'out') continue;

                        let score = 0;

                        // Endpoint type preference: bulk endpoint is standard for ESC/POS receipt data
                        if (ep.type === 'bulk') {
                            score += 50;
                        } else if (ep.type === 'interrupt') {
                            score += 20;
                        }

                        // USB Interface Class preference
                        if (alt.interfaceClass === 7) {
                            // Official USB-IF Printer Class (0x07)
                            score += 100;
                        } else if (alt.interfaceClass === 255) {
                            // Vendor-Specific Class (0xFF) - common on Xprinter, Rongta, Everycom, POS-58/80
                            score += 80;
                        } else if (alt.interfaceClass === 0) {
                            score += 30;
                        }

                        if (score > bestScore) {
                            bestScore = score;
                            candidate = {
                                interface: iface,
                                interfaceNumber: iface.interfaceNumber,
                                alternate: alt,
                                alternateSetting: (alt.alternateSetting !== undefined) ? alt.alternateSetting : 0,
                                endpoint: ep,
                                endpointNumber: ep.endpointNumber
                            };
                        }
                    }
                }
            }

            return candidate;
        }

        /**
         * Connect to paired USB printer and claim the printer interface
         * @param {boolean} interactive If true, prompts device picker when no device is paired
         */
        async connect(interactive = true) {
            if (!WebUsbDriver.isSupported()) {
                throw new Error("WebUSB API is not supported in this browser.");
            }

            if (!this.device) {
                const devices = await navigator.usb.getDevices();
                if (devices && devices.length > 0) {
                    this.device = devices[0];
                } else if (interactive) {
                    await this.requestDevice();
                } else {
                    return false;
                }
            }

            if (!this.device) {
                throw new Error("No USB / OTG thermal printer connected or selected.");
            }

            // 1. Open USB device session if closed
            if (!this.device.opened) {
                await this.device.open();
            }

            // 2. Ensure active configuration is selected
            if (this.device.configuration === null) {
                try {
                    await this.device.selectConfiguration(1);
                } catch (e) {
                    // If configuration 1 fails, try first available configuration
                    if (this.device.configurations && this.device.configurations.length > 0) {
                        try {
                            await this.device.selectConfiguration(this.device.configurations[0].configurationValue);
                        } catch (cfgErr) {
                            console.warn("[WebUsbDriver] selectConfiguration warning:", cfgErr);
                        }
                    }
                }
            }

            // 3. Locate printer interface and bulk OUT endpoint
            let match = this.findPrinterInterfaceAndEndpoint();
            if (!match) {
                // Try selecting configuration 1 explicitly if not already attempted
                try {
                    await this.device.selectConfiguration(1);
                    match = this.findPrinterInterfaceAndEndpoint();
                } catch (e) {}
            }

            if (!match) {
                throw new Error("Could not find a valid USB printer output endpoint on this device.");
            }

            this.selectedInterface = match.interface;
            this.interfaceNumber = match.interfaceNumber;
            this.alternateSetting = match.alternateSetting;
            this.endpointNumber = match.endpointNumber;

            // 4. Claim the interface (releasing stale claims first if needed)
            try {
                if (!this.selectedInterface.claimed) {
                    await this.device.claimInterface(this.interfaceNumber);
                }
            } catch (claimErr) {
                console.warn("[WebUsbDriver] Initial claimInterface failed, attempting release and re-claim:", claimErr);
                try {
                    await this.device.releaseInterface(this.interfaceNumber);
                    await this.device.claimInterface(this.interfaceNumber);
                } catch (reclaimErr) {
                    throw new Error("Failed to claim USB printer interface (" + this.interfaceNumber + "): " + (reclaimErr.message || reclaimErr));
                }
            }

            // 5. Select alternate interface if alternateSetting is specified
            if (this.alternateSetting !== undefined && this.alternateSetting !== null && this.alternateSetting !== 0) {
                try {
                    const currentAlt = this.selectedInterface.alternate ? this.selectedInterface.alternate.alternateSetting : null;
                    if (currentAlt !== this.alternateSetting) {
                        await this.device.selectAlternateInterface(this.interfaceNumber, this.alternateSetting);
                    }
                } catch (altErr) {
                    console.warn("[WebUsbDriver] selectAlternateInterface warning:", altErr);
                }
            }

            return true;
        }

        /**
         * Stream binary ESC/POS payload to USB / USB-OTG printer with chunking and auto-recovery
         * @param {Uint8Array} uint8Data
         */
        async print(uint8Data) {
            await this.connect();

            if (this.endpointNumber === null || this.interfaceNumber === null) {
                throw new Error("USB printer interface or endpoint not initialized.");
            }

            // USB Full-Speed / High-Speed bulk packet buffer
            const CHUNK_SIZE = 512;

            const sendPayload = async () => {
                if (uint8Data.length <= CHUNK_SIZE) {
                    const result = await this.device.transferOut(this.endpointNumber, uint8Data);
                    if (result && result.status === 'stall') {
                        try { await this.device.clearHalt('out', this.endpointNumber); } catch (e) {}
                        throw new Error("USB printer transfer stalled.");
                    }
                } else {
                    for (let offset = 0; offset < uint8Data.length; offset += CHUNK_SIZE) {
                        const chunk = uint8Data.subarray(offset, Math.min(offset + CHUNK_SIZE, uint8Data.length));
                        const result = await this.device.transferOut(this.endpointNumber, chunk);
                        if (result && result.status === 'stall') {
                            try { await this.device.clearHalt('out', this.endpointNumber); } catch (e) {}
                            throw new Error("USB printer transfer stalled at byte offset " + offset);
                        }
                    }
                }
            };

            try {
                await sendPayload();
                return { success: true, method: 'WEB_USB', message: "Printed successfully via Direct USB / OTG" };
            } catch (err) {
                console.warn("[WebUsbDriver] Transfer error, evaluating recovery:", err);

                // Self-healing recovery: if endpoint or claimed interface was reset, re-claim once and retry
                if (err && (err.name === 'NotFoundError' || err.name === 'InvalidStateError' || (err.message && err.message.includes('claimed')))) {
                    console.log("[WebUsbDriver] Self-healing: Re-claiming interface and retrying transferOut...");
                    try {
                        try {
                            if (this.interfaceNumber !== null) {
                                await this.device.releaseInterface(this.interfaceNumber);
                            }
                        } catch (e) {}

                        this.endpointNumber = null;
                        this.interfaceNumber = null;
                        this.selectedInterface = null;

                        await this.connect();
                        await sendPayload();
                        return { success: true, method: 'WEB_USB', message: "Printed successfully via Direct USB / OTG (Recovered)" };
                    } catch (recoveryErr) {
                        console.error("[WebUsbDriver] Recovery failed:", recoveryErr);
                        throw recoveryErr;
                    }
                }

                console.error("WebUSB Print Error:", err);
                throw err;
            }
        }

        /**
         * Disconnect and release USB interface cleanly
         */
        async disconnect() {
            if (this.device && this.device.opened) {
                try {
                    if (this.interfaceNumber !== null) {
                        await this.device.releaseInterface(this.interfaceNumber);
                    }
                    await this.device.close();
                } catch (e) {}
                this.device = null;
                this.endpointNumber = null;
                this.interfaceNumber = null;
                this.selectedInterface = null;
            }
        }
    }

    global.WebUsbDriver = WebUsbDriver;
})(typeof window !== 'undefined' ? window : this);
