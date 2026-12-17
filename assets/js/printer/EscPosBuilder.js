/**
 * BharatERP / DulonERP — ESC/POS Binary Command Builder
 * High-performance receipt formatting for thermal printers (58mm / 80mm).
 * Compatible with PC (Web Serial / WebUSB / WebSockets) & Android (RawBT / Native SPP).
 */
(function (global) {
    'use strict';

    const pc850Superscripts = { 0x00B9: 0xFB, 0x00B2: 0xFD, 0x00B3: 0xFC };

    class EscPosBuilder {
        /**
         * @param {number|string|Object} paperWidth 58, 80, '58mm', '80mm', or options object
         * @param {Object} options Optional settings: codepage, characterWidth, maxCols
         */
        constructor(paperWidth = 80, options = {}) {
            if (typeof paperWidth === 'object' && paperWidth !== null) {
                options = paperWidth;
                paperWidth = options.paperWidth || 80;
            }
            const widthNum = parseInt(String(paperWidth).replace(/[^0-9]/g, ''), 10) || 80;
            this.paperWidth = widthNum === 58 ? 58 : 80;
            // 80mm standard Font A has 48 columns (384 dots)
            // 58mm standard Font A has 32 columns (384 dots)
            this.maxCols = options.maxCols || (this.paperWidth === 58 ? 32 : 48);
            this.buffer = [];
            this.init();
        }

        /**
         * Reset printer to hardware default settings
         */
        init() {
            this.raw([0x1B, 0x40]); // ESC @
            this.pc850Selected = false;
            return this;
        }

        /**
         * Append raw bytes
         * @param {number[]|Uint8Array} bytes 
         */
        raw(bytes) {
            if (bytes && bytes.length) {
                for (let i = 0; i < bytes.length; i++) {
                    this.buffer.push(bytes[i]);
                }
            }
            return this;
        }

        /**
         * Set text alignment
         * @param {'left'|'center'|'right'} align 
         */
        align(align = 'left') {
            const map = { left: 0, center: 1, right: 2 };
            const val = map[String(align).toLowerCase()] !== undefined ? map[String(align).toLowerCase()] : 0;
            this.raw([0x1B, 0x61, val]); // ESC a n
            return this;
        }

        /**
         * Toggle Bold text
         * @param {boolean} enable 
         */
        bold(enable = true) {
            this.raw([0x1B, 0x45, enable ? 1 : 0]); // ESC E n
            return this;
        }

        /**
         * Toggle Underline
         * @param {0|1|2} mode 0 = off, 1 = 1-dot, 2 = 2-dot
         */
        underline(mode = 1) {
            this.raw([0x1B, 0x2D, mode]); // ESC - n
            return this;
        }

        /**
         * Toggle Inverse text (white text on black background)
         * @param {boolean} enable 
         */
        inverse(enable = true) {
            this.raw([0x1D, 0x42, enable ? 1 : 0]); // GS B n
            return this;
        }

        /**
         * Set character font
         * @param {'A'|'B'} font Font A (default 12x24) or Font B (9x17)
         */
        font(font = 'A') {
            const val = String(font).toUpperCase() === 'B' ? 1 : 0;
            this.raw([0x1B, 0x4D, val]); // ESC M n
            return this;
        }

        /**
         * Set font size multiplier
         * @param {number} widthMul 1 to 8
         * @param {number} heightMul 1 to 8
         */
        size(widthMul = 1, heightMul = 1) {
            const w = Math.min(Math.max(1, parseInt(widthMul, 10) || 1), 8) - 1;
            const h = Math.min(Math.max(1, parseInt(heightMul, 10) || 1), 8) - 1;
            const byteVal = (w << 4) | h;
            this.raw([0x1D, 0x21, byteVal]); // GS ! n
            return this;
        }

        doubleSize() {
            return this.size(2, 2);
        }

        normalSize() {
            return this.size(1, 1);
        }

        /**
         * Feed paper lines
         * @param {number} count Number of lines to feed (default: 1)
         */
        feed(count = 1) {
            const n = Math.max(1, parseInt(count, 10) || 1);
            this.raw([0x1B, 0x64, n]); // ESC d n
            return this;
        }

        /**
         * Print string without automatic newline
         * @param {string} str 
         */
        text(str = '') {
            if (str === null || str === undefined) str = '';
            str = String(str);
            // Replace common Unicode Indian Rupee symbol with 'Rs.' for thermal printers
            str = str.replace(/\u20B9/g, 'Rs.');

            for (let i = 0; i < str.length; i++) {
                const code = str.charCodeAt(i);
                const superscript = pc850Superscripts[code];
                if (superscript !== undefined && !this.pc850Selected) {
                    this.raw([0x1B, 0x74, 0x02]); // ESC t 2 selects PC850.
                    this.pc850Selected = true;
                }
                this.buffer.push(code <= 0x7F ? code : (superscript || 0x3F));
            }
            return this;
        }

        /**
         * Print string with newline (LF)
         * @param {string} str 
         */
        line(str = '') {
            this.text(str);
            this.raw([0x0A]); // LF
            return this;
        }

        textLine(str = '') {
            return this.line(str);
        }

        /**
         * Draw horizontal separator line across receipt width
         * @param {string} char Character repeated across line (e.g. '-', '=', '*')
         */
        separator(char = '-') {
            return this.line(char.charAt(0).repeat(this.maxCols));
        }

        doubleSeparator() {
            return this.separator('=');
        }

        /**
         * Print a decoded logo as a monochrome ESC/POS raster image.
         */
        rasterImage(image) {
            if (!image.naturalWidth || !image.naturalHeight) return this;
            const maxWidth = this.paperWidth === 58 ? 192 : 256;
            const scale = Math.min(1, maxWidth / image.naturalWidth, 96 / image.naturalHeight);
            const canvas = global.document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
            const context = canvas.getContext('2d');
            if (!context) return this;

            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
            const bytesPerRow = Math.ceil(canvas.width / 8);
            const raster = new Uint8Array(bytesPerRow * canvas.height);

            for (let row = 0; row < canvas.height; row++) {
                for (let col = 0; col < canvas.width; col++) {
                    const pixel = (row * canvas.width + col) * 4;
                    const luminance = (pixels[pixel] * 299 + pixels[pixel + 1] * 587 + pixels[pixel + 2] * 114) / 1000;
                    if (luminance < 175) {
                        raster[row * bytesPerRow + (col >> 3)] |= 0x80 >> (col % 8);
                    }
                }
            }

            this.raw([0x1D, 0x76, 0x30, 0, bytesPerRow & 0xFF, bytesPerRow >> 8, canvas.height & 0xFF, canvas.height >> 8]);
            return this.raw(raster);
        }

        /**
         * Format 2-column key-value row with automatic spaces padding
         * e.g. "Invoice No:                INV/2026/001"
         * @param {string} leftText 
         * @param {string} rightText 
         */
        row2(leftText = '', rightText = '') {
            leftText = String(leftText || '');
            rightText = String(rightText || '');
            const leftLen = leftText.length;
            const rightLen = rightText.length;
            const spacesNeeded = this.maxCols - leftLen - rightLen;

            if (spacesNeeded >= 0) {
                return this.line(leftText + ' '.repeat(spacesNeeded) + rightText);
            }

            // If text exceeds width, truncate or split
            const availLeft = Math.max(1, this.maxCols - rightLen - 1);
            return this.line(leftText.substring(0, availLeft) + ' ' + rightText);
        }

        /**
         * Format 3-column table row (Item, Qty, Total)
         * @param {string} c1 Column 1
         * @param {string} c2 Column 2
         * @param {string} c3 Column 3
         * @param {number[]} ratios Array of fractional widths [0.50, 0.22, 0.28]
         */
        row3(c1 = '', c2 = '', c3 = '', ratios = [0.50, 0.22, 0.28]) {
            c1 = String(c1 || '');
            c2 = String(c2 || '');
            c3 = String(c3 || '');

            const w1 = Math.floor(this.maxCols * ratios[0]);
            const w2 = Math.floor(this.maxCols * ratios[1]);
            const w3 = this.maxCols - w1 - w2;

            const col1 = c1.padEnd(w1).substring(0, w1);
            const col2 = c2.padStart(w2).substring(0, w2);
            const col3 = c3.padStart(w3).substring(0, w3);

            return this.line(col1 + col2 + col3);
        }

        /**
         * Formats receipt item row with word-wrapping for long product titles
         */
        itemRow(itemName, qty, rate, total, unit = '') {
            const qtyStr = `${qty} ${unit}`.trim();
            const totalStr = parseFloat(total || 0).toFixed(2);

            if (this.paperWidth === 80) {
                // 80mm table: Item (24 cols) | Qty (10 cols) | Total (14 cols)
                const wItem = this.maxCols - 24; // 24 cols for qty and total
                let name = String(itemName || '');
                const firstChunk = name.substring(0, wItem);
                this.row3(firstChunk, qtyStr, totalStr, [wItem / this.maxCols, 10 / this.maxCols, 14 / this.maxCols]);

                name = name.substring(wItem);
                while (name.length > 0) {
                    this.line(name.substring(0, wItem));
                    name = name.substring(wItem);
                }
            } else {
                // 58mm compact layout: Line 1 Item Name, Line 2 Qty x Rate = Total
                this.line(String(itemName || ''));
                const rightPart = `${qtyStr} x ${parseFloat(rate || 0).toFixed(2)} = ${totalStr}`;
                this.align('right').line(rightPart).align('left');
            }
            return this;
        }

        /**
         * Native ESC/POS 2D QR Code generator (GS ( k)
         * @param {string} data URL or text
         * @param {number} size 1 to 16 module size (default 6 for 80mm, 4 for 58mm)
         */
        qrCode(data = '', size = null) {
            if (!data) return this;
            const s = size || (this.paperWidth === 58 ? 4 : 6);
            const len = data.length + 3;
            const pL = len % 256;
            const pH = Math.floor(len / 256);

            // 1. Select Model: Model 2 (ESC/POS standard)
            this.raw([0x1D, 0x28, 0x6B, 0x04, 0x00, 0x31, 0x41, 0x32, 0x00]);

            // 2. Set Module Size
            this.raw([0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x43, s]);

            // 3. Set Error Correction Level: M (15%)
            this.raw([0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x45, 0x31]);

            // 4. Store Data into Symbol Storage Area
            this.raw([0x1D, 0x28, 0x6B, pL, pH, 0x31, 0x50, 0x30]);
            for (let i = 0; i < data.length; i++) {
                this.buffer.push(data.charCodeAt(i));
            }

            // 5. Print Symbol
            this.raw([0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x51, 0x30]);
            return this;
        }

        /**
         * Dynamic NPCI UPI QR Code builder
         * Formatted per standard: upi://pay?pa=...&pn=...&am=...&cu=INR&tn=...
         */
        upiQrCode(vpa, payeeName, amount, invoiceNo = '') {
            if (!vpa) return this;
            const amtStr = parseFloat(amount || 0).toFixed(2);
            let upiUri = `upi://pay?pa=${encodeURIComponent(vpa)}&pn=${encodeURIComponent(payeeName || 'Store')}&am=${amtStr}&cu=INR`;
            if (invoiceNo) {
                upiUri += `&tn=${encodeURIComponent('Bill ' + invoiceNo)}`;
            }

            this.align('center');
            this.bold(true).line('Scan to Pay via UPI').bold(false);
            this.qrCode(upiUri);
            this.line(`Amount: Rs. ${amtStr}`);
            this.align('left');
            return this;
        }

        /**
         * 1D Barcode (CODE 128)
         * @param {string} code 
         * @param {number} height Barcode height in dots (default: 60)
         */
        barcode(code = '', height = 60) {
            if (!code) return this;
            code = String(code);

            // GS h: Barcode height
            this.raw([0x1D, 0x68, Math.min(255, Math.max(1, height))]);
            // GS w: Barcode module width (2 dots)
            this.raw([0x1D, 0x77, 2]);
            // GS H: HRI characters printed below
            this.raw([0x1D, 0x48, 2]);
            // GS k: Print CODE128 (Format B, type 73)
            const len = code.length + 2;
            this.raw([0x1D, 0x6B, 73, len, 0x7B, 0x42]); // CODE B prefix
            for (let i = 0; i < code.length; i++) {
                this.buffer.push(code.charCodeAt(i));
            }
            return this;
        }

        /**
         * Beep internal buzzer
         */
        beep() {
            this.raw([0x1B, 0x42, 2, 2]); // ESC B 2 2
            return this;
        }

        /**
         * Automatic Paper Cut
         * @param {boolean} partial Partial cut (true) or full cut (false)
         */
        cut(partial = false) {
            this.feed(3);
            this.raw([0x1D, 0x56, partial ? 0x01 : 0x00]); // GS V
            return this;
        }

        paperCut(partial = false) {
            return this.cut(partial);
        }

        /**
         * Returns binary buffer as Uint8Array
         * @returns {Uint8Array}
         */
        build() {
            return new Uint8Array(this.buffer);
        }

        getBuffer() {
            return this.build();
        }

        getBytes() {
            return this.build();
        }

        /**
         * Returns binary data encoded as Base64 string
         * Used for Android Web Intent (RawBT), WebSocket packets, and REST payloads
         * @returns {string}
         */
        toBase64() {
            const u8 = this.build();
            let binary = '';
            const len = u8.byteLength;
            for (let i = 0; i < len; i++) {
                binary += String.fromCharCode(u8[i]);
            }
            if (typeof btoa === 'function') {
                return btoa(binary);
            } else if (typeof Buffer !== 'undefined') {
                return Buffer.from(binary, 'binary').toString('base64');
            }
            return '';
        }

        /**
         * Returns binary data as a Blob
         * @returns {Blob}
         */
        toBlob() {
            return new Blob([this.build()], { type: 'application/octet-stream' });
        }
    }

    // Export to global scope
    global.EscPosBuilder = EscPosBuilder;

})(typeof window !== 'undefined' ? window : this);
