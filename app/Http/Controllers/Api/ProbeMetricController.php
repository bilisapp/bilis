<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesOtlpExport;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateProbeToken;
use App\Services\Ingest\MappedMetrics;
use App\Services\Ingest\MetricWriter;
use App\Services\Ingest\OtlpMetricsMapper;
use App\Services\Ingest\Protobuf\OtlpMetricsProtobufDecoder;
use App\Services\Uptime\ProbeResultFanOut;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PDOException;

/**
 * `POST /api/v1/probe/metrics`: an uptime probe's results, as OTLP metrics.
 *
 * The fourth controller on {@see HandlesOtlpExport} — negotiation, gzip,
 * 503 + `Retry-After` and partial success are inherited, not copied. What it
 * adds is the fan-out ({@see ProbeResultFanOut}): the rows are mapped with no
 * project, then written once per check subscribed to each result's target,
 * in that check's project. An unknown target is a rejected point.
 */
class ProbeMetricController extends Controller
{
    use HandlesOtlpExport;

    public function __construct(
        private readonly OtlpMetricsMapper $mapper,
        private readonly MetricWriter $writer,
        private readonly OtlpMetricsProtobufDecoder $protobuf,
        private readonly ProbeResultFanOut $fanOut,
    ) {}

    /**
     * The probe is authenticated, not a project: the rows are mapped with an
     * empty ProjectId that the fan-out replaces on every row it keeps.
     */
    protected function authenticatedProjectId(Request $request): ?string
    {
        return AuthenticateProbeToken::probe($request) === null ? null : '';
    }

    protected function decodeProtobuf(string $body): array
    {
        return $this->protobuf->decodeMetrics($body);
    }

    /**
     * The one mapper that reads the app database (which checks subscribe to a
     * target), so a database outage is answered like a ClickHouse one: a 503
     * the probe retries, not a 500 that would lose the batch.
     */
    protected function mapExport(mixed $payload, string $projectId): MappedMetrics
    {
        $probe = AuthenticateProbeToken::probe(request());

        abort_if($probe === null, 401);

        $mapped = $this->mapper->map($payload, $projectId);

        try {
            return $this->fanOut->fanOut($mapped, $probe, now()->getTimestamp());
        } catch (PDOException $exception) {
            Log::error('Failed to look up the checks of uptime probe results.', ['exception' => $exception]);

            throw new HttpResponseException($this->storageUnavailable());
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $rows
     */
    protected function writeRows(array $rows): void
    {
        $this->writer->write($rows);
    }

    protected function signal(): array
    {
        return [
            'rejectedField' => 'rejectedDataPoints',
            'rejectedMessage' => 'Some data points could not be stored and were skipped.',
            'logMessage' => 'Failed to write uptime probe results to ClickHouse.',
            'unavailableMessage' => 'Metric storage is temporarily unavailable. Please retry.',
        ];
    }
}
