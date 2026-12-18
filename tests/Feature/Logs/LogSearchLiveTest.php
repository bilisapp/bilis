<?php

use App\Services\ClickHouse\ClickHouseClient;
use App\Services\ClickHouse\ClickHouseException;
use App\Services\Logs\LogFilters;
use App\Services\Logs\LogQuery;
use App\Services\Logs\LogSearchParser;
use Illuminate\Support\Carbon;

/*
 * The query bar's SQL against a real server: what each kind of term finds. A
 * faked HTTP call accepts any statement, and the two things most likely to be
 * wrong here — how a bound backslash is decoded, what the body tokenizer does
 * with an underscore — only a server can answer.
 *
 * Skipped unless one is reachable. Rows go under a throwaway ProjectId and are
 * deleted afterwards.
 */
beforeEach(function () {
    $client = app(ClickHouseClient::class);

    try {
        $client->select('SELECT 1 FROM otel_logs LIMIT 1');
    } catch (ClickHouseException) {
        $this->markTestSkipped('No ClickHouse with the logs table reachable; set CLICKHOUSE_* to run the log search test.');
    }

    $this->client = $client;
    $this->projectId = '6'.random_int(100000, 999999);
    $this->now = Carbon::now('UTC');

    $row = fn (int $secondsAgo, string $service, int $severity, string $body, array $attributes = [], array $resource = [], string $traceId = ''): array => [
        'ProjectId' => $this->projectId,
        'Timestamp' => $this->now->clone()->subSeconds($secondsAgo)->format('Y-m-d H:i:s.u'),
        'TraceId' => $traceId,
        'SeverityNumber' => $severity,
        'ServiceName' => $service,
        'Body' => $body,
        'LogAttributes' => (object) $attributes,
        'ResourceAttributes' => (object) $resource,
    ];

    $client->insert('otel_logs', [
        $row(1, 'api', 9, 'A request finished', ['http.status_code' => '200', 'http.route' => '/health'], ['host.name' => 'web-1']),
        $row(2, 'api', 17, 'B Connection refused by user_id 100%', ['http.status_code' => '503', 'http.route' => '/cart'], ['host.name' => 'web-2'], str_repeat('ab', 16)),
        $row(3, 'api-admin', 13, 'C refused the connection', ['http.status_code' => 'n/a', 'host.name' => 'override'], ['host.name' => 'web-1']),
        $row(4, 'worker', 21, 'D App\timeout\Declined: card', ['class' => 'App\new\Card', 'it\'s' => 'o\'clock']),
    ]);
});

afterEach(function () {
    if (isset($this->client)) {
        $this->client->execute(sprintf("ALTER TABLE otel_logs DELETE WHERE ProjectId = '%s'", $this->projectId));
    }
});

test('each kind of term finds the lines it names', function () {
    $find = function (string $query): string {
        $result = app(LogQuery::class)->search([$this->projectId], new LogFilters(
            from: $this->now->clone()->subMinutes(5),
            to: $this->now->clone()->addMinute(),
            terms: LogSearchParser::parse($query),
        ));

        return implode('', array_map(fn (array $row): string => $row['body'][0], $result['rows']));
    };

    $cases = [
        '' => 'ABCD',
        // Words are separate conditions; a quoted phrase is contiguous.
        'CONNECTION refused' => 'BC',
        '"connection refused"' => 'B',
        '-refused' => 'AD',
        // An underscore splits tokens in the index, so this must not be a token lookup.
        'user_id' => 'B',
        'refus' => '',
        'refus*' => 'BC',
        'conn*refused' => 'B',
        '"100%"' => 'B',
        '"10%"' => '',
        // Bound strings decode backslash escapes: \t and \n must stay two characters.
        'App\timeout\Declined:' => 'D',
        '@class:App\new\Card' => 'D',
        '@class:App\new\*' => 'D',
        '@it\'s:o\'clock' => 'D',
        'service:api' => 'AB',
        'service:api,worker' => 'ABD',
        'service:api*' => 'ABC',
        '-service:api*' => 'D',
        'service:worker,api-*' => 'CD',
        'level:error' => 'B',
        'level:warn,fatal' => 'CD',
        'level:>=error' => 'BD',
        'level:>error' => 'D',
        'level:<warn' => 'A',
        'level:<=warn' => 'AC',
        '-level:error' => 'ACD',
        'trace:'.str_repeat('AB', 16) => 'B',
        '@http.status_code:503' => 'B',
        '@http.status_code:200,503' => 'AB',
        '@http.status_code:>=500' => 'B',
        // Not a number, or not there at all: the comparison is false, its negation true.
        '-@http.status_code:>=500' => 'ACD',
        '@http.status_code:*' => 'ABC',
        '-@http.status_code:*' => 'D',
        '-@http.route:/health' => 'BCD',
        // A missing attribute reads as '', but an empty value asks for one that is there.
        '@http.route:""' => '',
        '@class:"",App\\new\\Card' => 'D',
        // The record's own attribute outranks its resource's.
        '@host.name:web-1' => 'A',
        '@host.name:web-*' => 'AB',
        '@host.name:override' => 'C',
        'service:api level:error refused' => 'B',
    ];

    $found = [];

    foreach (array_keys($cases) as $query) {
        $found[$query] = $find((string) $query);
    }

    expect($found)->toBe($cases);
});

test('suggestions come from the window, most common first', function () {
    $logs = app(LogQuery::class);
    $filters = new LogFilters(from: $this->now->clone()->subMinutes(5), to: $this->now->clone()->addMinute());

    expect($logs->attributeKeys([$this->projectId], $filters))
        ->toBe(['host.name', 'http.status_code', 'http.route', 'class', "it's"])
        ->and($logs->attributeValues([$this->projectId], $filters, 'host.name'))->toBe(['override', 'web-1', 'web-2'])
        ->and($logs->attributeValues([$this->projectId], $filters, "it's"))->toBe(["o'clock"]);
});
