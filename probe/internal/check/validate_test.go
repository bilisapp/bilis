package check

import (
	"strings"
	"testing"

	"github.com/bilisapp/bilis/probe/internal/config"
)

func v(typ, value string) config.Validation { return config.Validation{Type: typ, Value: value} }

func jp(path, value string) config.Validation {
	return config.Validation{Type: "json_path", Path: path, Value: value}
}

func TestValidate(t *testing.T) {
	body := []byte(`{"status":"ok","version":"v12","count":3,"ratio":1.50,"live":true,"none":null,` +
		`"items":[{"name":"a"},{"name":"b","tags":["x","y"]}],"odd key":{"k":"v"},"obj":{"a":1},"q":{"x":"a&b<c>","y":[1,2]}}`)

	cases := []struct {
		name     string
		vs       []config.Validation
		wantType string
		wantMsg  string
	}{
		{"none", nil, "", ""},
		{"contains ok", []config.Validation{v("contains", `"ok"`)}, "", ""},
		{"contains fails", []config.Validation{v("contains", "maintenance")}, "contains", `body does not contain "maintenance"`},
		{"not_contains ok", []config.Validation{v("not_contains", "maintenance")}, "", ""},
		{"not_contains fails", []config.Validation{v("not_contains", "status")}, "not_contains", `body contains "status"`},
		{"regex ok", []config.Validation{v("regex", `"version":"v\d+"`)}, "", ""},
		{"regex fails", []config.Validation{v("regex", `^v\d+`)}, "regex", `body does not match "^v\\d+"`},
		{"regex invalid", []config.Validation{v("regex", `(`)}, "regex", `invalid regex "("`},
		{"min_size ok", []config.Validation{v("min_size", "10")}, "", ""},
		{"min_size fails", []config.Validation{v("min_size", "100000")}, "min_size", "expected at least 100000"},
		{"max_size fails", []config.Validation{v("max_size", "10")}, "max_size", "expected at most 10"},
		{"size invalid", []config.Validation{v("max_size", "ten")}, "max_size", `invalid max_size "ten"`},
		{"unknown ignored", []config.Validation{v("screenshot", "x")}, "", ""},
		{"json string", []config.Validation{jp("$.status", "ok")}, "", ""},
		{"json number int", []config.Validation{jp("$.count", "3")}, "", ""},
		{"json number keeps text", []config.Validation{jp("$.ratio", "1.50")}, "", ""},
		{"json bool", []config.Validation{jp("$.live", "true")}, "", ""},
		{"json null", []config.Validation{jp("$.none", "null")}, "", ""},
		{"json index", []config.Validation{jp("$.items[1].name", "b")}, "", ""},
		{"json nested index", []config.Validation{jp("$.items[1].tags[0]", "x")}, "", ""},
		{"json bracket key", []config.Validation{jp("$['odd key'].k", "v")}, "", ""},
		{"json double-quoted key", []config.Validation{jp(`$["odd key"]["k"]`, "v")}, "", ""},
		{"json no dollar", []config.Validation{jp("status", "ok")}, "", ""},
		{"json object", []config.Validation{jp("$.obj", `{"a":1}`)}, "", ""},
		{"json object ignores spacing and key order", []config.Validation{jp("$.q", `{ "y": [1, 2], "x": "a&b<c>" }`)}, "", ""},
		{"json array ignores spacing", []config.Validation{jp("$.q.y", "[1, 2]")}, "", ""},
		{"json array keeps order", []config.Validation{jp("$.q.y", "[2,1]")}, "json_path", `$.q.y is "[1,2]"`},
		{"json object against text", []config.Validation{jp("$.q", "nope")}, "json_path", `a&b<c>`},
		{"json mismatch", []config.Validation{jp("$.status", "down")}, "json_path", `$.status is "ok", expected "down"`},
		{"json missing", []config.Validation{jp("$.nope", "x")}, "json_path", "$.nope not found"},
		{"json index out of range", []config.Validation{jp("$.items[5].name", "x")}, "json_path", "not found"},
		{"json bad path", []config.Validation{jp("$..status", "x")}, "json_path", "invalid json_path"},
		{"first failure wins", []config.Validation{v("contains", "ok"), v("contains", "nope"), jp("$.x", "y")}, "contains", "nope"},
	}

	for _, c := range cases {
		t.Run(c.name, func(t *testing.T) {
			f := Validate(body, int64(len(body)), c.vs)

			if c.wantType == "" {
				if f != nil {
					t.Fatalf("unexpected failure %+v", f)
				}

				return
			}

			if f == nil {
				t.Fatalf("expected %s failure", c.wantType)
			}
			if f.Type != c.wantType || !strings.Contains(f.Message, c.wantMsg) {
				t.Fatalf("got %+v, want type %s containing %q", f, c.wantType, c.wantMsg)
			}
		})
	}
}

func TestValidateJSONPathOnNonJSON(t *testing.T) {
	f := Validate([]byte("<html>"), 6, []config.Validation{jp("$.status", "ok")})
	if f == nil || f.Message != "body is not valid JSON" {
		t.Fatalf("got %+v", f)
	}
}

func TestValidateJSONPathRejectsTrailingData(t *testing.T) {
	vs := []config.Validation{jp("$.status", "ok")}

	for _, body := range []string{`{"status":"ok"}garbage`, `{"status":"ok"} {"status":"ok"}`, `{"status":"ok"}}`} {
		if f := Validate([]byte(body), int64(len(body)), vs); f == nil || f.Message != "body is not valid JSON" {
			t.Errorf("%s: got %+v", body, f)
		}
	}

	if f := Validate([]byte("{\"status\":\"ok\"}\r\n \t"), 20, vs); f != nil {
		t.Errorf("trailing whitespace: got %+v", f)
	}
}

func TestValidateJSONPathOnBodyOverTheLimit(t *testing.T) {
	vs := []config.Validation{jp("$.status", "ok")}

	cases := map[string]string{
		`{"status":"ok","rest":"cut he`: "body is larger than 5 MiB, cannot read JSON",
		"<html><body>":                  "body is not valid JSON",
	}

	for kept, want := range cases {
		if f := Validate([]byte(kept), MaxBody+1, vs); f == nil || f.Message != want {
			t.Errorf("%s: got %+v, want %q", kept, f, want)
		}
	}
}

func TestValidateSizeUsesTotalNotKeptBytes(t *testing.T) {
	if f := Validate([]byte("abc"), MaxBody+100, []config.Validation{v("max_size", "5242880")}); f == nil {
		t.Fatal("max_size should judge the total size")
	}
}

func TestValidateTruncatesValues(t *testing.T) {
	long := strings.Repeat("x", 500)

	f := Validate([]byte("body"), 4, []config.Validation{v("contains", long)})
	if f == nil {
		t.Fatal("expected failure")
	}
	if strings.Count(f.Message, "x") != maxQuoted {
		t.Fatalf("message not truncated to %d chars: %d", maxQuoted, strings.Count(f.Message, "x"))
	}
}
