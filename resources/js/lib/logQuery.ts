import { SEVERITY_LEVELS } from '@/lib/logs';
import type { LogFilters, SeverityLevel } from '@/types';

/**
 * The log viewer's query language, in the browser.
 *
 * The server's parser (`App\Services\Logs\LogSearchParser`) is the authority;
 * this twin exists so the field can colour what it understood, refuse a bad
 * query before it is sent, and let a chip edit one term of the text. Both run
 * `tests/Fixtures/log-search/cases.json`: change one parser, change both.
 */

export type LogQueryField =
    'text' | 'service' | 'level' | 'trace' | 'span' | 'attribute';

export type LogQueryValue = { value: string; wildcard: boolean };

export type LogQueryTerm = {
    field: LogQueryField;
    /** The attribute key, for an attribute term. */
    key: string | null;
    operator: '=' | '>' | '>=' | '<' | '<=';
    values: LogQueryValue[];
    negated: boolean;
};

/** A term and where it sits in the text. */
export type LogQueryToken = {
    term: LogQueryTerm;
    start: number;
    end: number;
    /** Where the value begins: past the minus, the field and the operator. */
    valueStart: number;
};

export type ParsedLogQuery = {
    tokens: LogQueryToken[];
    terms: LogQueryTerm[];
    error: { message: string; start: number; end: number } | null;
};

export const LOG_QUERY_MAX_LENGTH = 1000;

const MAX_TERMS = 20;

const FIELDS: Record<string, LogQueryField> = {
    service: 'service',
    level: 'level',
    severity: 'level',
    trace: 'trace',
    trace_id: 'trace',
    span: 'span',
    span_id: 'span',
};

class SyntaxProblem extends Error {}

/** Match a sticky expression at one position. */
function matchAt(pattern: RegExp, text: string, at: number) {
    pattern.lastIndex = at;

    return pattern.exec(text);
}

const onlyStars = (value: string) => /^\**$/.test(value);

/** Read one value, quoted or bare; `stops` ends a bare one. */
function readValue(
    text: string,
    at: number,
    stops: RegExp,
): { value: LogQueryValue; end: number } {
    if (text[at] !== '"') {
        const raw = matchAt(stops, text, at)?.[0] ?? '';

        return {
            value: { value: raw, wildcard: raw.includes('*') },
            end: at + raw.length,
        };
    }

    const quoted = matchAt(/"((?:[^"\\]|\\.)*)"/sy, text, at);

    if (!quoted) {
        throw new SyntaxProblem('A quote is never closed.');
    }

    return {
        value: {
            value: quoted[1].replace(/\\(["\\])/g, '$1'),
            wildcard: false,
        },
        end: at + quoted[0].length,
    };
}

function readField(
    text: string,
    at: number,
): { field: LogQueryField; key: string | null; end: number } {
    const attribute = matchAt(/@([^ \t\r\n:"]+):/y, text, at);

    if (attribute) {
        return {
            field: 'attribute',
            key: attribute[1],
            end: at + attribute[0].length,
        };
    }

    const named = matchAt(/([A-Za-z_]+):/y, text, at);
    const name = named?.[1].toLowerCase() ?? '';

    if (named && Object.hasOwn(FIELDS, name)) {
        return { field: FIELDS[name], key: null, end: at + named[0].length };
    }

    return { field: 'text', key: null, end: at };
}

function hexId(value: string, name: string, width: number): string {
    if (value.length !== width || !/^[0-9a-f]+$/i.test(value)) {
        throw new SyntaxProblem(`${name}: takes a ${width}-character hex id.`);
    }

    return value.toLowerCase();
}

/** Check the values against what their field can hold, normalising them. */
function checkValues(
    field: LogQueryField,
    name: string,
    operator: LogQueryTerm['operator'],
    values: LogQueryValue[],
): LogQueryValue[] {
    if (operator !== '=') {
        if (field !== 'level' && field !== 'attribute') {
            throw new SyntaxProblem(
                'Only level and @attributes can be compared.',
            );
        }

        if (values.length > 1) {
            throw new SyntaxProblem('A comparison takes one value.');
        }

        if (
            field === 'attribute' &&
            !/^-?[0-9]+(\.[0-9]+)?$/.test(values[0].value)
        ) {
            throw new SyntaxProblem(`${name}: needs a number to compare with.`);
        }
    }

    const literal = (normalize: (value: string) => string) =>
        values.map(({ value }) => ({
            value: normalize(value),
            wildcard: false,
        }));

    switch (field) {
        case 'level':
            return literal((value) => {
                const lower = value.toLowerCase();
                const level = lower === 'warning' ? 'warn' : lower;

                if (!SEVERITY_LEVELS.includes(level as SeverityLevel)) {
                    throw new SyntaxProblem(
                        `${name}: takes trace, debug, info, warn, error or fatal.`,
                    );
                }

                return level;
            });
        case 'trace':
            return literal((value) => hexId(value, name, 32));
        case 'span':
            return literal((value) => hexId(value, name, 16));
        default:
            return values;
    }
}

/** Read the term at `start`. A null token is an empty `""`, which says nothing. */
function readTerm(
    text: string,
    start: number,
): { token: LogQueryToken | null; end: number } {
    const negated = matchAt(/-[^- \t\r\n]/y, text, start) !== null;
    const {
        field,
        key,
        end: fieldEnd,
    } = readField(text, start + (negated ? 1 : 0));

    if (field === 'text') {
        const { value, end } = readValue(text, fieldEnd, /[^ \t\r\n]*/y);

        if (value.value === '') {
            return { token: null, end };
        }

        const term: LogQueryTerm = {
            field,
            key,
            operator: '=',
            // A lone `*` can only mean itself in a body search.
            values: [
                {
                    value: value.value,
                    wildcard: value.wildcard && !onlyStars(value.value),
                },
            ],
            negated,
        };

        return { token: { term, start, end, valueStart: fieldEnd }, end };
    }

    const name = field === 'attribute' ? `@${key}` : field;
    const sign = matchAt(/[<>]=?/y, text, fieldEnd)?.[0] ?? '';
    const operator = (sign || '=') as LogQueryTerm['operator'];
    const valueStart = fieldEnd + sign.length;
    const values: LogQueryValue[] = [];

    let at = valueStart;

    for (;;) {
        const quoted = text[at] === '"';
        const { value, end } = readValue(text, at, /[^ \t\r\n,]*/y);

        if (value.value === '' && !quoted) {
            throw new SyntaxProblem(`${name}: needs a value.`);
        }

        values.push(value);
        at = end;

        if (text[at] !== ',') {
            break;
        }

        at += 1;
    }

    const term: LogQueryTerm = {
        field,
        key,
        operator,
        values: checkValues(field, name, operator, values),
        negated,
    };

    return { token: { term, start, end: at, valueStart }, end: at };
}

/**
 * Read a query. On an error the tokens before it are kept, so the field can go
 * on colouring what it understood while the rest is still being typed.
 */
export function parseLogQuery(text: string): ParsedLogQuery {
    const parsed = parseTerms(text);

    // The server refuses a longer query before it parses it. The field's
    // `maxlength` stops typing past it, but a chip or a row's attribute can
    // still append its way over, and that has to be refused here, not sent.
    if (parsed.error === null && text.length > LOG_QUERY_MAX_LENGTH) {
        return {
            tokens: parsed.tokens,
            terms: [],
            error: {
                message: `A query can be at most ${LOG_QUERY_MAX_LENGTH} characters.`,
                start: LOG_QUERY_MAX_LENGTH,
                end: text.length,
            },
        };
    }

    return parsed;
}

function parseTerms(text: string): ParsedLogQuery {
    const tokens: LogQueryToken[] = [];
    let at = 0;

    const failed = (message: string): ParsedLogQuery => ({
        tokens,
        terms: [],
        error: { message, start: at, end: wordAt(text, at).end },
    });

    for (;;) {
        at += matchAt(/[ \t\r\n]*/y, text, at)?.[0].length ?? 0;

        if (at >= text.length) {
            return {
                tokens,
                terms: tokens.map((token) => token.term),
                error: null,
            };
        }

        try {
            const { token, end } = readTerm(text, at);

            if (token && tokens.length === MAX_TERMS) {
                return failed(`A query can hold ${MAX_TERMS} terms.`);
            }

            if (token) {
                tokens.push(token);
            }

            at = end;
        } catch (problem) {
            if (problem instanceof SyntaxProblem) {
                return failed(problem.message);
            }

            throw problem;
        }
    }
}

/* Writing queries ---------------------------------------------------------- */

const quote = (value: string) => `"${value.replace(/["\\]/g, '\\$&')}"`;

/** A value as it has to be typed after `field:` to mean itself. */
export function formatQueryValue(value: string): string {
    return /^[^\s",*<>][^\s,*]*$/.test(value) ? value : quote(value);
}

/** A body search for exactly this text: bare when it reads as one plain word. */
export function formatQueryText(value: string): string {
    const { terms } = parseLogQuery(value);

    return terms.length === 1 &&
        terms[0].field === 'text' &&
        !terms[0].negated &&
        !terms[0].values[0].wildcard &&
        terms[0].values[0].value === value
        ? value
        : quote(value);
}

/**
 * The term that keeps (or drops) lines whose attribute has this value.
 *
 * Null when the query bar could not say it: a key the grammar has no quoting
 * for, or a value that is a payload rather than something to filter by.
 */
export function attributeTerm(
    key: string,
    value: string,
    negated = false,
): string | null {
    if (/[\s:"]/.test(key) || /[\r\n]/.test(value) || value.length > 200) {
        return null;
    }

    return `${negated ? '-' : ''}@${key}:${formatQueryValue(value)}`;
}

/**
 * Add a term to a query. One already there is left alone, and its opposite is
 * replaced: "only this" followed by "hide this" would match nothing.
 */
export function appendTerm(text: string, term: string): string {
    const opposite = term.startsWith('-') ? term.slice(1) : `-${term}`;
    const tokens = parseLogQuery(text).tokens;
    const written = (token: LogQueryToken) =>
        text.slice(token.start, token.end);

    if (tokens.some((token) => written(token) === term)) {
        return text;
    }

    // Spliced into the text rather than rebuilt from the tokens: after a
    // syntax error the tokens stop, and the rest of the text is still the
    // reader's.
    const replaced = tokens.find((token) => written(token) === opposite);

    return replaced
        ? text.slice(0, replaced.start) + term + text.slice(replaced.end)
        : `${text.trim()} ${term}`.trim();
}

/**
 * Replace everything a query says about one field with one term, in place.
 *
 * What the service chip and the severity legend do: they own a field, and the
 * rest of the text is the reader's and is left as written.
 */
export function replaceField(
    text: string,
    field: LogQueryField,
    term: string | null,
): string {
    const parts: string[] = [];
    let pending = term;

    for (const token of parseLogQuery(text).tokens) {
        if (token.term.field !== field) {
            parts.push(text.slice(token.start, token.end));
        } else if (pending !== null) {
            parts.push(pending);
            pending = null;
        }
    }

    if (pending !== null) {
        parts.push(pending);
    }

    return parts.join(' ');
}

export function withService(text: string, service: string | null): string {
    return replaceField(
        text,
        'service',
        service === null ? null : `service:${formatQueryValue(service)}`,
    );
}

export function withLevels(text: string, levels: SeverityLevel[]): string {
    const ordered = SEVERITY_LEVELS.filter((level) => levels.includes(level));

    return replaceField(
        text,
        'level',
        ordered.length === 0 ? null : `level:${ordered.join(',')}`,
    );
}

/**
 * One query out of everything the page was opened with.
 *
 * Links from elsewhere in the app still arrive as `service=`, `severity[]=`,
 * `search=` and `trace_id=`; the bar shows them as the query they amount to.
 */
export function queryFromFilters(filters: LogFilters): string {
    const terms = [filters.query ?? ''];

    if (filters.service) {
        terms.push(`service:${formatQueryValue(filters.service)}`);
    }

    if (filters.severity.length > 0) {
        terms.push(`level:${filters.severity.join(',')}`);
    }

    if (filters.traceId) {
        terms.push(`trace:${filters.traceId}`);
    }

    if (filters.spanId) {
        terms.push(`span:${filters.spanId}`);
    }

    if (filters.search) {
        terms.push(formatQueryText(filters.search));
    }

    return terms.filter((term) => term !== '').join(' ');
}

/* Reading queries ---------------------------------------------------------- */

function allowsLevel(term: LogQueryTerm, level: SeverityLevel): boolean {
    const rank = SEVERITY_LEVELS.indexOf(level);

    const matches = term.values.some(({ value }) => {
        const bound = SEVERITY_LEVELS.indexOf(value as SeverityLevel);

        switch (term.operator) {
            case '>':
                return rank > bound;
            case '>=':
                return rank >= bound;
            case '<':
                return rank < bound;
            case '<=':
                return rank <= bound;
            default:
                return rank === bound;
        }
    });

    return matches !== term.negated;
}

/** The levels a query keeps, for the legend; empty when it does not say. */
export function queryLevels(terms: LogQueryTerm[]): SeverityLevel[] {
    const levels = terms.filter((term) => term.field === 'level');

    return levels.length === 0
        ? []
        : SEVERITY_LEVELS.filter((level) =>
              levels.every((term) => allowsLevel(term, level)),
          );
}

/** The one service a query reads, or null when it names none or several. */
export function querySingleService(terms: LogQueryTerm[]): string | null {
    const services = terms.filter((term) => term.field === 'service');
    const [only] = services;

    return services.length === 1 &&
        !only.negated &&
        only.values.length === 1 &&
        !only.values[0].wildcard
        ? only.values[0].value
        : null;
}

/** What the service chip says: the one service, or the terms as written. */
export function queryServiceLabel(text: string): string | null {
    // The tokens, not `terms`: those are empty while another term is broken,
    // and the chip must not change its spelling because of an unrelated typo.
    const { tokens } = parseLogQuery(text);
    const services = tokens.filter((token) => token.term.field === 'service');

    if (services.length === 0) {
        return null;
    }

    return (
        querySingleService(services.map((token) => token.term)) ??
        services
            .map(
                (token) =>
                    (token.term.negated ? 'not ' : '') +
                    text.slice(token.valueStart, token.end),
            )
            .join(' ')
    );
}

/* Completion --------------------------------------------------------------- */

/** The whitespace-separated word around a position, quotes respected. */
function wordAt(
    text: string,
    position: number,
): { start: number; end: number } {
    let at = 0;

    for (;;) {
        while (at < text.length && /[ \t\r\n]/.test(text[at])) {
            at += 1;
        }

        const start = at;

        if (start > position || start >= text.length) {
            return { start: position, end: position };
        }

        let quoted = false;

        while (at < text.length && (quoted || !/[ \t\r\n]/.test(text[at]))) {
            if (quoted && text[at] === '\\') {
                at += 1;
            } else if (text[at] === '"') {
                // A quote only opens where a value can begin.
                quoted =
                    !quoted && (at === start || /[-:,<>=]/.test(text[at - 1]));
            }

            at += 1;
        }

        at = Math.min(at, text.length);

        if (position <= at) {
            return { start, end: at };
        }
    }
}

/** What the caret is in the middle of writing, and the range it would replace. */
export type LogQueryCompletion = {
    /** Null while the field itself is being typed. */
    field: Exclude<LogQueryField, 'text'> | null;
    key: string | null;
    prefix: string;
    start: number;
    end: number;
};

export function completionAt(
    text: string,
    caret: number,
): LogQueryCompletion | null {
    const word = wordAt(text, caret);
    const before = text.slice(word.start, caret);
    const minus = before.startsWith('-') ? 1 : 0;
    const { field, key, end: fieldEnd } = readField(before, minus);

    if (field === 'text') {
        // Inside a phrase there is nothing to complete.
        return before[minus] === '"'
            ? null
            : {
                  field: null,
                  key: null,
                  prefix: before.slice(minus),
                  start: word.start + minus,
                  end: word.end,
              };
    }

    const sign = matchAt(/[<>]=?/y, before, fieldEnd)?.[0] ?? '';

    // A comparison against an attribute wants a number, which no list offers.
    if (sign !== '' && field !== 'level') {
        return null;
    }

    const valuesStart = fieldEnd + sign.length;
    const start = Math.max(valuesStart, before.lastIndexOf(',') + 1);
    const comma = text.slice(caret, word.end).indexOf(',');

    return {
        field,
        key,
        prefix: before.slice(start).replace(/^"/, ''),
        start: word.start + start,
        end: comma === -1 ? word.end : caret + comma,
    };
}

export type LogQuerySuggestion = {
    label: string;
    /** What the field is for; absent on a value. */
    detail?: string;
    /** Set on a severity, so it can wear its colour. */
    level?: SeverityLevel;
    /** The text that replaces the completion's range. */
    insert: string;
};

const FIELD_SUGGESTIONS: LogQuerySuggestion[] = [
    { label: 'service', detail: 'who wrote the line', insert: 'service:' },
    { label: 'level', detail: 'how bad it is', insert: 'level:' },
    { label: 'trace', detail: 'one request, by trace id', insert: 'trace:' },
    { label: 'span', detail: 'one step of it, by span id', insert: 'span:' },
];

const SUGGESTION_LIMIT = 8;

/** Those containing the prefix, the ones starting with it first. */
function matching<T>(items: T[], name: (item: T) => string, prefix: string) {
    const wanted = prefix.toLowerCase();
    const found = items.filter((item) =>
        name(item).toLowerCase().includes(wanted),
    );
    const leads = (item: T) => name(item).toLowerCase().startsWith(wanted);

    return [
        ...found.filter(leads),
        ...found.filter((item) => !leads(item)),
    ].slice(0, SUGGESTION_LIMIT);
}

export function suggestionsFor(
    completion: LogQueryCompletion,
    known: {
        services: string[];
        attributeKeys: string[];
        /** The values of the key being completed. */
        attributeValues: string[];
    },
): LogQuerySuggestion[] {
    const { field, prefix } = completion;

    if (field === null) {
        const attributes = known.attributeKeys
            .filter((key) => attributeTerm(key, 'x') !== null)
            .map((key) => ({
                label: `@${key}`,
                insert: `@${key}:`,
            }));

        // `@` asks for attributes; a bare `status` still finds `@http.status_code`.
        return prefix.startsWith('@')
            ? matching(attributes, (item) => item.label, prefix)
            : matching<LogQuerySuggestion>(
                  [...FIELD_SUGGESTIONS, ...attributes],
                  (item) => item.label.replace(/^@/, ''),
                  prefix,
              );
    }

    const values: string[] = {
        service: known.services,
        level: SEVERITY_LEVELS as string[],
        attribute: known.attributeValues,
        trace: [],
        span: [],
    }[field];

    const suggestions = matching(values, (value) => value, prefix).map(
        (value) => ({
            label: value,
            insert: formatQueryValue(value),
            ...(field === 'level' ? { level: value as SeverityLevel } : {}),
        }),
    );

    // The value is already written out in full: nothing left to offer.
    return suggestions.length === 1 && suggestions[0].label === prefix
        ? []
        : suggestions;
}

/** Put a suggestion into the text, and say where the caret goes. */
export function applySuggestion(
    text: string,
    completion: LogQueryCompletion,
    suggestion: LogQuerySuggestion,
): { text: string; caret: number } {
    const after = text.slice(completion.end);
    // A finished value is followed by a space, ready for the next term.
    const gap = completion.field !== null && !/^[\s,]/.test(after) ? ' ' : '';
    const head = text.slice(0, completion.start) + suggestion.insert + gap;

    return { text: head + after, caret: head.length };
}
