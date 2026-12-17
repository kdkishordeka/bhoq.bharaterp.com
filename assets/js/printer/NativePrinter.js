/**
 * BharatERP / DulonERP — Native Printer Manager
 * Unified facade for native, silent, hardware printing on PC and Android.
 */
(function (global) {
    'use strict';

    class NativePrinterManager {
        constructor() {
            this.STORAGE_KEY = 'dulon_printer_config';
            this.DEFAULT_PRINTER_KEY = 'dulon_default_printer';
            this.config = this.loadConfig();

            // Lazy driver instances
            this.usbDriver = null;
            this.bluetoothDriver = null;
            this.bluetoothClassicDriver = null;
            this.serialDriver = null;
            this.networkDriver = null;
            this.localAgentDriver = null;
            this.companyLogo = null;

            // Default printer & Auto-connect state
            this.defaultPrinter = this.loadDefaultPrinter();
            this.isReady = false;
            this.connectionState = 'CHECKING';
            this.autoConnectPromise = null;

            this.setupHotplugListeners();
        }

        /**
         * Listen for USB cable connect and disconnect events (OTG / desktop hotplug)
         */
        setupHotplugListeners() {
            if (typeof navigator !== 'undefined' && 'usb' in navigator) {
                try {
                    navigator.usb.addEventListener('connect', (event) => {
                        console.log('[NativePrinter] USB device plugged in:', event.device);
                        this.initAutoConnect();
                    });
                    navigator.usb.addEventListener('disconnect', (event) => {
                        console.log('[NativePrinter] USB device unplugged:', event.device);
                        this.connectionState = 'DISCONNECTED';
                        this.isReady = false;
                        this._emitPrinterEvent('dulon:printer:disconnected', { device: event.device });
                    });
                } catch (e) {
                    console.warn('[NativePrinter] USB hotplug listener setup warning:', e);
                }
            }
        }

        /**
         * Device & Platform Detection
         * Accurately detects Android even when Chrome's "Desktop site" mode is enabled
         */
        isAndroid() {
            if (typeof navigator === 'undefined') return false;
            if (/Android/i.test(navigator.userAgent)) return true;
            if (navigator.userAgentData && navigator.userAgentData.platform === 'Android') return true;
            if (navigator.platform && /Linux arm|Linux aarch64/i.test(navigator.platform) && (navigator.maxTouchPoints && navigator.maxTouchPoints > 1)) return true;
            return false;
        }

        isWindows() {
            return typeof navigator !== 'undefined' && /Windows/i.test(navigator.userAgent);
        }

        getAndroidBridge() {
            const bridge = global.AndroidPrinter;
            return bridge && typeof bridge.printRaw === 'function' ? bridge : null;
        }

        isPC() {
            return !this.isAndroid() && typeof navigator !== 'undefined' && !/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
        }

        isChromium() {
            return (
                typeof navigator !== 'undefined' && (
                    ('serial' in navigator) ||
                    ('usb' in navigator) ||
                    ('bluetooth' in navigator) ||
                    ((window.chrome || (window.navigator && window.navigator.userAgent.indexOf("Edg") > -1)) &&
                     !/Edge\/12\./.test(navigator.userAgent))
                )
            );
        }

        /**
         * Load Terminal Configuration from localStorage
         */
        loadConfig() {
            const defaults = {
                interface: 'auto',
                connectionType: 'AUTO',
                paperWidth: '80mm',
                paperWidthMm: 80,
                copies: 1,
                cutPaper: true,
                autoCut: true,
                printUpiQr: true,
                autoPrint: true,
                upiVpa: '',
                networkIp: '',
                networkPort: 9100,
                localAgentUrl: 'http://127.0.0.1:8182',
                localAgentWsUrl: 'ws://127.0.0.1:8182',
                windowsPrinterName: ''
            };

            try {
                if (typeof localStorage !== 'undefined' && localStorage) {
                    const stored = localStorage.getItem(this.STORAGE_KEY);
                    if (stored) {
                        const parsed = JSON.parse(stored);
                        return this.normalizeConfig(Object.assign({}, defaults, parsed));
                    }
                }
            } catch (e) {
                console.warn("Could not read printer config from localStorage", e);
            }
            return defaults;
        }

        /**
         * Normalize and synchronize config property aliases
         */
        normalizeConfig(cfg) {
            const res = Object.assign({}, cfg);

            // Normalize interface / connectionType
            if (res.interface) {
                res.interface = String(res.interface).toLowerCase();
                const mapToConn = {
                    'auto': 'AUTO',
                    'usb': 'USB_DIRECT',
                    'otg': 'USB_DIRECT',
                    'usb_otg': 'USB_DIRECT',
                    'usb_serial': 'USB_DIRECT',
                    'web_usb': 'USB_DIRECT',
                    'web_serial': 'USB_DIRECT',
                    'bluetooth': 'BLUETOOTH_DIRECT',
                    'bt': 'BLUETOOTH_DIRECT',
                    'web_bluetooth': 'BLUETOOTH_DIRECT',
                    'bluetooth_classic': 'BLUETOOTH_CLASSIC',
                    'browser': 'BROWSER_HTML',
                    'network': 'NETWORK_IP',
                    'network_ip': 'NETWORK_IP',
                    'local_agent': 'LOCAL_AGENT',
                    'windows_agent': 'LOCAL_AGENT',
                    'windows_spooler': 'LOCAL_AGENT',
                    // Legacy migration
                    'android_intent': 'AUTO'
                };
                res.connectionType = mapToConn[res.interface] || 'AUTO';
            } else if (res.connectionType) {
                const mapToIf = {
                    'AUTO': 'auto',
                    'USB_DIRECT': 'usb',
                    'WEB_USB': 'usb',
                    'WEB_SERIAL': 'usb',
                    'BLUETOOTH_DIRECT': 'bluetooth',
                    'WEB_BLUETOOTH': 'bluetooth',
                    'BLUETOOTH_CLASSIC': 'bluetooth_classic',
                    'BROWSER_HTML': 'browser',
                    'NETWORK_IP': 'network',
                    'LOCAL_AGENT': 'local_agent',
                    // Legacy migration
                    'ANDROID_INTENT': 'auto'
                };
                res.interface = mapToIf[res.connectionType] || 'auto';
            }

            // Normalize paper width
            const pStr = String(res.paperWidth || '80');
            const pNum = parseInt(pStr.replace(/[^0-9]/g, ''), 10) || 80;
            res.paperWidthMm = (pNum === 58) ? 58 : 80;
            res.paperWidth = res.paperWidthMm + 'mm';

            // Synchronize boolean flags
            if (res.cutPaper !== undefined) res.autoCut = !!res.cutPaper;
            else if (res.autoCut !== undefined) res.cutPaper = !!res.autoCut;
            else { res.cutPaper = true; res.autoCut = true; }

            // Cash drawer support has been retired. Remove legacy local settings
            // so old terminals cannot send an ESC p drawer pulse.
            delete res.openCashDrawer;
            delete res.drawerKick;

            res.printUpiQr = (res.printUpiQr !== false);
            res.autoPrint = (res.autoPrint !== false);
            res.copies = Math.min(5, Math.max(1, parseInt(res.copies, 10) || 1));
            res.networkPort = parseInt(res.networkPort, 10) || 9100;
            res.networkIp = String(res.networkIp || '').trim();
            res.localAgentUrl = String(res.localAgentUrl || 'http://127.0.0.1:8182').trim().replace(/\/$/, '');
            res.localAgentWsUrl = String(res.localAgentWsUrl || res.localAgentUrl.replace(/^http/i, 'ws')).trim().replace(/\/$/, '');
            res.windowsPrinterName = String(res.windowsPrinterName || '').trim();

            return res;
        }

        /**
         * Get Terminal Settings
         */
        getSettings() {
            return Object.assign({}, this.config);
        }

        getConfig() {
            return this.getSettings();
        }

        /**
         * Save Terminal Configuration to localStorage
         */
        saveSettings(newSettings) {
            this.config = this.normalizeConfig(Object.assign({}, this.config, newSettings));
            try {
                if (typeof localStorage !== 'undefined' && localStorage) {
                    localStorage.setItem(this.STORAGE_KEY, JSON.stringify(this.config));
                }
            } catch (e) {
                console.warn("Could not write printer config to localStorage", e);
            }
            return this.getSettings();
        }

        saveConfig(newConfig) {
            return this.saveSettings(newConfig);
        }

        /**
         * Load Default Printer Profile from localStorage
         */
        loadDefaultPrinter() {
            try {
                if (typeof localStorage !== 'undefined' && localStorage) {
                    const stored = localStorage.getItem(this.DEFAULT_PRINTER_KEY);
                    if (stored) {
                        return JSON.parse(stored);
                    }
                }
            } catch (e) {
                console.warn("[NativePrinter] Error loading default printer from localStorage", e);
            }
            return null;
        }

        /**
         * Persist Default Printer Profile to localStorage
         */
        saveDefaultPrinter(type, details = {}) {
            try {
                const data = Object.assign({
                    type: type,
                    name: details.name || (type + ' Thermal Printer'),
                    savedAt: Date.now()
                }, details);
                this.defaultPrinter = data;
                if (typeof localStorage !== 'undefined' && localStorage) {
                    localStorage.setItem(this.DEFAULT_PRINTER_KEY, JSON.stringify(data));
                }
                return data;
            } catch (e) {
                console.warn("[NativePrinter] Error saving default printer to localStorage", e);
                return null;
            }
        }

        /**
         * Designate and persist the Default Printer
         */
        setDefaultPrinter(type, details = {}) {
            const data = this.saveDefaultPrinter(type, details);
            this._emitPrinterEvent('dulon:printer:default_changed', data);
            return data;
        }

        /**
         * Get the current Default Printer profile
         */
        getDefaultPrinter() {
            if (!this.defaultPrinter) {
                this.defaultPrinter = this.loadDefaultPrinter();
            }
            return this.defaultPrinter;
        }

        /**
         * Emit Custom DOM Events safely across window
         */
        _emitPrinterEvent(eventName, detail) {
            if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function') {
                try {
                    window.dispatchEvent(new CustomEvent(eventName, { detail: detail }));
                } catch (e) {
                    console.warn('[NativePrinter] CustomEvent dispatch error:', e);
                }
            }
        }

        /**
         * Automatic silent hardware pairing on document ready / load
         * Warms up USB, Bluetooth, or Serial connections without showing any user popups.
         * Emits 'dulon:printer:ready' or 'dulon:printer:disconnected'.
         */
        async initAutoConnect() {
            if (this.autoConnectPromise) {
                return this.autoConnectPromise;
            }

            this.autoConnectPromise = (async () => {
                this.connectionState = 'CHECKING';
                const iface = (this.config.interface || 'auto').toLowerCase();

                // 1. Standard Browser Dialog Mode
                if (iface === 'browser') {
                    this.connectionState = 'BROWSER';
                    this.isReady = true;
                    const res = { connected: true, type: 'BROWSER', name: 'Browser Print Dialog', message: 'Standard browser print dialog active' };
                    this._emitPrinterEvent('dulon:printer:ready', res);
                    return res;
                }

                // 2. Network IP Mode
                if (iface === 'network' || iface === 'network_ip') {
                    const ip = this.config.networkIp;
                    const port = this.config.networkPort || 9100;
                    if (ip) {
                        this.connectionState = 'CONNECTED';
                        this.isReady = true;
                        const res = { connected: true, type: 'NETWORK_IP', name: `Network Printer (${ip}:${port})`, ip: ip, port: port };
                        this._emitPrinterEvent('dulon:printer:ready', res);
                        return res;
                    }
                    this.connectionState = 'DISCONNECTED';
                    this.isReady = false;
                    const res = { connected: false, type: 'NETWORK_IP', message: 'No IP address configured' };
                    this._emitPrinterEvent('dulon:printer:disconnected', res);
                    return res;
                }

                // Windows installed-printer / spooler mode via the localhost agent.
                if (iface === 'local_agent' || iface === 'windows_agent' || iface === 'windows_spooler') {
                    let agent;
                    try {
                        agent = this.getLocalAgentDriver();
                    } catch (e) {
                        this.connectionState = 'DISCONNECTED';
                        this.isReady = false;
                        const res = {
                            connected: false,
                            type: 'LOCAL_AGENT',
                            code: 'LOCAL_AGENT_DRIVER_UNAVAILABLE',
                            message: 'Windows silent print agent driver is not loaded'
                        };
                        console.warn('[NativePrinter] Local agent driver is unavailable:', e);
                        this._emitPrinterEvent('dulon:printer:disconnected', res);
                        return res;
                    }
                    const running = await agent.isAgentRunning();
                    if (running) {
                        this.connectionState = 'CONNECTED';
                        this.isReady = true;
                        const res = {
                            connected: true,
                            type: 'LOCAL_AGENT',
                            name: this.config.windowsPrinterName || 'Windows Default Printer',
                            message: 'Windows silent print agent is running'
                        };
                        this.setDefaultPrinter('LOCAL_AGENT', res);
                        this._emitPrinterEvent('dulon:printer:ready', res);
                        return res;
                    }
                    this.connectionState = 'DISCONNECTED';
                    this.isReady = false;
                    const res = { connected: false, type: 'LOCAL_AGENT', message: 'Windows silent print agent is not running' };
                    this._emitPrinterEvent('dulon:printer:disconnected', res);
                    return res;
                }

                // 3. USB / OTG / WebUSB Mode
                if (iface === 'usb' || iface === 'otg' || iface === 'usb_serial' || iface === 'web_usb') {
                    // Try WebUSB
                    if (typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                        try {
                            const usbRes = await this.getUsbDriver().autoConnect();
                            if (usbRes && usbRes.connected) {
                                this.connectionState = 'CONNECTED';
                                this.isReady = true;
                                const res = { connected: true, type: 'WEB_USB', name: usbRes.name || 'USB Thermal Printer', device: usbRes.device };
                                this.setDefaultPrinter('WEB_USB', res);
                                this._emitPrinterEvent('dulon:printer:ready', res);
                                return res;
                            }
                        } catch (e) {
                            console.warn('[NativePrinter] WebUSB autoConnect error:', e);
                        }
                    }
                    // Try WebSerial (Desktop Chrome/Edge)
                    if (typeof window !== 'undefined' && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                        try {
                            const serRes = await this.getSerialDriver().autoConnect();
                            if (serRes && serRes.connected) {
                                this.connectionState = 'CONNECTED';
                                this.isReady = true;
                                const res = { connected: true, type: 'WEB_SERIAL', name: serRes.name || 'USB Serial Printer', port: serRes.port };
                                this.setDefaultPrinter('WEB_SERIAL', res);
                                this._emitPrinterEvent('dulon:printer:ready', res);
                                return res;
                            }
                        } catch (e) {
                            console.warn('[NativePrinter] WebSerial autoConnect error:', e);
                        }
                    }

                    this.connectionState = 'DISCONNECTED';
                    this.isReady = false;
                    const res = { connected: false, type: 'USB', message: 'No USB printer paired' };
                    this._emitPrinterEvent('dulon:printer:disconnected', res);
                    return res;
                }

                // 4. Bluetooth Mode
                if (iface === 'bluetooth' || iface === 'bt' || iface === 'web_bluetooth') {
                    if (typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                        try {
                            const btRes = await this.getBluetoothDriver().autoConnect();
                            if (btRes && btRes.connected) {
                                this.connectionState = 'CONNECTED';
                                this.isReady = true;
                                const res = { connected: true, type: 'WEB_BLUETOOTH', name: btRes.name || 'Bluetooth Thermal Printer', device: btRes.device };
                                this.setDefaultPrinter('WEB_BLUETOOTH', res);
                                this._emitPrinterEvent('dulon:printer:ready', res);
                                return res;
                            }
                        } catch (e) {
                            console.warn('[NativePrinter] WebBluetooth autoConnect error:', e);
                        }
                    }
                    this.connectionState = 'DISCONNECTED';
                    this.isReady = false;
                    const res = { connected: false, type: 'BLUETOOTH', message: 'No Bluetooth printer paired' };
                    this._emitPrinterEvent('dulon:printer:disconnected', res);
                    return res;
                }

                if (iface === 'bluetooth_classic') {
                    const res = await this.checkBluetoothClassicConnection();
                    this.isReady = res.connected;
                    this.connectionState = res.connected ? 'CONNECTED' : 'DISCONNECTED';
                    this._emitPrinterEvent(res.connected ? 'dulon:printer:ready' : 'dulon:printer:disconnected', res);
                    return res;
                }

                // 5. AUTO Mode: Prefer the host app bridge when running inside the Android POS app.
                if (this.getAndroidBridge()) {
                    this.connectionState = 'CONNECTED';
                    this.isReady = true;
                    const res = { connected: true, type: 'ANDROID_NATIVE', name: 'Android POS printer' };
                    this._emitPrinterEvent('dulon:printer:ready', res);
                    return res;
                }

                const saved = this.getDefaultPrinter();
                if (saved && saved.type) {
                    if ((saved.type === 'WEB_USB' || saved.type === 'USB') && typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                        try {
                            const usbRes = await this.getUsbDriver().autoConnect();
                            if (usbRes && usbRes.connected) {
                                this.connectionState = 'CONNECTED';
                                this.isReady = true;
                                const res = { connected: true, type: 'WEB_USB', name: usbRes.name || saved.name, device: usbRes.device };
                                this._emitPrinterEvent('dulon:printer:ready', res);
                                return res;
                            }
                        } catch (e) {}
                    }
                    if ((saved.type === 'WEB_BLUETOOTH' || saved.type === 'BLUETOOTH') && typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                        try {
                            const btRes = await this.getBluetoothDriver().autoConnect();
                            if (btRes && btRes.connected) {
                                this.connectionState = 'CONNECTED';
                                this.isReady = true;
                                const res = { connected: true, type: 'WEB_BLUETOOTH', name: btRes.name || saved.name, device: btRes.device };
                                this._emitPrinterEvent('dulon:printer:ready', res);
                                return res;
                            }
                        } catch (e) {}
                    }
                }

                // General auto scan
                // Check WebUSB
                if (typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                    try {
                        const usbRes = await this.getUsbDriver().autoConnect();
                        if (usbRes && usbRes.connected) {
                            this.connectionState = 'CONNECTED';
                            this.isReady = true;
                            const res = { connected: true, type: 'WEB_USB', name: usbRes.name, device: usbRes.device };
                            this.setDefaultPrinter('WEB_USB', res);
                            this._emitPrinterEvent('dulon:printer:ready', res);
                            return res;
                        }
                    } catch (e) {}
                }

                // Check Web Bluetooth
                if (typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                    try {
                        const btRes = await this.getBluetoothDriver().autoConnect();
                        if (btRes && btRes.connected) {
                            this.connectionState = 'CONNECTED';
                            this.isReady = true;
                            const res = { connected: true, type: 'WEB_BLUETOOTH', name: btRes.name, device: btRes.device };
                            this.setDefaultPrinter('WEB_BLUETOOTH', res);
                            this._emitPrinterEvent('dulon:printer:ready', res);
                            return res;
                        }
                    } catch (e) {}
                }

                // Check Web Serial (PC)
                if (typeof window !== 'undefined' && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                    try {
                        const serRes = await this.getSerialDriver().autoConnect();
                        if (serRes && serRes.connected) {
                            this.connectionState = 'CONNECTED';
                            this.isReady = true;
                            const res = { connected: true, type: 'WEB_SERIAL', name: serRes.name, port: serRes.port };
                            this.setDefaultPrinter('WEB_SERIAL', res);
                            this._emitPrinterEvent('dulon:printer:ready', res);
                            return res;
                        }
                    } catch (e) {}
                }

                this.connectionState = 'DISCONNECTED';
                this.isReady = false;
                const res = { connected: false, type: 'NONE', message: 'No paired thermal printer found' };
                this._emitPrinterEvent('dulon:printer:disconnected', res);
                return res;
            })().finally(() => {
                this.autoConnectPromise = null;
            });

            return this.autoConnectPromise;
        }

        /**
         * Hardware Driver Accessors (Zero 3rd party apps needed)
         */
        getUsbDriver() {
            if (!this.usbDriver) {
                const Driver = (global && global.WebUsbDriver) || (typeof window !== 'undefined' ? window.WebUsbDriver : null);
                if (!Driver) {
                    throw new Error("WebUsbDriver engine is not loaded.");
                }
                this.usbDriver = new Driver();
            }
            return this.usbDriver;
        }

        getBluetoothDriver() {
            if (!this.bluetoothDriver) {
                const Driver = (global && global.WebBluetoothDriver) || (typeof window !== 'undefined' ? window.WebBluetoothDriver : null);
                if (!Driver) {
                    throw new Error("WebBluetoothDriver engine is not loaded.");
                }
                this.bluetoothDriver = new Driver();
            }
            return this.bluetoothDriver;
        }

        getSerialDriver() {
            if (!this.serialDriver) {
                const Driver = (global && global.WebSerialDriver) || (typeof window !== 'undefined' ? window.WebSerialDriver : null);
                if (!Driver) {
                    throw new Error("WebSerialDriver engine is not loaded.");
                }
                this.serialDriver = new Driver();
            }
            return this.serialDriver;
        }

        getBluetoothClassicDriver() {
            const Driver = global.WebSerialDriver;
            if (!Driver?.supportsBluetoothClassic?.()) return null;
            if (!this.bluetoothClassicDriver) this.bluetoothClassicDriver = new Driver({ bluetooth: true });
            return this.bluetoothClassicDriver;
        }

        getNetworkDriver() {
            if (!this.networkDriver) {
                const Driver = (global && global.NetworkSocketDriver) || (typeof window !== 'undefined' ? window.NetworkSocketDriver : null);
                this.networkDriver = Driver ? new Driver() : null;
            }
            return this.networkDriver;
        }

        getLocalAgentDriver() {
            const Driver = (global && global.LocalAgentDriver) || (typeof window !== 'undefined' ? window.LocalAgentDriver : null);
            if (!Driver) {
                throw new Error("LocalAgentDriver engine is not loaded.");
            }
            if (!this.localAgentDriver || this.localAgentDriver.httpUrl !== this.config.localAgentUrl || this.localAgentDriver.wsUrl !== this.config.localAgentWsUrl) {
                this.localAgentDriver = new Driver(this.config.localAgentUrl, { wsUrl: this.config.localAgentWsUrl });
            }
            return this.localAgentDriver;
        }

        getBuilder(width = 80) {
            const Cls = (global && global.EscPosBuilder) || (typeof window !== 'undefined' ? window.EscPosBuilder : null);
            if (!Cls) {
                throw new Error("EscPosBuilder engine is not loaded.");
            }
            return new Cls(width);
        }

        isBuilder(obj) {
            const Cls = (global && global.EscPosBuilder) || (typeof window !== 'undefined' ? window.EscPosBuilder : null);
            return Cls ? (obj instanceof Cls) : false;
        }

        get drivers() {
            return {
                usb: (typeof window !== 'undefined' && window.WebUsbDriver) ? this.getUsbDriver() : null,
                bluetooth: (typeof window !== 'undefined' && window.WebBluetoothDriver) ? this.getBluetoothDriver() : null,
                serial: (typeof window !== 'undefined' && window.WebSerialDriver) ? this.getSerialDriver() : null,
                network: this.getNetworkDriver(),
                localAgent: (typeof window !== 'undefined' && window.LocalAgentDriver) ? this.getLocalAgentDriver() : null
            };
        }

        /**
         * Synchronous connection type check
         */
        resolveConnectionType(interfaceName) {
            const iface = String(interfaceName || this.config.interface || 'auto').toLowerCase();
            if (iface === 'browser') return 'BROWSER_HTML';
            if (iface === 'usb' || iface === 'otg' || iface === 'usb_serial' || iface === 'web_usb') return 'USB_DIRECT';
            if (iface === 'bluetooth' || iface === 'bt' || iface === 'web_bluetooth') return 'BLUETOOTH_DIRECT';
            if (iface === 'bluetooth_classic') return 'BLUETOOTH_CLASSIC';
            if (iface === 'network' || iface === 'network_ip') return 'NETWORK_IP';
            if (iface === 'local_agent' || iface === 'windows_agent' || iface === 'windows_spooler') return 'LOCAL_AGENT';
            return 'AUTO';
        }

        /**
         * Asynchronous smart connection resolution
         * Auto detects paired Bluetooth or USB printers before attempting fallback
         */
        async resolveEffectiveConnectionType(interfaceName) {
            const type = this.resolveConnectionType(interfaceName);
            if (type !== 'AUTO') return type;

            if (this.getAndroidBridge()) return 'ANDROID_NATIVE';

            // AUTO mode:
            // 1. Check if Bluetooth printer was paired
            if (typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                const hasBt = await window.WebBluetoothDriver.hasPairedDevice();
                if (hasBt) return 'BLUETOOTH_DIRECT';
            }

            // 2. Check if WebUSB printer was paired
            if (typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                const hasUsb = await window.WebUsbDriver.hasPairedDevice();
                if (hasUsb) return 'USB_DIRECT';
            }

            // 3. Check if WebSerial port was paired (desktop Chrome / Edge)
            if (typeof window !== 'undefined' && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                const hasPort = await window.WebSerialDriver.hasPairedPort();
                if (hasPort) return 'USB_DIRECT';
            }

            return 'BROWSER_HTML';
        }

        /**
         * Check if terminal is configured for native hardware printing (not standard browser dialog)
         */
        isConfiguredForHardware() {
            const iface = (this.config.interface || 'auto').toLowerCase();
            return iface !== 'browser';
        }

        /**
         * Escape HTML entities to prevent XSS in alert popups
         */
        escapeHtml(text) {
            if (!text) return '';
            return String(text).replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        /**
         * Prompt browser for a USB / USB-OTG printer device (WebUSB / WebSerial)
         */
        async requestUsbDevice() {
            if (typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                const usb = this.getUsbDriver();
                const dev = await usb.requestDevice();
                if (dev) {
                    const name = dev.productName || 'USB Thermal Printer';
                    this.setDefaultPrinter('WEB_USB', {
                        name: name,
                        vendorId: dev.vendorId,
                        productId: dev.productId
                    });
                    try { await this.initAutoConnect(); } catch (e) {}
                }
                return dev;
            }
            if (typeof window !== 'undefined' && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                const serial = this.getSerialDriver();
                const info = await serial.requestPort();
                this.setDefaultPrinter('WEB_SERIAL', {
                    name: 'USB Serial Printer',
                    info: info
                });
                try { await this.initAutoConnect(); } catch (e) {}
                return info;
            }
            throw new Error("Direct USB / OTG printing is not supported in this browser. Please use Google Chrome or Microsoft Edge.");
        }

        /**
         * Prompt browser for a Bluetooth thermal printer device (Web Bluetooth)
         */
        async requestBluetoothDevice() {
            if (typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                const bt = this.getBluetoothDriver();
                const dev = await bt.requestDevice();
                if (dev) {
                    const name = dev.name || 'Bluetooth Thermal Printer';
                    this.setDefaultPrinter('WEB_BLUETOOTH', {
                        name: name,
                        id: dev.id
                    });
                    try { await this.initAutoConnect(); } catch (e) {}
                }
                return dev;
            }
            throw new Error("Web Bluetooth printing is not supported in this browser. Please use Google Chrome on Android, Windows, or Mac.");
        }

        async requestBluetoothClassicDevice() {
            const driver = this.getBluetoothClassicDriver();
            if (!driver) throw new Error('Open Printer Settings in a current version of Chrome for Bluetooth Classic printing.');
            const info = await driver.requestPort();
            this.setDefaultPrinter('BLUETOOTH_CLASSIC', { name: 'Bluetooth Classic Printer', info: info });
        }

        async checkBluetoothClassicConnection() {
            const type = 'BLUETOOTH_CLASSIC';
            const driver = this.getBluetoothClassicDriver();
            if (!driver) return { connected: false, type: type, message: 'This browser does not expose Bluetooth Classic printing. Open Printer Settings in a current version of Chrome.' };
            try {
                const result = await driver.autoConnect();
                return Object.assign(result, { type: type, message: result.connected
                    ? 'Bluetooth Classic printer authorized. Use Test Print Slip to verify it.'
                    : 'Connect one printer in Chrome using the Connect Classic Printer button.' });
            } catch (error) {
                return { connected: false, type: type, message: error.message };
            }
        }

        /**
         * Check connection health for active terminal interface
         * @returns {Promise<{connected: boolean, type: string, message: string}>}
         */
        async checkConnection() {
            const iface = (this.config.interface || 'auto').toLowerCase();
            if (iface === 'browser') {
                return { connected: true, type: 'BROWSER', message: "Standard browser print dialog is active (no hardware needed)." };
            }

            if (iface === 'bluetooth_classic') return this.checkBluetoothClassicConnection();

            if (iface === 'bluetooth' || iface === 'bt') {
                if (!window.WebBluetoothDriver || !window.WebBluetoothDriver.isSupported()) {
                    return { connected: false, type: 'BLUETOOTH', message: "Web Bluetooth is not supported in this browser. Please use Google Chrome." };
                }
                const hasBt = await window.WebBluetoothDriver.hasPairedDevice();
                return {
                    connected: hasBt,
                    type: 'BLUETOOTH',
                    message: hasBt ? "Bluetooth thermal printer is paired and ready." : "No Bluetooth printer paired. Click 'Connect Bluetooth Printer' to authorize."
                };
            }

            if (iface === 'usb' || iface === 'otg' || iface === 'usb_serial') {
                let hasUsb = false;
                if (window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                    hasUsb = await window.WebUsbDriver.hasPairedDevice();
                }
                if (!hasUsb && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                    hasUsb = await window.WebSerialDriver.hasPairedPort();
                }
                return {
                    connected: hasUsb,
                    type: 'USB',
                    message: hasUsb ? "USB / OTG thermal printer is connected and ready." : "No USB / OTG printer paired. Click 'Connect USB / OTG Printer' to authorize."
                };
            }

            if (iface === 'network' || iface === 'network_ip') {
                const ip = this.config.networkIp;
                const port = this.config.networkPort || 9100;
                if (!ip) {
                    return { connected: false, type: 'NETWORK_IP', message: "No printer IP address configured in settings." };
                }
                const network = this.getNetworkDriver();
                if (network && typeof network.testConnection === 'function') {
                    return await network.testConnection(ip, port);
                }
                return { connected: true, type: 'NETWORK_IP', message: `Network printer configured: ${ip}:${port}` };
            }

            if (iface === 'local_agent' || iface === 'windows_agent' || iface === 'windows_spooler') {
                const running = await this.getLocalAgentDriver().isAgentRunning();
                return {
                    connected: running,
                    type: 'LOCAL_AGENT',
                    message: running
                        ? `Windows silent printing is ready${this.config.windowsPrinterName ? ' for ' + this.config.windowsPrinterName : ' using the Windows default printer'}.`
                        : 'Dulon Windows Print Agent is not running on this PC.'
                };
            }

            // AUTO mode
            if (this.getAndroidBridge()) {
                return { connected: true, type: 'ANDROID_NATIVE', message: 'Android POS print bridge is available.' };
            }
            if (window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported() && (await window.WebBluetoothDriver.hasPairedDevice())) {
                return { connected: true, type: 'BLUETOOTH', message: "Bluetooth thermal printer connected (Auto)." };
            }
            if (window.WebUsbDriver && window.WebUsbDriver.isSupported() && (await window.WebUsbDriver.hasPairedDevice())) {
                return { connected: true, type: 'USB', message: "USB / OTG thermal printer connected (Auto)." };
            }
            if (window.WebSerialDriver && window.WebSerialDriver.isSupported() && (await window.WebSerialDriver.hasPairedPort())) {
                return { connected: true, type: 'USB_SERIAL', message: "USB Serial printer connected (Auto)." };
            }

            return { connected: false, type: 'NONE', message: "No native USB or Bluetooth printer paired yet." };
        }

        /**
         * Visual alert popup and toast when native printer is not connected
         * @param {Error|string} err 
         * @param {Object} options 
         */
        showPrinterNotConnectedAlert(err, options = {}) {
            // Anti-spam debounce (no duplicate alerts within 2 seconds)
            const now = Date.now();
            if (this._lastAlertTime && (now - this._lastAlertTime < 2000)) {
                return;
            }
            this._lastAlertTime = now;

            const iface = (this.config.interface || 'auto').toUpperCase();
            let rawMsg = '';
            let isCancel = false;

            if (err instanceof Error) {
                rawMsg = err.message || '';
                isCancel = err.name === 'NotFoundError' || rawMsg.includes('No USB') || rawMsg.includes('No Bluetooth') || rawMsg.includes('cancelled');
            } else if (typeof err === 'string') {
                rawMsg = err;
            } else if (err && typeof err === 'object') {
                rawMsg = err.message || err.error || JSON.stringify(err);
            }

            if (isCancel) {
                if (typeof toastr !== 'undefined') {
                    toastr.info("Printer device selection was cancelled.", "Printer");
                }
                return;
            }

            const title = options.title || "Thermal Printer Not Connected";
            let friendlyMsg = "Native thermal printer is not connected or offline.";
            let hintMsg = "Please verify your printer is powered ON and paired with your browser.";
            let actionType = 'NONE';

            if (iface === 'USB' || iface === 'USB_DIRECT' || iface === 'OTG') {
                friendlyMsg = "USB / OTG Thermal Printer is not connected or not paired.";
                hintMsg = "Please plug in the USB / OTG cable, power ON the printer, and click 'Connect USB / OTG' below to authorize.";
                actionType = 'USB';
            } else if (iface === 'BLUETOOTH' || iface === 'BLUETOOTH_DIRECT' || iface === 'BT') {
                friendlyMsg = "Bluetooth Thermal Printer is not paired or out of range.";
                hintMsg = "Please turn ON printer Bluetooth, make sure it is ready, and click 'Connect Bluetooth' below to pair.";
                actionType = 'BLUETOOTH';
            } else if (iface === 'BLUETOOTH_CLASSIC') {
                friendlyMsg = 'Bluetooth Classic printer is unavailable.';
                hintMsg = 'Turn on your paired printer and use Connect Classic Printer in Printer Settings.';
            } else if (iface === 'AUTO' && this.getAndroidBridge()) {
                friendlyMsg = "The Android POS app could not send the print job.";
                hintMsg = "Check the printer connection in the Android POS app.";
            } else if (iface === 'AUTO') {
                friendlyMsg = "No USB or Bluetooth thermal printer is currently paired.";
                hintMsg = "Click below to connect your USB / OTG or Bluetooth wireless thermal printer directly in your browser.";
                actionType = 'AUTO';
            } else if (iface === 'NETWORK' || iface === 'NETWORK_IP') {
                const ip = options.networkIp || this.config.networkIp || "Network IP";
                friendlyMsg = `Network Thermal Printer (${ip}) is unreachable.`;
                hintMsg = "Please verify the printer is powered ON and connected to the local Wi-Fi / LAN network router.";
            } else if (iface === 'LOCAL_AGENT' || iface === 'WINDOWS_AGENT' || iface === 'WINDOWS_SPOOLER') {
                friendlyMsg = "Windows silent print agent is not running.";
                hintMsg = "Start/install DulonPrintAgent.ps1 on this PC and verify the Windows printer name.";
            }

            let extraHtml = '';
            if (rawMsg && rawMsg !== friendlyMsg) {
                extraHtml = `<div class="mt-2 p-2 bg-light border rounded text-danger" style="font-size: 12px; font-family: monospace; word-break: break-all;">${this.escapeHtml(rawMsg)}</div>`;
            }

            // 1. SweetAlert2 modal dialog (if available)
            if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
                const swalOpts = {
                    icon: 'warning',
                    title: title,
                    html: `<div style="text-align: left; font-size: 14px;">
                        <p class="mb-2 font-weight-bold" style="font-weight: 600;">${this.escapeHtml(friendlyMsg)}</p>
                        <p class="mb-0 text-muted" style="font-size: 13px;">${this.escapeHtml(hintMsg)}</p>
                        ${extraHtml}
                    </div>`,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#6c757d',
                    allowOutsideClick: true
                };

                if (actionType === 'USB') {
                    swalOpts.showCancelButton = true;
                    swalOpts.cancelButtonText = '<i class="ti ti-usb"></i> Connect USB / OTG';
                    swalOpts.cancelButtonColor = '#00ab55';
                } else if (actionType === 'BLUETOOTH') {
                    swalOpts.showCancelButton = true;
                    swalOpts.cancelButtonText = '<i class="ti ti-bluetooth"></i> Connect Bluetooth';
                    swalOpts.cancelButtonColor = '#1890ff';
                } else if (actionType === 'AUTO') {
                    swalOpts.showCancelButton = true;
                    swalOpts.cancelButtonText = '<i class="ti ti-plug"></i> Pair Printer';
                    swalOpts.cancelButtonColor = '#00ab55';
                }

                Swal.fire(swalOpts).then((res) => {
                    if (res && res.dismiss === Swal.DismissReason.cancel) {
                        const pairFn = (actionType === 'BLUETOOTH') ? this.requestBluetoothDevice() : this.requestUsbDevice();
                        pairFn.then(() => {
                            if (typeof toastr !== 'undefined') {
                                toastr.success("Printer connected successfully!", "Printer Connected");
                            }
                        }).catch(e => {
                            if (e && e.name !== 'NotFoundError') {
                                this.showPrinterNotConnectedAlert(e);
                            }
                        });
                    }
                });
            } else if (typeof toastr !== 'undefined') {
                // 2. Toastr notification
                toastr.error(friendlyMsg + " " + hintMsg, title, {
                    closeButton: true,
                    timeOut: 8000,
                    extendedTimeOut: 4000
                });
            } else if (typeof alert === 'function') {
                // 3. Browser native alert
                alert(title + ":\n\n" + friendlyMsg + "\n" + hintMsg + (rawMsg ? "\n\nError: " + rawMsg : ""));
            }
        }

        /**
         * Determine Kitchen Station for an item (matching backend RMS logic)
         * @param {Object} item 
         * @returns {'KITCHEN'|'BAR'|'TANDOOR'|'PACKING'|'DESSERT'}
         */
        getKotItemStation(item) {
            if (!item) return 'KITCHEN';
            const mapped = (item.KITCHEN_STATION || item.STATION || '').toString().toUpperCase().trim();
            if (['KITCHEN', 'BAR', 'TANDOOR', 'PACKING', 'DESSERT'].indexOf(mapped) >= 0) {
                return mapped;
            }
            const text = [
                item.CATEGORY_NAME || '',
                item.GROUP_NAME || '',
                item.ITEM_NAME || '',
                item.DESCRIPTION || ''
            ].join(' ').toUpperCase();

            const barKeywords = ['BAR', 'BEVERAGE', 'DRINK', 'JUICE', 'TEA', 'COFFEE', 'MOCKTAIL', 'WATER', 'SODA', 'COLD DRINK', 'LASSI', 'SHAKE', 'BEER', 'WINE', 'LIQUOR', 'WHISKY', 'WHISKEY', 'RUM', 'VODKA', 'COCKTAIL', 'ALCOHOL'];
            for (let i = 0; i < barKeywords.length; i++) {
                if (text.indexOf(barKeywords[i]) >= 0) return 'BAR';
            }
            const tandoorKeywords = ['TANDOOR', 'TIKKA', 'NAAN', 'ROTI', 'KEBAB', 'KABOB'];
            for (let i = 0; i < tandoorKeywords.length; i++) {
                if (text.indexOf(tandoorKeywords[i]) >= 0) return 'TANDOOR';
            }
            const dessertKeywords = ['DESSERT', 'SWEET', 'ICE CREAM', 'CAKE', 'PASTRY', 'GULAB', 'RASMALAI'];
            for (let i = 0; i < dessertKeywords.length; i++) {
                if (text.indexOf(dessertKeywords[i]) >= 0) return 'DESSERT';
            }
            const packingKeywords = ['PARCEL', 'PACKING', 'PACKAGING'];
            for (let i = 0; i < packingKeywords.length; i++) {
                if (text.indexOf(packingKeywords[i]) >= 0) return 'PACKING';
            }
            return 'KITCHEN';
        }

        /**
         * Fetch configured network/station printers from backend
         */
        async fetchConfiguredPrinters(forceRefresh = false) {
            if (!forceRefresh && this._cachedPrinters) {
                return this._cachedPrinters;
            }
            try {
                const headers = { 'Accept': 'application/json' };
                if (typeof window !== 'undefined') {
                    if (window.RMS_HEADERS && typeof window.RMS_HEADERS === 'function') {
                        Object.assign(headers, window.RMS_HEADERS());
                    } else if (window.RMS_HEADERS && typeof window.RMS_HEADERS === 'object') {
                        Object.assign(headers, window.RMS_HEADERS);
                    }
                }
                const res = await fetch('/api/printer_settings/list_printers', {
                    headers: headers,
                    credentials: 'same-origin'
                });
                if (res.ok) {
                    const json = await res.json();
                    if (parseInt(json.SUCCESS, 10) > 0 && Array.isArray(json.RS)) {
                        this._cachedPrinters = json.RS;
                        return this._cachedPrinters;
                    }
                }
            } catch (e) {
                console.warn("Failed to load configured printers list", e);
            }
            this._cachedPrinters = [];
            return this._cachedPrinters;
        }

        /**
         * Resolve network printer for a specific target module/station
         */
        async getStationPrinter(targetStation = 'KITCHEN') {
            const printers = await this.fetchConfiguredPrinters();
            const target = String(targetStation).toUpperCase().trim();
            const found = printers.find(p => {
                const mod = String(p.TARGET_MODULE || '').toUpperCase();
                return (mod === target || (target === 'ALL' && mod !== 'POS')) && p.IP_ADDRESS;
            });
            return found || null;
        }

        printCompanyHeading(builder, name, logo) {
            builder.align('center');
            if (logo) {
                try {
                    builder.rasterImage(logo);
                } catch (error) {
                    // The receipt still prints if the optional image cannot be rendered.
                }
            }
            builder.bold(true).size(2, 2).line(name).bold(false).size(1, 1);
        }

        async loadCompanyLogo(data) {
            const source = data?.company?.COMPANY_LOGO;
            if (!source || typeof global.Image !== 'function') return null;

            if (this.companyLogo?.source !== source) {
                this.companyLogo = { source, loading: this.fetchCompanyLogo(source) };
            }
            const entry = this.companyLogo;
            const logo = await entry.loading;
            if (!logo && this.companyLogo === entry) this.companyLogo = null;
            return logo;
        }

        async fetchCompanyLogo(source) {
            let timeout;
            try {
                const url = new URL(source, global.location.href);
                if (!['http:', 'https:', 'data:'].includes(url.protocol)) return null;
                const controller = new AbortController();
                timeout = global.setTimeout(() => controller.abort(), 3500);
                const request = { credentials: 'same-origin', signal: controller.signal };
                const isHostedUpload = url.hostname.endsWith('.amazonaws.com')
                    && /\/bharaterp\/images\/\d+\/company_logo\//.test(url.pathname);
                let response;
                if (isHostedUpload) {
                    const headers = this.rmsRequestHeaders();
                    response = await fetch('/api/printer_settings/company_logo?source=' + encodeURIComponent(source), { ...request, headers });
                }
                if (!response?.ok) response = await fetch(url, request);
                if (!response.ok) return null;

                const blob = await response.blob();
                if (blob.size > 4 * 1024 * 1024) return null;
                const logo = new global.Image();
                const objectUrl = URL.createObjectURL(blob);
                try {
                    logo.src = objectUrl;
                    await logo.decode();
                    return logo;
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }
            } catch (error) {
                return null;
            } finally {
                global.clearTimeout(timeout);
            }
        }

        rmsRequestHeaders() {
            return typeof global.RMS_HEADERS === 'function' ? global.RMS_HEADERS() : global.RMS_HEADERS || {};
        }

        /**
         * Format receipt from Voucher and Company data
         * @param {Object} data Voucher, items, and company details
         * @param {Object} options Overrides
         * @returns {EscPosBuilder}
         */
        buildReceipt(data, options = {}) {
            const width = options.paperWidthMm || (options.paperWidth ? parseInt(String(options.paperWidth).replace(/[^0-9]/g, ''), 10) : this.config.paperWidthMm) || 80;
            const builder = this.getBuilder(width);

            const company = (data && data.company) || {};
            const master = (data && data.master) || {};
            const items = (data && data.items) || [];
            const upiVpa = options.upiVpa || this.config.upiVpa || company.UPI_ID || '';

            // 1. Header
            this.printCompanyHeading(builder, company.COMPANY_NAME || 'BHARAT STORE', options.companyLogo);
            if (company.ADDRESS) builder.line(company.ADDRESS);
            if (company.CITY || company.STATE) {
                builder.line([company.CITY, company.STATE, company.ZIP].filter(Boolean).join(', '));
            }
            if (company.MOBILE || company.PHONE) {
                builder.line('Ph: ' + (company.MOBILE || company.PHONE));
            }
            if (company.GSTIN) {
                builder.line('GSTIN: ' + company.GSTIN);
            }

            builder.separator('=');

            // 3. Voucher Meta Information
            builder.bold(true).line((master.VCH_TYPE || 'CASH RECEIPT').toUpperCase()).bold(false);
            builder.separator('-');

            builder.align('left');
            builder.row2('Invoice No:', master.VCH_NO || 'N/A');
            const dateStr = master.LONGDATE ? new Date(master.LONGDATE * 1000).toLocaleDateString() : new Date().toLocaleDateString();
            const timeStr = master.LONGDATE ? new Date(master.LONGDATE * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            builder.row2('Date & Time:', dateStr + ' ' + timeStr);

            if (master.LEDGER_NAME) {
                builder.row2('Customer:', master.LEDGER_NAME);
            }
            if (master.USER_NAME) {
                builder.row2('Cashier:', master.USER_NAME);
            }

            builder.separator('-');

            // 4. Items Table
            if (width === 80) {
                builder.row3('Item', 'Qty', 'Total', [0.50, 0.22, 0.28]);
            } else {
                builder.row2('Item Description', 'Qty / Total');
            }
            builder.separator('-');

            for (let i = 0; i < items.length; i++) {
                const itm = items[i];
                const name = itm.ITEM_NAME || 'Item ' + (i + 1);
                const qty = parseFloat(itm.QNTY_BILLED || itm.QNTY || 1);
                const rate = parseFloat(itm.PRICE || itm.RATE || 0);
                const total = parseFloat(itm.TOTAL_AMOUNT || (qty * rate));
                const unit = itm.ALT_UNIT || itm.UNIT || '';

                builder.itemRow(name, qty, rate, total, unit);
            }

            builder.separator('-');

            // 5. Totals & Tax Breakup
            const subtotal = parseFloat(master.SUM_BILLED_AMOUNT || master.SUBTOTAL || 0);
            const discount = parseFloat(master.TOTAL_DISC_AMOUNT || master.DISCOUNT || 0);
            const tax = parseFloat(master.TAX_AMOUNT || master.TOTAL_TAX || 0);
            const grandTotal = parseFloat(master.GRAND_TOTAL || master.TOTAL_AMOUNT || 0);

            if (subtotal > 0 && Math.abs(subtotal - grandTotal) > 0.01) {
                builder.row2('Sub Total:', subtotal.toFixed(2));
            }
            if (discount > 0) {
                builder.row2('Discount:', '-' + discount.toFixed(2));
            }
            if (tax > 0) {
                builder.row2('Tax:', tax.toFixed(2));
            }

            builder.separator('=');
            builder.bold(true).size(1, 2);
            builder.row2('GRAND TOTAL:', 'Rs. ' + grandTotal.toFixed(2));
            builder.bold(false).size(1, 1);
            builder.separator('=');

            // 6. Dynamic UPI QR Code (if enabled)
            const doUpi = options.printUpiQr !== undefined ? options.printUpiQr : this.config.printUpiQr;
            if (doUpi && upiVpa && grandTotal > 0) {
                builder.feed(1);
                builder.upiQrCode(upiVpa, company.COMPANY_NAME, grandTotal, master.VCH_NO);
                builder.feed(1);
            }

            // 7. Footer
            builder.align('center');
            builder.line('Thank you! Visit again.');
            if (company.TERMS || company.FOOTER_TEXT) {
                builder.line(company.TERMS || company.FOOTER_TEXT);
            }

            // 8. Auto Paper Cut
            const doCut = options.cutPaper !== undefined ? options.cutPaper : (options.autoCut !== undefined ? options.autoCut : this.config.cutPaper);
            if (doCut) {
                builder.cut(false);
            } else {
                builder.feed(3);
            }

            return builder;
        }

        /**
         * Format Restaurant Kitchen Order Ticket (KOT)
         * Supports full KOT, station KOT (Kitchen/Bar/Tandoor/Dessert/Packing), and Cancellation KOT
         * @param {Object} kotData
         * @param {Object} options
         * @returns {EscPosBuilder}
         */
        buildKot(kotData, options = {}) {
            const width = options.paperWidthMm || (options.paperWidth ? parseInt(String(options.paperWidth).replace(/[^0-9]/g, ''), 10) : this.config.paperWidthMm) || 80;
            const builder = this.getBuilder(width);

            const company = (kotData && kotData.company) || {};
            const master = (kotData && (kotData.master || kotData.order || kotData.RS)) || {};
            let items = (kotData && kotData.items) || [];
            const table = (kotData && kotData.table) || {};
            const waiter = (kotData && kotData.waiter) || {};
            const stationFilter = options.station ? String(options.station).toUpperCase().trim() : (kotData.station ? String(kotData.station).toUpperCase().trim() : '');
            const cancelledMode = !!(options.cancelledMode || kotData.cancelledMode);

            // Filter items by station if requested
            if (stationFilter && ['KITCHEN', 'BAR', 'TANDOOR', 'PACKING', 'DESSERT'].indexOf(stationFilter) >= 0) {
                items = items.filter(itm => this.getKotItemStation(itm) === stationFilter);
            }

            // 1. Header
            this.printCompanyHeading(builder, company.COMPANY_NAME || 'RESTAURANT', options.companyLogo);

            const stationTitle = stationFilter ? (stationFilter + ' ') : '';
            const titleText = cancelledMode ? `${stationTitle}KOT CANCELLATION` : `${stationTitle}KITCHEN ORDER TICKET`;

            if (cancelledMode) {
                builder.feed(1);
                builder.inverse(true).bold(true).line(` *** ${titleText} *** `).inverse(false).bold(false);
                builder.bold(true).line('DO NOT PREPARE / REMOVED').bold(false);
            } else {
                builder.bold(true).size(1, 2).line(titleText).bold(false).size(1, 1);
            }
            builder.separator('=');

            // 2. Order Meta Details
            builder.align('left');
            const kotNo = master.VCH_NO || master.KOT_NO || ('KOT #' + (master.ID || ''));
            const tableName = table.TABLE_NAME || master.TABLE_NAME || (master.TABLE_ID ? 'Table ' + master.TABLE_ID : 'Takeaway');
            builder.row2('KOT #:', kotNo);
            builder.row2('Table:', tableName);

            const waiterName = waiter.NAME || waiter.USER_NAME || master.WAITER_NAME || '-';
            const orderMode = (master.DELIVERY_MODE || 'DINE-IN').replace(/_/g, '-').toUpperCase();
            builder.row2('Waiter:', waiterName);
            builder.row2('Mode:', orderMode);

            const covers = parseInt(master.GUEST_COUNT || kotData.guestCount || 0, 10);
            if (covers > 0) {
                builder.row2('Covers (Guests):', String(covers));
            }
            if (stationFilter) {
                builder.row2('Station:', stationFilter);
            }

            const dateVal = master.LONGDATE ? new Date(master.LONGDATE * 1000) : (master.CREATE_ON ? new Date(master.CREATE_ON * 1000) : new Date());
            builder.row2('Date & Time:', dateVal.toLocaleDateString() + ' ' + dateVal.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));

            const custName = [master.BUYER_NAME || master.CUSTOMER_NAME || '', master.BUYER_PHONE_NO || master.PHONE_NO || ''].filter(Boolean).join(' ');
            if (custName) {
                builder.row2('Customer:', custName);
            }
            if (master.DELIVERY_ADDRESS) {
                builder.line('Address: ' + master.DELIVERY_ADDRESS);
            }

            builder.separator('-');

            // 3. Items Header
            builder.bold(true);
            if (width === 80) {
                builder.row2('Qty   Item Description', 'Station');
            } else {
                builder.line('Qty   Item Description');
            }
            builder.bold(false);
            builder.separator('-');

            // 4. Items List
            items.forEach((item, idx) => {
                const qty = parseFloat(item.QNTY_BILLED || item.QNTY || 1);
                const name = (cancelledMode ? 'CANCEL: ' : '') + (item.ITEM_NAME || 'Item ' + (idx + 1));
                const itemStation = this.getKotItemStation(item);

                builder.bold(true).size(1, 2);
                if (width === 80) {
                    builder.row2(`${qty}x  ${name}`, `[${itemStation}]`);
                } else {
                    builder.line(`${qty}x  ${name}`);
                }
                builder.bold(false).size(1, 1);

                if (cancelledMode && item.CANCEL_REASON) {
                    builder.line(`   REASON: ${item.CANCEL_REASON}`);
                }

                if (item.DESCRIPTION) {
                    const descs = String(item.DESCRIPTION).split(/\r\n|\r|\n|,/);
                    descs.forEach(d => {
                        const trimmed = d.trim();
                        if (trimmed) {
                            builder.line(`   * ${trimmed}`);
                        }
                    });
                }
            });

            builder.separator('-');

            // 5. Packing Checklist (if Takeaway or Delivery)
            const isTakeawayOrDelivery = ['TAKEAWAY', 'DELIVERY'].indexOf(orderMode.replace(/-/g, '_')) >= 0;
            if (isTakeawayOrDelivery && !cancelledMode) {
                builder.bold(true).line('--- PACKING CHECKLIST ---').bold(false);
                items.forEach(item => {
                    const qty = parseFloat(item.QNTY_BILLED || item.QNTY || 1);
                    builder.line(`[ ] ${qty}x ${item.ITEM_NAME || ''}`);
                });
                builder.separator('-');
            }

            // 6. Order Notes
            if (master.NOTES) {
                builder.bold(true).line('Order Notes:').bold(false);
                builder.line(master.NOTES);
                builder.separator('-');
            }

            // 7. Footer
            builder.align('center');
            const footerCopy = cancelledMode ? '--- CANCELLATION COPY ---' : '--- KITCHEN COPY ---';
            builder.bold(true).line(footerCopy).bold(false);
            builder.line('Printed at: ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));

            // 8. Hardware triggers: Kitchen Buzzer Beep & Auto Paper Cut
            builder.beep();

            const doCut = options.cutPaper !== undefined ? options.cutPaper : (options.autoCut !== undefined ? options.autoCut : this.config.cutPaper);
            if (doCut) {
                builder.cut(false);
            } else {
                builder.feed(3);
            }

            return builder;
        }

        /**
         * Format Order Token Slip (Takeaway / Fast Food / Live Queue)
         * @param {Object} tokenData
         * @param {Object} options
         * @returns {EscPosBuilder}
         */
        buildOrderToken(tokenData, options = {}) {
            const width = options.paperWidthMm || (options.paperWidth ? parseInt(String(options.paperWidth).replace(/[^0-9]/g, ''), 10) : this.config.paperWidthMm) || 80;
            const builder = this.getBuilder(width);

            const company = (tokenData && tokenData.company) || {};
            const master = (tokenData && (tokenData.master || tokenData.order || tokenData.RS)) || {};
            const items = (tokenData && tokenData.items) || [];
            const table = (tokenData && tokenData.table) || {};
            const waiter = (tokenData && tokenData.waiter) || {};

            const tokenNo = String(master.TOKEN_NO || master.VCH_NO || master.ID || '-');
            const orderMode = String(master.DELIVERY_MODE || 'TAKEAWAY').replace(/_/g, ' ').toUpperCase();

            // 1. Header
            this.printCompanyHeading(builder, company.COMPANY_NAME || 'RESTAURANT', options.companyLogo);
            if (company.CITY) builder.line(company.CITY);
            builder.bold(true).line('ORDER TOKEN').bold(false);
            builder.separator('=');

            // 2. Token Big Number Banner
            builder.line('TOKEN NUMBER');
            builder.feed(1);
            builder.bold(true).size(3, 3).line(tokenNo).bold(false).size(1, 1);
            builder.feed(1);
            builder.bold(true).size(1, 2).line(orderMode).bold(false).size(1, 1);
            builder.separator('=');

            // 3. Metadata
            builder.align('left');
            builder.row2('KOT No:', master.VCH_NO || 'N/A');
            let totalQty = 0;
            items.forEach(itm => { totalQty += parseFloat(itm.QNTY_BILLED || itm.QNTY || 1); });
            builder.row2('Items Count:', `${items.length} (${totalQty} qty)`);

            const dateVal = master.CREATE_ON ? new Date(master.CREATE_ON * 1000) : (master.LONGDATE ? new Date(master.LONGDATE * 1000) : new Date());
            builder.row2('Time:', dateVal.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));

            if (table.TABLE_NAME) {
                builder.row2('Table:', table.TABLE_NAME);
            }
            if (waiter.NAME) {
                builder.row2('Waiter:', waiter.NAME);
            }
            const cust = [master.BUYER_NAME || '', master.BUYER_PHONE_NO || ''].filter(Boolean).join(' ');
            if (cust) {
                builder.row2('Customer:', cust);
            }
            builder.separator('-');

            // 4. Items List
            builder.bold(true).line('Items:').bold(false);
            items.forEach((item, idx) => {
                const qty = parseFloat(item.QNTY_BILLED || item.QNTY || 1);
                builder.line(`${qty}x  ${item.ITEM_NAME || 'Item ' + (idx + 1)}`);
                if (item.DESCRIPTION) {
                    builder.line(`    ${item.DESCRIPTION}`);
                }
            });

            if (master.DELIVERY_ADDRESS) {
                builder.separator('-');
                builder.line('Delivery Address: ' + master.DELIVERY_ADDRESS);
            }

            builder.separator('=');
            builder.align('center');
            builder.line('Please retain token until your order is ready.');
            builder.line('Thank you!');

            // 5. Cut Paper
            const doCut = options.cutPaper !== undefined ? options.cutPaper : this.config.cutPaper;
            if (doCut) {
                builder.cut(false);
            } else {
                builder.feed(3);
            }

            return builder;
        }

        /**
         * Format Restaurant Bill / Invoice (Pre-Check Estimate or Final Settled Invoice)
         * @param {Object} billData
         * @param {Object} options
         * @returns {EscPosBuilder}
         */
        buildRmsBill(billData, options = {}) {
            const width = options.paperWidthMm || (options.paperWidth ? parseInt(String(options.paperWidth).replace(/[^0-9]/g, ''), 10) : this.config.paperWidthMm) || 80;
            const builder = this.getBuilder(width);

            const company = (billData && billData.company) || {};
            const master = (billData && (billData.master || billData.RS)) || {};
            const items = (billData && billData.items) || [];
            const table = (billData && billData.table) || {};
            const waiter = (billData && billData.waiter) || {};
            const guestCount = parseInt(billData.guestCount || master.GUEST_COUNT || 0, 10);
            const upiVpa = options.upiVpa || this.config.upiVpa || company.UPI_ID || '';

            const isPreCheck = options.preCheck || (parseFloat(master.RECEIPT_TOTAL || 0) <= 0 && master.VCH_TYPE !== 'SALE');
            const isSettled = !isPreCheck;

            // 1. Header
            this.printCompanyHeading(builder, company.COMPANY_NAME || 'RESTAURANT', options.companyLogo);
            if (company.ADDRESS) builder.line(company.ADDRESS);
            if (company.CITY || company.STATE) {
                builder.line([company.CITY, company.STATE, company.ZIP].filter(Boolean).join(', '));
            }
            if (company.MOBILE || company.PHONE) {
                builder.line('Ph: ' + (company.MOBILE || company.PHONE));
            }
            if (company.GSTIN) {
                builder.line('GSTIN: ' + company.GSTIN);
            }
            builder.separator('=');

            // Document Title
            builder.bold(true);
            if (isPreCheck) {
                builder.inverse(true).line(' PRE-CHECK / ESTIMATE ').inverse(false);
                builder.line('(NOT A TAX INVOICE)');
            } else {
                builder.size(1, 2).line('TAX INVOICE / BILL').size(1, 1);
            }
            builder.bold(false);
            builder.separator('-');

            // 3. Metadata
            builder.align('left');
            builder.row2('Bill No:', master.VCH_NO || master.SL_NO || ('Bill #' + (master.ID || '')));
            const tableName = table.TABLE_NAME || master.TABLE_NAME || (master.TABLE_ID ? 'Table ' + master.TABLE_ID : 'Takeaway');
            builder.row2('Table:', tableName);

            const waiterName = waiter.NAME || waiter.USER_NAME || master.WAITER_NAME || '';
            if (waiterName) {
                builder.row2('Waiter:', waiterName);
            }
            if (guestCount > 0) {
                builder.row2('Covers:', String(guestCount));
            }

            const orderMode = (master.DELIVERY_MODE || 'DINE-IN').replace(/_/g, '-').toUpperCase();
            builder.row2('Mode:', orderMode);

            const dateVal = master.LONGDATE ? new Date(master.LONGDATE * 1000) : (master.CREATE_ON ? new Date(master.CREATE_ON * 1000) : new Date());
            builder.row2('Date & Time:', dateVal.toLocaleDateString() + ' ' + dateVal.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));

            const custName = master.BUYER_NAME || master.CUSTOMER_NAME || master.LEDGER_NAME || '';
            const custPhone = master.BUYER_PHONE_NO || master.PHONE_NO || '';
            if (custName || custPhone) {
                builder.row2('Customer:', [custName, custPhone].filter(Boolean).join(' - '));
            }

            builder.separator('-');

            // 4. Items Table
            if (width === 80) {
                builder.row3('Item', 'Qty', 'Before Tax', [0.50, 0.22, 0.28]);
            } else {
                builder.row2('Item Description', 'Before Tax');
            }
            builder.separator('-');

            items.forEach(itm => {
                const name = itm.ITEM_NAME || 'Item';
                const qty = parseFloat(itm.QNTY_BILLED || itm.QNTY || 1);
                const total = Number(itm.BILLED_AMOUNT_EXCL_TAX ?? itm.TOTAL_AMOUNT_EXCL_TAX ?? itm.TOTAL_AMOUNT
                    ?? itm.ITEM_TOTAL ?? (qty * Number(itm.PRICE ?? itm.RATE ?? 0)));
                const rate = Number(itm.PRICE_EXCL_TAX ?? (qty ? total / qty : 0));
                const unit = itm.ALT_UNIT || itm.UNIT || '';

                builder.itemRow(name, qty, rate, total, unit);
            });

            builder.separator('-');

            // 5. Totals & Deductions
            const subtotal = Number(master.SUM_BILLED_AMOUNT_EXCL_TAX ?? master.TAXABLE_VALUE ?? master.SUBTOTAL ?? master.SUM_BILLED_AMOUNT ?? 0);
            const discount = master.TAXABLE_VALUE == null
                ? Number(master.TOTAL_DISC_AMOUNT_EXCL_TAX ?? master.TOTAL_DISC_AMOUNT ?? master.DISCOUNT ?? master.CASH_DISC_AMOUNT ?? 0)
                : Math.max(0, subtotal - Number(master.TAXABLE_VALUE));
            const serviceCharge = Number(master.SERVICE_CHARGE_AMOUNT ?? 0);
            const tax = Number(master.TAX_AMOUNT ?? master.TOTAL_TAX ?? 0);
            const grandTotal = Number(master.GRAND_TOTAL ?? master.TOTAL_AMOUNT ?? 0) + serviceCharge;

            builder.row2('Subtotal:', subtotal.toFixed(2));
            [
                ['Discount:', -discount],
                ['GST Tax:', tax],
                ['Extra Charge:', Number(master.EXTRA_CHARGE ?? 0)],
                ['Adjustment:', -Number(master.ADJUSTMENT ?? 0)],
                ['Coupon Discount:', -Number(master.COUPON_DISCOUNT ?? 0)],
                ['Plan Discount:', -Number(master.DISCOUNT_PLAN_DISCOUNT ?? 0)],
                ['Round Off:', -Number(master.ROUND_OFF ?? 0)],
                ['Service Charge:', serviceCharge]
            ].forEach(([label, amount]) => {
                if (Math.abs(amount) >= 0.005) {
                    builder.row2(label, amount.toFixed(2));
                }
            });

            builder.separator('=');
            builder.bold(true).size(1, 2);
            builder.row2('GRAND TOTAL:', 'Rs. ' + grandTotal.toFixed(2));
            builder.bold(false).size(1, 1);
            builder.separator('=');

            // 6. Dynamic UPI QR Code (if enabled)
            const doUpi = options.printUpiQr !== undefined ? options.printUpiQr : this.config.printUpiQr;
            if (doUpi && upiVpa && grandTotal > 0) {
                builder.feed(1);
                builder.upiQrCode(upiVpa, company.COMPANY_NAME, grandTotal, master.VCH_NO || master.ID);
                builder.feed(1);
            }

            // 7. Payment Summary (if settled)
            if (isSettled) {
                const rcptCash = parseFloat(master.RECEIPT_TO_CASH || 0);
                const rcptBank = parseFloat(master.RECEIPT_TO_BANK || 0);
                const rcptGift = parseFloat(master.RECEIPT_TO_GIFT_CARD || 0);
                const rcptTotal = parseFloat(master.RECEIPT_TOTAL || (rcptCash + rcptBank + rcptGift));
                const due = Math.max(0, grandTotal - rcptTotal);

                if (rcptTotal > 0) {
                    builder.bold(true).line('PAYMENT SUMMARY:').bold(false);
                    if (rcptCash > 0) builder.row2('Cash Paid:', rcptCash.toFixed(2));
                    if (rcptBank > 0) builder.row2('Bank / Card / UPI:', rcptBank.toFixed(2));
                    if (rcptGift > 0) builder.row2('Gift Card:', rcptGift.toFixed(2));
                    builder.row2('Total Paid:', rcptTotal.toFixed(2));
                    if (due > 0) {
                        builder.bold(true).row2('Balance Due:', due.toFixed(2)).bold(false);
                    }
                    builder.separator('-');
                }
            }

            // 8. Footer
            builder.align('center');
            builder.line('Thank you for dining with us!');
            builder.line('Please Visit Again');

            // 9. Cut Paper
            const doCut = options.cutPaper !== undefined ? options.cutPaper : this.config.cutPaper;
            if (doCut) {
                builder.cut(false);
            } else {
                builder.feed(3);
            }

            return builder;
        }

        /**
         * Low-level dispatcher: streams EscPosBuilder bytes to target hardware driver
         * @param {EscPosBuilder} builder
         * @param {Object} options
         * @param {Object} callbacks
         */
        async dispatchPrint(builder, options = {}, callbacks = {}) {
            const onSuccess = callbacks.onSuccess || (() => {});
            const onError = callbacks.onError || (() => {});
            const onFallback = callbacks.onFallback || (() => {});
            const showAlert = options.showAlert !== undefined ? options.showAlert : true;

            try {
                // If specific network IP provided (e.g. for Kitchen/Station routing)
                if (options.networkIp) {
                    const network = this.getNetworkDriver();
                    const port = options.networkPort || 9100;
                    await network.print(builder.toBase64(), options.networkIp, port);
                    const res = { success: true, method: 'NETWORK_IP', message: 'Printed via Network TCP Socket to ' + options.networkIp };
                    onSuccess(res);
                    return res;
                }

                const requestedType = options.connectionType || (options.interface ? this.resolveConnectionType(options.interface) : null);
                const connectionType = requestedType && requestedType !== 'AUTO'
                    ? requestedType
                    : await this.resolveEffectiveConnectionType(options.interface);
                const uint8 = builder.build();
                const base64 = builder.toBase64();

                let result = { success: true };

                switch (connectionType) {
                    case 'ANDROID_NATIVE': {
                        const bridge = this.getAndroidBridge();
                        if (!bridge) throw new Error('Android POS print bridge is unavailable.');
                        const response = await bridge.printRaw(base64);
                        if (response === false || (response && response.success === false)) {
                            throw new Error(response.message || 'Android POS app could not send the print job.');
                        }
                        result = { success: true, method: 'ANDROID_NATIVE', message: 'Sent to the Android POS printer' };
                        break;
                    }

                    case 'USB_DIRECT':
                    case 'WEB_USB':
                    case 'WEB_SERIAL':
                        let usbSuccess = false;
                        let lastUsbErr = null;

                        // 1. Try WebUSB Driver (Supported natively on Android Chrome & PC Chrome)
                        if (typeof window !== 'undefined' && window.WebUsbDriver && window.WebUsbDriver.isSupported()) {
                            try {
                                const usb = this.getUsbDriver();
                                await usb.print(uint8);
                                result = { success: true, method: 'WEB_USB', message: 'Printed directly via WebUSB / OTG' };
                                usbSuccess = true;
                            } catch (usbErr) {
                                console.warn("[NativePrinter] WebUSB print error, checking WebSerial fallback...", usbErr);
                                lastUsbErr = usbErr;
                            }
                        }

                        // 2. Fallback to WebSerial Driver (Desktop Chrome / Edge)
                        if (!usbSuccess && typeof window !== 'undefined' && window.WebSerialDriver && window.WebSerialDriver.isSupported()) {
                            try {
                                const serial = this.getSerialDriver();
                                await serial.print(uint8);
                                result = { success: true, method: 'WEB_SERIAL', message: 'Printed directly via Web Serial' };
                                usbSuccess = true;
                            } catch (serErr) {
                                console.warn("[NativePrinter] WebSerial print error:", serErr);
                                lastUsbErr = serErr;
                            }
                        }

                        if (!usbSuccess) {
                            if (lastUsbErr) throw lastUsbErr;
                            throw new Error("Direct USB / OTG printing is not supported in this browser. Please use Google Chrome or Microsoft Edge.");
                        }
                        break;

                    case 'BLUETOOTH_CLASSIC': {
                        const driver = this.getBluetoothClassicDriver();
                        if (!driver) throw new Error('Bluetooth Classic printing requires Web Serial in Chrome.');
                        await driver.print(uint8);
                        result = { success: true, method: 'BLUETOOTH_CLASSIC', message: 'Sent via Bluetooth Classic' };
                        break;
                    }

                    case 'BLUETOOTH_DIRECT':
                    case 'WEB_BLUETOOTH':
                        if (typeof window !== 'undefined' && window.WebBluetoothDriver && window.WebBluetoothDriver.isSupported()) {
                            const bt = this.getBluetoothDriver();
                            await bt.print(uint8);
                            result = { success: true, method: 'WEB_BLUETOOTH', message: 'Printed directly via Web Bluetooth' };
                        } else {
                            throw new Error("Web Bluetooth printing is not supported in this browser. Please open in Google Chrome.");
                        }
                        break;

                    case 'NETWORK_IP':
                        const network = this.getNetworkDriver();
                        const ip = options.networkIp || this.config.networkIp;
                        const port = options.networkPort || this.config.networkPort || 9100;
                        if (!ip) {
                            throw new Error("No network printer IP address configured in settings.");
                        }
                        await network.print(base64, ip, port);
                        result = { success: true, method: 'NETWORK_IP', message: 'Printed via Network TCP Socket to ' + ip };
                        break;

                    case 'LOCAL_AGENT':
                        const localAgent = this.getLocalAgentDriver();
                        await localAgent.print(
                            base64,
                            options.printerName || options.windowsPrinterName || this.config.windowsPrinterName || '',
                            { cut: options.cutPaper !== undefined ? options.cutPaper : this.config.cutPaper }
                        );
                        result = { success: true, method: 'LOCAL_AGENT', message: 'Printed silently via Windows installed printer driver' };
                        break;

                    case 'BROWSER_HTML':
                    default:
                        if (this.isConfiguredForHardware()) {
                            const msg = "Thermal printer is not connected or not paired. Opening standard print window.";
                            if (showAlert) {
                                this.showPrinterNotConnectedAlert(msg, options);
                            }
                        }
                        onFallback();
                        return { success: false, fallback: true, message: 'Browser fallback requested' };
                }

                onSuccess(result);
                return result;
            } catch (err) {
                if (showAlert) {
                    this.showPrinterNotConnectedAlert(err, options);
                }
                onError(err);
                throw err;
            }
        }

        /**
         * Dispatches print job to active driver. Returns a Promise.
         */
        async printReceipt(voucherData, options = {}, callbacks = {}) {
            let builder;
            if (this.isBuilder(voucherData)) {
                builder = voucherData;
            } else {
                const companyLogo = await this.loadCompanyLogo(voucherData);
                builder = this.buildReceipt(voucherData, { ...options, companyLogo });
            }
            return this.dispatchPrint(builder, options, callbacks);
        }

        /**
         * Dispatches KOT print job to hardware with optional station routing
         * @param {Object|EscPosBuilder} kotData
         * @param {Object} options
         * @param {Object} callbacks
         */
        async printKot(kotData, options = {}, callbacks = {}) {
            if (this.isBuilder(kotData)) {
                return this.dispatchPrint(kotData, options, callbacks);
            }

            const companyLogo = await this.loadCompanyLogo(kotData);
            const layoutOptions = { ...options, companyLogo };
            const printMode = (options.printMode || 'FULL').toString().toUpperCase();
            const autoStation = !!options.autoPrintByStation;
            const items = (kotData && kotData.items) || [];

            // If station printing requested, split items and route to respective station printers
            if ((printMode === 'STATION' || printMode === 'BOTH' || autoStation) && items.length > 0) {
                // Group items by station
                const stations = {};
                items.forEach(itm => {
                    const st = this.getKotItemStation(itm);
                    if (!stations[st]) stations[st] = [];
                    stations[st].push(itm);
                });

                // If Takeaway/Delivery, add packing copy
                const orderMode = ((kotData.master && kotData.master.DELIVERY_MODE) || '').toUpperCase();
                if (['TAKEAWAY', 'DELIVERY'].indexOf(orderMode.replace(/-/g, '_')) >= 0) {
                    stations['PACKING'] = items;
                }

                let dispatchedCount = 0;
                const markStationSent = (result, station) => {
                    if (!result.success) return;
                    dispatchedCount++;
                    if (callbacks.onStationSent) callbacks.onStationSent(station);
                };
                const stationKeys = Object.keys(stations);

                for (let i = 0; i < stationKeys.length; i++) {
                    const st = stationKeys[i];
                    const stationData = Object.assign({}, kotData, { items: stations[st], station: st });
                    const stationBuilder = this.buildKot(stationData, { ...layoutOptions, station: st });

                    // Check if dedicated network printer exists for this station
                    let stationPrinter = await this.getStationPrinter(st);
                    const dispatchOpts = Object.assign({}, options);
                    if (stationPrinter && stationPrinter.IP_ADDRESS) {
                        dispatchOpts.networkIp = stationPrinter.IP_ADDRESS;
                        dispatchOpts.networkPort = stationPrinter.PORT || 9100;
                    }

                    const result = await this.dispatchPrint(stationBuilder, dispatchOpts, (i === stationKeys.length - 1 && printMode !== 'BOTH') ? callbacks : {});
                    markStationSent(result, st);
                }

                // If BOTH mode, also print full KOT to primary kitchen printer
                if (printMode === 'BOTH') {
                    const fullBuilder = this.buildKot(kotData, layoutOptions);
                    const kitchenPrinter = await this.getStationPrinter('KITCHEN');
                    const fullOpts = Object.assign({}, options);
                    if (kitchenPrinter && kitchenPrinter.IP_ADDRESS) {
                        fullOpts.networkIp = kitchenPrinter.IP_ADDRESS;
                        fullOpts.networkPort = kitchenPrinter.PORT || 9100;
                    }
                    const result = await this.dispatchPrint(fullBuilder, fullOpts, callbacks);
                    markStationSent(result, '');
                }

                if (dispatchedCount < stationKeys.length + (printMode === 'BOTH' ? 1 : 0)) {
                    return { success: false, fallback: true, count: dispatchedCount };
                }
                return { success: true, count: dispatchedCount, method: 'STATION_ROUTED' };
            }

            // Normal single/full KOT print
            const builder = this.buildKot(kotData, layoutOptions);
            const kitchenPrinter = await this.getStationPrinter('KITCHEN');
            const printOpts = Object.assign({}, options);
            if (kitchenPrinter && kitchenPrinter.IP_ADDRESS && !printOpts.networkIp) {
                printOpts.networkIp = kitchenPrinter.IP_ADDRESS;
                printOpts.networkPort = kitchenPrinter.PORT || 9100;
            }

            return this.dispatchPrint(builder, printOpts, callbacks);
        }

        /**
         * Dispatches Order Token print job to hardware
         * @param {Object|EscPosBuilder} tokenData
         * @param {Object} options
         * @param {Object} callbacks
         */
        async printOrderToken(tokenData, options = {}, callbacks = {}) {
            let builder;
            if (this.isBuilder(tokenData)) {
                builder = tokenData;
            } else {
                const companyLogo = await this.loadCompanyLogo(tokenData);
                builder = this.buildOrderToken(tokenData, { ...options, companyLogo });
            }
            return this.dispatchPrint(builder, options, callbacks);
        }

        /**
         * Dispatches Restaurant Bill / Invoice print job to hardware
         * @param {Object|EscPosBuilder} billData
         * @param {Object} options
         * @param {Object} callbacks
         */
        async printRmsBill(billData, options = {}, callbacks = {}) {
            let builder;
            if (this.isBuilder(billData)) {
                builder = billData;
            } else {
                const companyLogo = await this.loadCompanyLogo(billData);
                builder = this.buildRmsBill(billData, { ...options, companyLogo });
            }
            return this.dispatchPrint(builder, options, callbacks);
        }

        /**
         * Fetch structured RMS data from server and print directly
         * @param {'KOT'|'BILL'|'TOKEN'} docType
         * @param {string|number} identifier UUID or ID
         * @param {Object} options
         * @param {Object} callbacks
         */
        async fetchAndPrintRms(docType, identifier, options = {}, callbacks = {}) {
            const queryParam = isNaN(identifier) ? ('UUID=' + encodeURIComponent(identifier)) : ('ID=' + encodeURIComponent(identifier));
            const url = `/api/printer_settings/get_voucher_print_data?DOC_TYPE=${encodeURIComponent(docType)}&${queryParam}`;

            const headers = { 'Accept': 'application/json', ...this.rmsRequestHeaders() };

            const res = await fetch(url, {
                headers: headers,
                credentials: 'same-origin'
            });

            if (!res.ok) {
                throw new Error("Failed to load RMS print data (HTTP " + res.status + ")");
            }

            const json = await res.json();
            if (parseInt(json.SUCCESS, 10) <= 0 || !json.data) {
                throw new Error(json.MASSAGE || "RMS print document not found");
            }

            const data = json.data;
            if (docType === 'KOT') {
                return this.printKot(data, options, callbacks);
            } else if (docType === 'TOKEN') {
                return this.printOrderToken(data, options, callbacks);
            } else {
                return this.printRmsBill(data, options, callbacks);
            }
        }

        /**
         * Fetch structured voucher data by UUID/ID and print directly
         * @param {string|number|Object} voucherIdentifier UUID or ID or voucher object
         * @param {Object} options
         */
        async printVoucher(voucherIdentifier, options = {}) {
            let voucherData = (options && options.voucherData) || null;

            if (!voucherData && voucherIdentifier && typeof voucherIdentifier === 'object') {
                if (voucherIdentifier.data) voucherData = voucherIdentifier.data;
                else if (voucherIdentifier.master) voucherData = voucherIdentifier;
                else if (voucherIdentifier.RS) voucherData = { master: voucherIdentifier.RS, items: [] };
            }

            if (!voucherData) {
                const queryParam = isNaN(voucherIdentifier) ? ('UUID=' + encodeURIComponent(voucherIdentifier)) : ('ID=' + encodeURIComponent(voucherIdentifier));
                const res = await fetch('/api/printer_settings/get_voucher_print_data?' + queryParam, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                if (!res.ok) {
                    throw new Error("Failed to load voucher print data from server (HTTP " + res.status + ")");
                }

                const json = await res.json();
                if (parseInt(json.SUCCESS, 10) <= 0 || !json.data) {
                    throw new Error(json.MASSAGE || "Voucher print data not found on server");
                }
                voucherData = json.data;
            }

            return this.printReceipt(voucherData, options);
        }

        /**
         * Diagnostic Test Slip to verify hardware communication
         */
        async printTestSlip(overrides = {}, callbacks = {}) {
            const width = overrides.paperWidthMm || (overrides.paperWidth ? parseInt(String(overrides.paperWidth).replace(/[^0-9]/g, ''), 10) : this.config.paperWidthMm) || 80;
            const builder = this.getBuilder(width);

            builder.align('center');
            builder.bold(true).size(2, 2).line('BHARATERP').bold(false).size(1, 1);
            builder.line('*** HARDWARE TEST SLIP ***');
            builder.separator('=');
            builder.align('left');
            builder.row2('Date:', new Date().toLocaleDateString());
            builder.row2('Time:', new Date().toLocaleTimeString());
            builder.row2('Mode:', this.resolveConnectionType());
            builder.row2('Width:', width + 'mm (' + (width === 58 ? '32 cols' : '48 cols') + ')');
            builder.separator('-');
            builder.bold(true).line('TEST: Text Formats').bold(false);
            builder.align('left').line('Left Aligned');
            builder.align('center').line('Center Aligned');
            builder.align('right').line('Right Aligned');
            builder.align('left');
            builder.separator('-');
            builder.bold(true).line('TEST: Barcode 128').bold(false);
            builder.align('center');
            builder.barcode('TEST123456');
            builder.align('left');
            builder.separator('-');
            builder.align('center');
            builder.line('Hardware communication verified OK!');
            builder.separator('=');

            const doCut = overrides.cutPaper !== undefined ? overrides.cutPaper : this.config.cutPaper;
            if (doCut) {
                builder.cut(false);
            } else {
                builder.feed(3);
            }

            return this.printReceipt(builder, overrides, callbacks);
        }

        testPrint(overrides = {}) {
            return this.printTestSlip(overrides);
        }

    }

    // Initialize global singleton
    const nativePrinterInstance = new NativePrinterManager();
    global.NativePrinter = nativePrinterInstance;

    // Automatic silent hardware pairing on document ready
    if (typeof document !== 'undefined') {
        const runAutoPair = function() {
            Promise.resolve(nativePrinterInstance.initAutoConnect()).catch((e) => {
                nativePrinterInstance.connectionState = 'DISCONNECTED';
                nativePrinterInstance.isReady = false;
                console.warn('[NativePrinter] Auto-connect on ready caught error:', e);
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runAutoPair);
        } else {
            // Document is already interactive or complete
            setTimeout(runAutoPair, 50);
        }
    }

})(typeof window !== 'undefined' ? window : this);
