// Package report buffers run results and ships them to Bilis as OTLP/JSON metrics.
package report

import (
	"encoding/json"
	"strconv"

	"github.com/bilisapp/bilis/probe/internal/check"
)

// Metric names and the resource's service.name.
const (
	MetricDuration      = "httpcheck.duration"
	MetricCertRemaining = "httpcheck.tls.cert_remaining"
	ServiceName         = "uptime"
	ScopeName           = "bilis-probe"
)

// OTLP/JSON shapes, only as much as this probe emits. int64s are strings.

type exportRequest struct {
	ResourceMetrics []resourceMetrics `json:"resourceMetrics"`
}

type resourceMetrics struct {
	Resource     resource       `json:"resource"`
	ScopeMetrics []scopeMetrics `json:"scopeMetrics"`
}

type resource struct {
	Attributes []keyValue `json:"attributes"`
}

type scopeMetrics struct {
	Scope   scope    `json:"scope"`
	Metrics []metric `json:"metrics"`
}

type scope struct {
	Name    string `json:"name"`
	Version string `json:"version"`
}

type metric struct {
	Name  string `json:"name"`
	Unit  string `json:"unit"`
	Gauge gauge  `json:"gauge"`
}

type gauge struct {
	DataPoints []dataPoint `json:"dataPoints"`
}

type dataPoint struct {
	TimeUnixNano string     `json:"timeUnixNano"`
	AsDouble     *float64   `json:"asDouble,omitempty"`
	AsInt        *string    `json:"asInt,omitempty"`
	Attributes   []keyValue `json:"attributes"`
}

type keyValue struct {
	Key   string   `json:"key"`
	Value anyValue `json:"value"`
}

type anyValue struct {
	StringValue *string `json:"stringValue,omitempty"`
	IntValue    *string `json:"intValue,omitempty"`
}

func str(key, v string) keyValue { return keyValue{Key: key, Value: anyValue{StringValue: &v}} }

func integer(key string, v int64) keyValue {
	s := strconv.FormatInt(v, 10)

	return keyValue{Key: key, Value: anyValue{IntValue: &s}}
}

// BuildPayload renders results as one OTLP/JSON ExportMetricsServiceRequest:
// exactly one httpcheck.duration point per result and at most one
// httpcheck.tls.cert_remaining point.
func BuildPayload(results []check.Result, version, probeName string) ([]byte, error) {
	durations := make([]dataPoint, 0, len(results))
	var certs []dataPoint

	for _, r := range results {
		ts := strconv.FormatInt(r.Scheduled.UnixNano(), 10)
		ms := r.DurationMs

		attrs := []keyValue{
			str("uptime.target", r.Key),
			str("http.url", r.URL),
			str("http.method", r.Method),
		}

		if r.Cause != check.CauseTransport && r.StatusCode != 0 {
			attrs = append(attrs, integer("http.status_code", int64(r.StatusCode)))
		}

		attrs = append(attrs, str("uptime.result", r.Outcome))

		if r.Outcome == check.Down {
			attrs = append(attrs, str("uptime.cause", r.Cause), str("error.message", r.ErrorMessage))

			if r.Cause == check.CauseValidation {
				attrs = append(attrs, str("validation.type", r.ValidationType))
			}
		}

		durations = append(durations, dataPoint{TimeUnixNano: ts, AsDouble: &ms, Attributes: attrs})

		if r.HasCert {
			remaining := strconv.FormatInt(r.CertRemaining, 10)
			certs = append(certs, dataPoint{
				TimeUnixNano: ts,
				AsInt:        &remaining,
				Attributes:   []keyValue{str("uptime.target", r.Key), str("http.url", r.URL)},
			})
		}
	}

	metrics := []metric{{Name: MetricDuration, Unit: "ms", Gauge: gauge{DataPoints: durations}}}
	if len(certs) > 0 {
		metrics = append(metrics, metric{Name: MetricCertRemaining, Unit: "s", Gauge: gauge{DataPoints: certs}})
	}

	return json.Marshal(exportRequest{ResourceMetrics: []resourceMetrics{{
		Resource: resource{Attributes: []keyValue{
			str("service.name", ServiceName),
			str("service.version", version),
			str("probe.name", probeName),
		}},
		ScopeMetrics: []scopeMetrics{{
			Scope:   scope{Name: ScopeName, Version: version},
			Metrics: metrics,
		}},
	}}})
}
