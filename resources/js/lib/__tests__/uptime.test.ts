import { describe, expect, it } from 'vitest';
import {
    causeLabel,
    countFailedIntervals,
    describeBar,
    describeBars,
    describeValidation,
    displayState,
    formatDuration,
    formatInterval,
    formatResponseMs,
    formatTlsDays,
    formatUptime,
    tlsClass,
    uptimeBarLevel,
} from '@/lib/uptime';

describe('formatUptime', () => {
    it.each([
        [null, '—'],
        [undefined, '—'],
        [Number.NaN, '—'],
        [100, '100%'],
        [99.982, '99.982%'],
        [99.995, '99.995%'],
        [99.9999, '99.999%'],
        [99.9, '99.9%'],
        [99.5, '99.5%'],
        [98, '98%'],
        [0, '0%'],
    ])('formats %s as %s', (value, expected) => {
        expect(formatUptime(value)).toBe(expected);
    });

    it('never rounds a near-perfect figure up to 100%', () => {
        expect(formatUptime(99.99999)).not.toBe('100%');
    });
});

describe('formatDuration', () => {
    it.each([
        [0, '0 s'],
        [45, '45 s'],
        [60, '1 min'],
        [240, '4 min'],
        [3599, '59 min'],
        [3600, '1 h'],
        [7500, '2 h 5 min'],
        [86_400, '1 d'],
        [86_400 * 3 + 3600 * 4 + 120, '3 d 4 h'],
        [-5, '0 s'],
    ])('formats %s seconds as %s', (seconds, expected) => {
        expect(formatDuration(seconds)).toBe(expected);
    });
});

describe('formatInterval', () => {
    it.each([
        [60, 'Every minute'],
        [300, 'Every 5 minutes'],
        [30, 'Every 30 seconds'],
    ])('formats %s as %s', (seconds, expected) => {
        expect(formatInterval(seconds)).toBe(expected);
    });
});

describe('formatResponseMs', () => {
    it.each([
        [null, '—'],
        [182.4, '182 ms'],
        [1240, '1.24 s'],
    ])('formats %s as %s', (ms, expected) => {
        expect(formatResponseMs(ms)).toBe(expected);
    });
});

describe('displayState', () => {
    it('reads a paused check as paused whatever its state', () => {
        expect(displayState({ state: 'down', enabled: false })).toBe('paused');
        expect(displayState({ state: 'down', enabled: true })).toBe('down');
    });
});

describe('causeLabel', () => {
    it.each([
        ['transport', 'No response'],
        ['status', 'Error status'],
        ['validation', 'Failed assertion'],
        ['', ''],
        [null, ''],
        ['something-else', ''],
    ])('labels %s as %s', (cause, expected) => {
        expect(causeLabel(cause)).toBe(expected);
    });
});

describe('describeValidation', () => {
    it('says each assertion as a sentence', () => {
        expect(describeValidation({ type: 'contains', value: 'ok' })).toBe(
            'body contains "ok"',
        );
        expect(
            describeValidation({
                type: 'json_path',
                path: '$.status',
                value: 'healthy',
            }),
        ).toBe('$.status = "healthy"');
        expect(describeValidation({ type: 'min_size', value: '128' })).toBe(
            'body ≥ 128 bytes',
        );
        expect(describeValidation({ type: 'regex', value: '^ok$' })).toBe(
            'body matches /^ok$/',
        );
    });
});

describe('uptimeBarLevel', () => {
    it.each([
        [{ uptime: null, downSeconds: 0 }, 'none'],
        [{ uptime: 100, downSeconds: 0 }, 'ok'],
        [{ uptime: 99.98, downSeconds: 17 }, 'warn'],
        [{ uptime: 99, downSeconds: 864 }, 'warn'],
        [{ uptime: 98.5, downSeconds: 1296 }, 'error'],
        [{ uptime: 0, downSeconds: 86_400 }, 'error'],
    ] as const)('reads %o as %s', (bar, expected) => {
        expect(uptimeBarLevel(bar)).toBe(expected);
    });
});

describe('describeBar', () => {
    it('names the day, the uptime and the downtime', () => {
        const text = describeBar({
            date: '2026-12-14',
            uptime: 99.861,
            downSeconds: 120,
        });

        expect(text).toContain('14');
        expect(text).toContain('99.861%');
        expect(text).toContain('down 2 min');
    });

    it('says when nobody watched', () => {
        expect(
            describeBar({ date: '2026-12-14', uptime: null, downSeconds: 0 }),
        ).toContain('no data');
    });
});

describe('TLS days', () => {
    it.each([
        [null, 'text-muted-foreground', '—'],
        [41, 'text-muted-foreground', '41 d'],
        [14, 'text-severity-warn', '14 d'],
        [3, 'text-severity-error', '3 d'],
        [0, 'text-severity-error', 'today'],
        [-2, 'text-severity-error', 'expired'],
    ])('%s days is %s and reads %s', (days, colour, text) => {
        expect(tlsClass(days)).toBe(colour);
        expect(formatTlsDays(days)).toBe(text);
    });
});

describe('describeBars', () => {
    it('names each day that lost time and counts the days nobody watched', () => {
        const label = describeBars([
            { date: '2026-12-15', uptime: null, downSeconds: 0 },
            { date: '2026-12-16', uptime: 100, downSeconds: 0 },
            { date: '2026-12-17', uptime: 97.8, downSeconds: 1901 },
        ]);

        expect(label).toContain(
            'Daily uptime over 3 days: 1 day with downtime',
        );
        expect(label).toContain('97.8% · down 31 min');
        expect(label).toContain('1 day without data');
        expect(label.split('; ')).toHaveLength(3);
    });

    it('is one clause when nothing happened', () => {
        expect(
            describeBars([{ date: '2026-12-16', uptime: 100, downSeconds: 0 }]),
        ).toBe('Daily uptime over 1 day: no downtime');
    });
});

describe('countFailedIntervals', () => {
    it('counts an interval once however many regions failed in it', () => {
        expect(
            countFailedIntervals([
                { failures: [60, 120] },
                { failures: [120, 180] },
                { failures: [120] },
            ]),
        ).toBe(3);
        expect(countFailedIntervals([])).toBe(0);
    });
});

it('reads an inherited key as an unknown cause', () => {
    expect(causeLabel('constructor')).toBe('');
});
