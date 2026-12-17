(function (global) {
    'use strict';

    function timestamp(value) {
        const number = Number(value);
        if (!Number.isFinite(number) || number <= 0) return 0;
        return Math.floor(number > 9999999999 ? number / 1000 : number);
    }

    function createdOn(order) {
        return timestamp(order.CREATE_ON) || timestamp(order.LONGDATE);
    }

    function format(seconds, timeZone) {
        const date = new Date(seconds * 1000);
        if (!seconds || !Number.isFinite(date.getTime())) return '-';
        return date.toLocaleString('en-IN', {
            timeZone, day: '2-digit', month: '2-digit', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
        });
    }

    global.RmsOrderTime = { timestamp, createdOn, format };
})(window);
