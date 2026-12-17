(function (global) {
    'use strict';

    function kotOptions(settings) {
        return {
            printMode: (settings.DEFAULT_KOT_PRINT_MODE || 'FULL').toUpperCase(),
            autoPrintByStation: Number(settings.AUTO_PRINT_BY_STATION) > 0
        };
    }

    function kotPreviews(response, options) {
        const stationMode = options.autoPrintByStation || ['STATION', 'BOTH'].includes(options.printMode);
        const stations = stationMode && Array.isArray(response.STATION_URLS) ? response.STATION_URLS : [];
        const previews = stations.filter(station => station && station.PRINT_URL).map(station => ({
            url: station.PRINT_URL,
            label: station.STATION_NAME || station.STATION,
            station: station.STATION
        }));
        if (previews.length === 0 || options.printMode === 'BOTH') {
            previews.push({ url: response.PRINT_URL, label: 'Full KOT', station: '' });
        }
        return previews;
    }

    function openPreviews(previews) {
        const links = document.createElement('div');
        let opened = false;
        for (const preview of previews) {
            if (typeof preview.url !== 'string' || !preview.url.startsWith('/print_action/')) continue;
            if (global.open(preview.url, '_blank')) {
                opened = true;
                continue;
            }

            const link = document.createElement('a');
            link.href = preview.url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'btn btn-light btn-sm mt-1 me-1';
            link.textContent = 'Open ' + preview.label;
            links.appendChild(link);
        }

        if (links.childElementCount > 0) {
            toastr.warning(links.innerHTML, 'Tap to open the print preview', {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });
            return false;
        }
        if (!opened) toastr.error('Print preview is unavailable.', 'Printer');
        return opened;
    }

    async function print(method, data, options, previews, label) {
        const printer = global.NativePrinter;
        const sentStations = new Set();
        if (printer && printer.isConfiguredForHardware() && data) {
            try {
                const result = await printer[method](data, { ...options, showAlert: false }, {
                    onStationSent: station => sentStations.add(station)
                });
                if (result.success) {
                    toastr.success(label + (result.method === 'ANDROID_NATIVE' ? ' sent to the Android POS printer.' : ' sent to the printer.'), 'Printer');
                    return true;
                }
            } catch (error) {
                printer.showPrinterNotConnectedAlert(error);
            }
        }
        return openPreviews(previews.filter(preview => !sentStations.has(preview.station)));
    }

    global.RmsMobilePrint = { kotOptions, kotPreviews, print };
})(window);
