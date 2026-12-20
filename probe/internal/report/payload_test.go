package report

import (
	"encoding/json"
	"testing"

	"github.com/bilisapp/bilis/probe/internal/check"
)

func attrs(t *testing.T, point any) map[string]map[string]any {
	t.Helper()

	out := map[string]map[string]any{}
	for _, a := range point.(map[string]any)["attributes"].([]any) {
		kv := a.(map[string]any)
		out[kv["key"].(string)] = kv["value"].(map[string]any)
	}

	return out
}

func TestPayloadShape(t *testing.T) {
	results := []check.Result{
		upResult("k-up"),
		{Key: "k-transport", URL: "https://down.example", Method: "GET", Scheduled: scheduled, DurationMs: 0,
			Outcome: check.Down, Cause: check.CauseTransport, ErrorMessage: "dns: no such host"},
		{Key: "k-validation", URL: "http://v.example", Method: "POST", Scheduled: scheduled, DurationMs: 5,
			StatusCode: 200, Outcome: check.Down, Cause: check.CauseValidation, ValidationType: "contains",
			ErrorMessage: `body does not contain "ok"`},
	}

	raw, err := BuildPayload(results, "1.0.0", "eu-1")
	if err != nil {
		t.Fatal(err)
	}

	var p map[string]any
	if err := json.Unmarshal(raw, &p); err != nil {
		t.Fatal(err)
	}

	rm := p["resourceMetrics"].([]any)
	if len(rm) != 1 {
		t.Fatalf("resourceMetrics = %d", len(rm))
	}

	res := attrs(t, rm[0].(map[string]any)["resource"])
	if res["service.name"]["stringValue"] != "uptime" || res["service.version"]["stringValue"] != "1.0.0" ||
		res["probe.name"]["stringValue"] != "eu-1" {
		t.Fatalf("resource = %v", res)
	}

	sm := rm[0].(map[string]any)["scopeMetrics"].([]any)[0].(map[string]any)
	if sc := sm["scope"].(map[string]any); sc["name"] != "bilis-probe" || sc["version"] != "1.0.0" {
		t.Fatalf("scope = %v", sc)
	}

	metrics := sm["metrics"].([]any)
	if len(metrics) != 2 {
		t.Fatalf("metrics = %d", len(metrics))
	}

	dur := metrics[0].(map[string]any)
	if dur["name"] != MetricDuration || dur["unit"] != "ms" {
		t.Fatalf("duration metric = %v", dur)
	}

	pts := points(p, 0)
	if len(pts) != 3 {
		t.Fatalf("duration points = %d, want one per run", len(pts))
	}

	up := pts[0].(map[string]any)
	if up["timeUnixNano"] != "1700000000000000000" || up["asDouble"] != 123.4 {
		t.Fatalf("up point = %v", up)
	}

	a := attrs(t, up)
	if a["uptime.target"]["stringValue"] != "k-up" || a["http.method"]["stringValue"] != "GET" ||
		a["http.url"]["stringValue"] != "https://example.com/health" ||
		a["http.status_code"]["intValue"] != "200" || a["uptime.result"]["stringValue"] != "up" {
		t.Fatalf("up attrs = %v", a)
	}
	if _, ok := a["uptime.cause"]; ok {
		t.Fatal("up point carries a cause")
	}

	tr := pts[1].(map[string]any)
	if v, ok := tr["asDouble"]; !ok || v != 0.0 {
		t.Fatalf("a zero duration must still be sent: %v", tr)
	}

	a = attrs(t, tr)
	if _, ok := a["http.status_code"]; ok {
		t.Fatal("transport failure carries a status code")
	}
	if a["uptime.result"]["stringValue"] != "down" || a["uptime.cause"]["stringValue"] != "transport" ||
		a["error.message"]["stringValue"] != "dns: no such host" {
		t.Fatalf("transport attrs = %v", a)
	}
	if _, ok := a["validation.type"]; ok {
		t.Fatal("transport failure carries validation.type")
	}

	a = attrs(t, pts[2])
	if a["uptime.cause"]["stringValue"] != "validation" || a["validation.type"]["stringValue"] != "contains" ||
		a["http.status_code"]["intValue"] != "200" {
		t.Fatalf("validation attrs = %v", a)
	}

	cert := metrics[1].(map[string]any)
	if cert["name"] != MetricCertRemaining || cert["unit"] != "s" {
		t.Fatalf("cert metric = %v", cert)
	}

	certPts := points(p, 1)
	if len(certPts) != 1 {
		t.Fatalf("cert points = %d", len(certPts))
	}

	cp := certPts[0].(map[string]any)
	if cp["asInt"] != "2592000" || cp["timeUnixNano"] != "1700000000000000000" {
		t.Fatalf("cert point = %v", cp)
	}
	if ca := attrs(t, cp); len(ca) != 2 || ca["uptime.target"]["stringValue"] != "k-up" {
		t.Fatalf("cert attrs = %v", ca)
	}
}

func TestPayloadOmitsCertMetricWithoutTLS(t *testing.T) {
	r := upResult("a")
	r.HasCert = false

	raw, _ := BuildPayload([]check.Result{r}, "dev", "p")

	var p map[string]any
	_ = json.Unmarshal(raw, &p)

	sm := p["resourceMetrics"].([]any)[0].(map[string]any)["scopeMetrics"].([]any)[0].(map[string]any)
	if n := len(sm["metrics"].([]any)); n != 1 {
		t.Fatalf("metrics = %d", n)
	}
}
