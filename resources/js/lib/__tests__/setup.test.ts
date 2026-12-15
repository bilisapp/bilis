import { describe, expect, it } from 'vitest';
import { API_KEY_PLACEHOLDER } from '@/lib/serverAgent';
import { metricsExporterSnippet, tracesExporterSnippet } from '@/lib/setup';

describe('tracesExporterSnippet', () => {
    it('points the trace exporter at this install over OTLP/HTTP', () => {
        const snippet = tracesExporterSnippet('https://bilis.example');

        expect(snippet).toContain(
            'OTEL_EXPORTER_OTLP_TRACES_ENDPOINT=https://bilis.example/api/v1/traces',
        );
        expect(snippet).toContain(
            'OTEL_EXPORTER_OTLP_TRACES_PROTOCOL=http/protobuf',
        );
    });

    it('url-encodes the header and never carries a real key', () => {
        expect(tracesExporterSnippet('https://bilis.example')).toContain(
            `OTEL_EXPORTER_OTLP_TRACES_HEADERS=Authorization=Bearer%20${API_KEY_PLACEHOLDER}`,
        );
    });

    it('only configures the trace signal', () => {
        expect(tracesExporterSnippet('https://bilis.example')).not.toMatch(
            /OTEL_EXPORTER_OTLP_(ENDPOINT|HEADERS|PROTOCOL)=/,
        );
    });
});

describe('metricsExporterSnippet', () => {
    it('points the metric exporter at this install', () => {
        const snippet = metricsExporterSnippet('https://bilis.example');

        expect(snippet).toContain(
            'OTEL_EXPORTER_OTLP_METRICS_ENDPOINT=https://bilis.example/api/v1/metrics',
        );
        expect(snippet).toContain(
            `OTEL_EXPORTER_OTLP_METRICS_HEADERS=Authorization=Bearer%20${API_KEY_PLACEHOLDER}`,
        );
    });
});
