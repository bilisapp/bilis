import { API_KEY_PLACEHOLDER } from '@/lib/serverAgent';

/**
 * Copy-ready exporter configuration for the "nothing here yet" panels.
 *
 * The key is always a placeholder: Bilis shows a key exactly once, when it
 * is created, and stores only its hash — so no page can fill it in later.
 * The header value is url-encoded (`%20`) because `OTEL_EXPORTER_OTLP_*_HEADERS`
 * is specified that way; see docs/ingestion/traces.md.
 */

/** The OTLP/HTTP trace exporter, signal-specific so it cannot redirect logs. */
export function tracesExporterSnippet(origin: string): string {
    return `OTEL_SERVICE_NAME=checkout
OTEL_TRACES_EXPORTER=otlp
OTEL_EXPORTER_OTLP_TRACES_PROTOCOL=http/protobuf
OTEL_EXPORTER_OTLP_TRACES_ENDPOINT=${origin}/api/v1/traces
OTEL_EXPORTER_OTLP_TRACES_HEADERS=Authorization=Bearer%20${API_KEY_PLACEHOLDER}`;
}

/** The OTLP/HTTP metric exporter. */
export function metricsExporterSnippet(origin: string): string {
    return `OTEL_EXPORTER_OTLP_METRICS_PROTOCOL=http/protobuf
OTEL_EXPORTER_OTLP_METRICS_ENDPOINT=${origin}/api/v1/metrics
OTEL_EXPORTER_OTLP_METRICS_HEADERS=Authorization=Bearer%20${API_KEY_PLACEHOLDER}`;
}
