/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

/**
 * Computes the open status in the browser, in the store timezone, from the data of StoreInfoOpenStatus.
 * Shared by Luma (RequireJS) and Hyvä (window.siteationOpenStatus).
 *
 * In developer mode ?open_status_now=2026-12-24T17:40 fakes the current date and time of the store.
 */
(function (root, factory) {
    'use strict';

    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else {
        root.siteationOpenStatus = factory();
    }
}(this, function () {
    'use strict';

    var MINUTES_PER_DAY = 1440;

    function pad(value) {
        return ('0' + value).slice(-2);
    }

    function toUtcDate(date) {
        var parts = date.split('-').map(Number);

        return new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
    }

    function addDays(date, days) {
        var result = toUtcDate(date);

        result.setUTCDate(result.getUTCDate() + days);

        return result.toISOString().slice(0, 10);
    }

    return function (config) {
        var exceptions = config.exceptions || {},
            storeClock = null;

        function rangesFor(date) {
            return Object.prototype.hasOwnProperty.call(exceptions, date)
                ? exceptions[date].ranges
                : (config.week[toUtcDate(date).getUTCDay()] || []);
        }

        function dayName(date) {
            return new Intl.DateTimeFormat(config.locale, {weekday: 'long', timeZone: 'UTC'}).format(toUtcDate(date));
        }

        function formatTime(minutes) {
            // A range that runs to the end of the day closes at 24:00, not at 0:00
            var hours = minutes === MINUTES_PER_DAY ? 24 : Math.floor(minutes / 60) % 24,
                rest = minutes % 60;

            if (config.timeFormat === 'be') {
                return rest ? hours + 'u' + pad(rest) : hours + 'u';
            }

            return pad(hours) + ':' + pad(rest);
        }

        function phrase(key) {
            var text = config.phrases[key] || '',
                i;

            for (i = 1; i < arguments.length; i++) {
                text = text.split('%' + i).join(arguments[i]);
            }

            return text;
        }

        // The *_one sentence is used for exactly one minute, so it never reads "1 minutes"
        function countPhrase(key, minutes, value) {
            return phrase(minutes === 1 ? key + '_one' : key, String(minutes), value);
        }

        function debugNow() {
            var match;

            if (!config.debug) {
                return null;
            }

            match = (new URLSearchParams(window.location.search).get('open_status_now') || '')
                .match(/^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})$/);

            return match ? {date: match[1], minutes: Number(match[2]) * 60 + Number(match[3])} : null;
        }

        function storeNow() {
            var parts = {};

            storeClock = storeClock || new Intl.DateTimeFormat('en-US', {
                timeZone: config.timezone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            });
            storeClock.formatToParts(new Date()).forEach(function (part) {
                parts[part.type] = part.value;
            });

            return {
                date: parts.year + '-' + parts.month + '-' + parts.day,
                minutes: (Number(parts.hour) % 24) * 60 + Number(parts.minute)
            };
        }

        function firstOpening(ranges, offset, minutes) {
            var i;

            for (i = 0; i < ranges.length; i++) {
                if (offset > 0 || ranges[i][0] > minutes) {
                    return ranges[i];
                }
            }

            return null;
        }

        /**
         * @returns {{state: string, message: string, next: number}} next is the minutes until the sentence changes
         */
        function computeStatus(now) {
            var today = rangesFor(now.date),
                minutesToMidnight = MINUTES_PER_DAY - now.minutes,
                todayException = exceptions[now.date],
                offset, date, opening, start, until, next, left, i;

            for (i = 0; i < today.length; i++) {
                if (now.minutes < today[i][0] || now.minutes >= today[i][1]) {
                    continue;
                }

                left = today[i][1] - now.minutes;
                if (left <= config.closingSoon) {
                    return {state: 'closing', message: countPhrase('closes_in', left, formatTime(today[i][1])), next: 1};
                }

                return {state: 'open', message: phrase('open', formatTime(today[i][1])), next: left - config.closingSoon};
            }

            for (offset = 0; offset <= config.lookahead; offset++) {
                date = offset === 0 ? now.date : addDays(now.date, offset);
                opening = firstOpening(rangesFor(date), offset, now.minutes);
                if (!opening) {
                    continue;
                }

                start = opening[0];
                until = offset === 0
                    ? start - now.minutes
                    : minutesToMidnight + (offset - 1) * MINUTES_PER_DAY + start;
                if (until <= config.countdown) {
                    return {state: 'opening', message: countPhrase('opens_in', until), next: 1};
                }

                next = Math.min(until - config.countdown, minutesToMidnight);
                if (offset === 0) {
                    return {state: 'closed', message: phrase('opens_today', formatTime(start)), next: next};
                }

                // Today is a closed exception, such as a holiday
                if (todayException && todayException.ranges.length === 0) {
                    return {
                        state: 'closed',
                        message: phrase('closed_exception', formatTime(start), dayName(date), todayException.label),
                        next: next
                    };
                }

                if (offset === 1) {
                    return {state: 'closed', message: phrase('opens_tomorrow', formatTime(start)), next: next};
                }

                return {state: 'closed', message: phrase('opens_on', formatTime(start), dayName(date)), next: next};
            }

            return {state: 'closed', message: '', next: minutesToMidnight};
        }

        return {
            compute: function () {
                return computeStatus(debugNow() || storeNow());
            },

            /**
             * Milliseconds until the minute the sentence changes, at most 15 minutes (sleep, clock changes)
             */
            delay: function (result) {
                var toNextMinute = 60000 - (Date.now() % 60000);

                return Math.min(Math.max(result.next - 1, 0) * 60000 + toNextMinute, 15 * 60000) + 250;
            }
        };
    };
}));
