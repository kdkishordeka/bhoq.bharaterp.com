/**
 * DulonERP RMS print queue worker.
 *
 * The worker intentionally runs in an authenticated RMS browser session. The
 * server remains the source of truth for queue ownership, document payloads,
 * leases, retries, and audit state; this client only performs the device print
 * and reports the outcome.
 */
(function (global) {
    'use strict';

    class RmsPrintWorker {
        constructor(options = {}) {
            this.apiRoot = String(options.apiRoot || '/api/rms_order').replace(/\/$/, '');
            this.stationCode = String(options.stationCode || '').trim().toUpperCase();
            this.terminalId = String(options.terminalId || RmsPrintWorker.getTerminalId()).trim().slice(0, 120);
            this.intervalMs = Math.max(2000, Math.min(60000, parseInt(options.intervalMs, 10) || 5000));
            this.batchSize = Math.max(1, Math.min(10, parseInt(options.batchSize, 10) || 2));
            this.printer = options.printer || global.NativePrinter;
            this.running = false;
            this.busy = false;
            this.timer = null;
            this.state = 'STOPPED';
            this.lastError = '';
            this.onState = typeof options.onState === 'function' ? options.onState : function () {};
            this.onJob = typeof options.onJob === 'function' ? options.onJob : function () {};
        }

        static getTerminalId() {
            const key = 'dulon_rms_print_terminal_id';
            try {
                if (global.localStorage) {
                    const stored = String(global.localStorage.getItem(key) || '').trim();
                    if (stored) return stored;
                    const random = (global.crypto && typeof global.crypto.randomUUID === 'function')
                        ? global.crypto.randomUUID().replace(/-/g, '')
                        : Math.random().toString(36).slice(2) + Date.now().toString(36);
                    const generated = ('WEB-' + random).slice(0, 120);
                    global.localStorage.setItem(key, generated);
                    return generated;
                }
            } catch (error) {
                // A non-persistent terminal ID is still safe; the server lease
                // and authenticated user remain authoritative.
            }
            return 'WEB-' + Math.random().toString(36).slice(2, 14);
        }

        configure(options = {}) {
            if (options.stationCode !== undefined) this.stationCode = String(options.stationCode || '').trim().toUpperCase();
            if (options.terminalId !== undefined) this.terminalId = String(options.terminalId || '').trim().slice(0, 120);
            if (options.intervalMs !== undefined) this.intervalMs = Math.max(2000, Math.min(60000, parseInt(options.intervalMs, 10) || 5000));
            if (options.batchSize !== undefined) this.batchSize = Math.max(1, Math.min(10, parseInt(options.batchSize, 10) || 2));
            return this;
        }

        getHeaders() {
            let headers = {};
            try {
                if (typeof global.RMS_HEADERS === 'function') headers = global.RMS_HEADERS() || {};
                else if (global.RMS_HEADERS && typeof global.RMS_HEADERS === 'object') headers = global.RMS_HEADERS;
            } catch (error) {
                headers = {};
            }
            headers = Object.assign({}, headers, { Accept: 'application/json' });
            return headers;
        }

        setState(state, details = {}) {
            this.state = state;
            try {
                this.onState(Object.assign({
                    state: state,
                    stationCode: this.stationCode,
                    terminalId: this.terminalId,
                    lastError: this.lastError
                }, details));
            } catch (error) {
                // Status rendering must never stop the print worker.
            }
        }

        async post(endpoint, data, requirePositive = false) {
            const body = new URLSearchParams();
            Object.keys(data || {}).forEach((key) => body.append(key, data[key] == null ? '' : String(data[key])));
            const response = await fetch(this.apiRoot + '/' + endpoint, {
                method: 'POST',
                headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, this.getHeaders()),
                credentials: 'same-origin',
                cache: 'no-store',
                body: body.toString()
            });
            const json = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error('Print queue request failed (HTTP ' + response.status + ').');
            if (parseInt(json.SUCCESS, 10) < 0) throw new Error(json.MESSAGE || json.MASSAGE || 'Print queue authorization failed.');
            if (requirePositive && parseInt(json.SUCCESS, 10) <= 0) throw new Error(json.MESSAGE || json.MASSAGE || 'Print queue operation failed.');
            return json;
        }

        start() {
            if (this.running) return this;
            this.running = true;
            this.lastError = '';
            this.setState('STARTING');
            this.tick();
            return this;
        }

        stop() {
            this.running = false;
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }
            this.setState('STOPPED');
            return this;
        }

        scheduleNext() {
            if (!this.running) return;
            if (this.timer) clearTimeout(this.timer);
            this.timer = setTimeout(() => this.tick(), this.intervalMs);
        }

        async tick() {
            if (!this.running || this.busy) return;
            this.busy = true;
            try {
                this.setState('POLLING');
                const claim = await this.post('print_jobs_claim', {
                    STATION_CODE: this.stationCode,
                    TERMINAL_ID: this.terminalId,
                    LIMIT: this.batchSize
                });
                const jobs = claim && Array.isArray(claim.RS) ? claim.RS : [];
                this.lastError = '';
                if (jobs.length === 0) {
                    this.setState('IDLE');
                } else {
                    this.setState('PRINTING', { count: jobs.length });
                    for (const job of jobs) await this.processJob(job);
                    if (this.running) this.setState('IDLE', { count: jobs.length });
                }
            } catch (error) {
                this.lastError = RmsPrintWorker.errorMessage(error);
                this.setState('ERROR');
            } finally {
                this.busy = false;
                this.scheduleNext();
            }
        }

        async processJob(job) {
            const jobId = parseInt(job && (job.ID || job.JOB_ID), 10) || 0;
            let status = 'SENT';
            let errorMessage = '';
            try {
                if (!jobId) throw new Error('Claimed print job has no ID.');
                const payloadResponse = await this.post('print_job_payload', {
                    JOB_ID: jobId,
                    TERMINAL_ID: this.terminalId
                }, true);
                const envelope = payloadResponse && payloadResponse.RS ? payloadResponse.RS : {};
                const printData = envelope.PRINT_DATA;
                const docType = String((envelope.JOB && envelope.JOB.DOC_TYPE) || job.DOC_TYPE || '').toUpperCase();
                if (!printData) throw new Error('Print payload is empty.');
                if (!this.printer) throw new Error('Native printer subsystem is not loaded.');

                const settings = typeof this.printer.getSettings === 'function' ? this.printer.getSettings() : {};
                const options = Object.assign({}, settings, {
                    interface: settings.interface || 'auto',
                    connectionType: settings.connectionType || undefined,
                    printerName: settings.windowsPrinterName || '',
                    station: String(job.STATION_CODE || '').trim().toUpperCase(),
                    showAlert: false
                });
                if (options.connectionType !== 'NETWORK_IP' && !['network', 'network_ip'].includes(options.interface)) {
                    delete options.networkIp;
                }

                let result;
                if (docType === 'KOT') {
                    result = await this.printer.printKot(printData, options);
                } else if (docType === 'TOKEN') {
                    result = await this.printer.printOrderToken(printData, options);
                } else if (docType === 'BILL' || docType === 'INVOICE') {
                    result = await this.printer.printRmsBill(printData, options);
                } else {
                    throw new Error('Unsupported print document type: ' + (docType || 'UNKNOWN') + '.');
                }
                if (!result || result.success !== true) {
                    throw new Error('No hardware print was sent. Check the terminal printer settings and retry the job.');
                }
            } catch (error) {
                status = 'FAILED';
                errorMessage = RmsPrintWorker.errorMessage(error);
            }

            try {
                await this.post('print_job_update', {
                    JOB_ID: jobId,
                    SUCCESS: status === 'SENT' ? 1 : 0,
                    ERROR: errorMessage,
                    TERMINAL_ID: this.terminalId
                }, true);
            } catch (updateError) {
                if (!errorMessage) errorMessage = RmsPrintWorker.errorMessage(updateError);
                status = 'FAILED';
            }

            try {
                this.onJob({
                    job: job,
                    status: status,
                    error: errorMessage
                });
            } catch (callbackError) {
                // Job completion has already been recorded; ignore UI callback errors.
            }
        }

        static errorMessage(error) {
            if (!error) return 'Unknown print error.';
            return String(error.message || error).slice(0, 500);
        }
    }

    global.RmsPrintWorker = RmsPrintWorker;
})(typeof window !== 'undefined' ? window : this);
