import { describe, expect, it } from 'vitest';
import {
    appendTerm,
    applySuggestion,
    attributeTerm,
    completionAt,
    formatQueryText,
    formatQueryValue,
    LOG_QUERY_MAX_LENGTH,
    parseLogQuery,
    queryFromFilters,
    queryLevels,
    queryServiceLabel,
    querySingleService,
    suggestionsFor,
    withLevels,
    withService,
} from '@/lib/logQuery';
import cases from '../../../../tests/Fixtures/log-search/cases.json';

const known = {
    services: ['api', 'api-admin', 'my worker'],
    attributeKeys: ['http.status_code', 'http.route', 'bad key'],
    attributeValues: ['/health', '/cart items'],
};

/** Suggest at the `|` in the text. */
function suggest(marked: string) {
    const caret = marked.indexOf('|');
    const text = marked.replace('|', '');
    const completion = completionAt(text, caret);

    return {
        text,
        completion,
        labels: completion
            ? suggestionsFor(completion, known).map((item) => item.label)
            : [],
    };
}

/** Accept the first suggestion at the `|`, and mark where the caret lands. */
function accept(marked: string): string {
    const { text, completion } = suggest(marked);
    const result = applySuggestion(
        text,
        completion!,
        suggestionsFor(completion!, known)[0],
    );

    return `${result.text.slice(0, result.caret)}|${result.text.slice(result.caret)}`;
}

describe('parseLogQuery', () => {
    // The same file LogSearchParserTest runs on the server.
    it.each(cases)('reads $query as the server does', (item) => {
        const { terms, error } = parseLogQuery(item.query);

        expect({ terms, error: error?.message ?? null }).toEqual({
            terms: item.terms,
            error: item.error,
        });
    });

    it('knows where each term and its value sit', () => {
        const text = '  -service:api  @code:>=500 boom';

        expect(
            parseLogQuery(text).tokens.map((token) => [
                text.slice(token.start, token.end),
                text.slice(token.valueStart, token.end),
            ]),
        ).toEqual([
            ['-service:api', 'api'],
            ['@code:>=500', '500'],
            ['boom', 'boom'],
        ]);
    });

    it('points at the term that is wrong and keeps the ones before it', () => {
        const text = 'service:api level:loud boom';
        const { tokens, error } = parseLogQuery(text);

        expect(tokens).toHaveLength(1);
        expect(text.slice(error!.start, error!.end)).toBe('level:loud');
    });
});

describe('writing a query', () => {
    it('quotes a value only when it has to', () => {
        expect(formatQueryValue('/a/b?c=1')).toBe('/a/b?c=1');
        expect(formatQueryValue('App\\Foo')).toBe('App\\Foo');
        expect(formatQueryValue('a b')).toBe('"a b"');
        expect(formatQueryValue('a*')).toBe('"a*"');
        expect(formatQueryValue('>5')).toBe('">5"');
        expect(formatQueryValue('')).toBe('""');
    });

    it.each([
        'plain',
        'two words',
        'say "hi"',
        'C:\\dir\\',
        'a,b',
        '*',
        '-5',
        '<script>',
        'level:error',
    ])('round-trips %s as text and as a value', (value) => {
        const [text] = parseLogQuery(formatQueryText(value)).terms;
        const [attribute] = parseLogQuery(attributeTerm('k', value)!).terms;

        expect(text).toMatchObject({
            field: 'text',
            negated: false,
            values: [{ value, wildcard: false }],
        });
        expect(attribute).toMatchObject({
            field: 'attribute',
            key: 'k',
            operator: '=',
            values: [{ value, wildcard: false }],
        });
    });

    it('offers no term for what the grammar cannot say', () => {
        expect(attributeTerm('bad key', 'x')).toBeNull();
        expect(attributeTerm('k', 'line\nbreak')).toBeNull();
        expect(attributeTerm('k', 'x', true)).toBe('-@k:x');
    });

    it('edits one field and leaves the rest as written', () => {
        const text = 'boom service:api  level:>=warn "a b" service:web';

        expect(withService(text, 'my api')).toBe(
            'boom service:"my api" level:>=warn "a b"',
        );
        expect(withService(text, null)).toBe('boom level:>=warn "a b"');
        expect(withLevels('boom', ['fatal', 'error'])).toBe(
            'boom level:error,fatal',
        );
        expect(withLevels('level:error boom', [])).toBe('boom');
    });

    it('appends a term once', () => {
        expect(appendTerm('', '@a:1')).toBe('@a:1');
        expect(appendTerm('boom ', '@a:1')).toBe('boom @a:1');
        expect(appendTerm('boom @a:1', '@a:1')).toBe('boom @a:1');
    });

    it('flips a term rather than contradicting it', () => {
        expect(appendTerm('@a:1 boom', '-@a:1')).toBe('-@a:1 boom');
        expect(appendTerm('-@a:1 boom', '@a:1')).toBe('@a:1 boom');
    });

    it('keeps the text past a syntax error when it flips a term', () => {
        expect(appendTerm('-@a:1 boom service:"oops', '@a:1')).toBe(
            '@a:1 boom service:"oops',
        );
    });

    it('refuses a query longer than the server accepts', () => {
        const long = `${'a'.repeat(LOG_QUERY_MAX_LENGTH - 6)} @a:12`;

        expect(parseLogQuery(long).error).toBeNull();
        expect(parseLogQuery(`${long}3`).error).toMatchObject({
            start: LOG_QUERY_MAX_LENGTH,
            end: LOG_QUERY_MAX_LENGTH + 1,
        });
        expect(parseLogQuery(`${long}3`).terms).toEqual([]);
    });

    it('names the service chip the same way while another term is broken', () => {
        expect(queryServiceLabel('service:"api" boom')).toBe('api');
        expect(queryServiceLabel('service:"api" "boom')).toBe('api');
    });

    it('folds the older link parameters into one query', () => {
        expect(
            queryFromFilters({
                project: null,
                service: 'my api',
                severity: ['error', 'fatal'],
                search: 'connection refused',
                query: '@a:1',
                queryError: null,
                traceId: 'ab'.repeat(16),
                spanId: null,
                from: '',
                to: '',
                cursor: null,
            }),
        ).toBe(
            `@a:1 service:"my api" level:error,fatal trace:${'ab'.repeat(16)} "connection refused"`,
        );
    });
});

describe('reading a query', () => {
    it('says which levels are kept', () => {
        const levels = (text: string) => queryLevels(parseLogQuery(text).terms);

        expect(levels('boom')).toEqual([]);
        expect(levels('level:>=warn')).toEqual(['warn', 'error', 'fatal']);
        expect(levels('level:>=warn -level:fatal')).toEqual(['warn', 'error']);
    });

    it('names the service only when there is exactly one', () => {
        const single = (text: string) =>
            querySingleService(parseLogQuery(text).terms);

        expect(single('service:api boom')).toBe('api');
        expect(single('service:api,web')).toBeNull();
        expect(single('-service:api')).toBeNull();
        expect(single('service:api*')).toBeNull();
        expect(queryServiceLabel('service:"my api"')).toBe('my api');
        expect(queryServiceLabel('service:api,web')).toBe('api,web');
        expect(queryServiceLabel('-service:api')).toBe('not api');
        expect(queryServiceLabel('boom')).toBeNull();
    });
});

describe('completion', () => {
    it('offers fields, then attributes', () => {
        expect(suggest('|').labels).toEqual([
            'service',
            'level',
            'trace',
            'span',
            '@http.status_code',
            '@http.route',
        ]);
        expect(suggest('boom sta|').labels).toEqual(['@http.status_code']);
        expect(suggest('@ro|').labels).toEqual([]);
        expect(suggest('@http.ro|').labels).toEqual(['@http.route']);
    });

    it('offers the values of the field being written', () => {
        expect(suggest('service:ap|').labels).toEqual(['api', 'api-admin']);
        expect(suggest('level:>=e|').labels).toEqual([
            'error',
            'trace',
            'debug',
        ]);
        expect(suggest('service:api,wor|').labels).toEqual(['my worker']);
        expect(suggest('@http.route:|').completion?.key).toBe('http.route');
        expect(suggest('@http.route:|').labels).toHaveLength(2);
    });

    it('stays quiet where a list cannot help', () => {
        expect(suggest('"some phr|').completion).toBeNull();
        expect(suggest('@http.status_code:>=5|').completion).toBeNull();
        expect(suggest('service:my|').labels).toEqual(['my worker']);
        expect(suggest('@http.route:/health|').labels).toEqual([]);
    });

    it('replaces only what is being written', () => {
        expect(accept('serv|')).toBe('service:|');
        expect(accept('-serv| boom')).toBe('-service:| boom');
        expect(accept('service:ap| boom')).toBe('service:api| boom');
        expect(accept('service:wor|')).toBe('service:"my worker" |');
        expect(accept('service:wor|,web')).toBe('service:"my worker"|,web');
        expect(accept('@http.route:"/cart i|')).toBe(
            '@http.route:"/cart items" |',
        );
    });
});
