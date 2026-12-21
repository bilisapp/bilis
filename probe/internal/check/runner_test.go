package check

import (
	"context"
	"crypto/x509"
	"fmt"
	"net/http"
	"net/http/httptest"
	"net/netip"
	"strings"
	"testing"
	"time"

	"github.com/bilisapp/bilis/probe/internal/config"
)

func target(url string) config.Target {
	return config.Target{Key: "k1", URL: url, Method: "GET", Interval: 60, Timeout: 5, FollowRedirects: true}
}

func open() *Runner { return NewRunner(Options{AllowPrivate: true}) }

func TestRunUp(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if r.Header.Get("User-Agent") != UserAgent {
			t.Errorf("user-agent = %q", r.Header.Get("User-Agent"))
		}
		if r.Header.Get("X-Token") != "abc" {
			t.Errorf("header not sent")
		}
		_, _ = w.Write([]byte(`{"status":"ok"}`))
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Headers = map[string]string{"X-Token": "abc"}
	tg.Validations = []config.Validation{{Type: "json_path", Path: "$.status", Value: "ok"}}

	scheduled := time.Unix(1_700_000_000, 0)
	res := open().Run(context.Background(), tg, scheduled)

	if res.Outcome != Up || res.StatusCode != 200 || res.Cause != "" || res.HasCert {
		t.Fatalf("res = %+v", res)
	}
	if !res.Scheduled.Equal(scheduled) || res.DurationMs <= 0 {
		t.Fatalf("timing = %+v", res)
	}
}

func TestRunCustomUserAgentAndBody(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if r.Header.Get("User-Agent") != "mine" {
			t.Errorf("user-agent = %q", r.Header.Get("User-Agent"))
		}
		if r.Method != "POST" || r.ContentLength != 5 {
			t.Errorf("method/body = %s %d", r.Method, r.ContentLength)
		}
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Method = "POST"
	tg.Body = "hello"
	tg.Headers = map[string]string{"User-Agent": "mine"}

	if res := open().Run(context.Background(), tg, time.Now()); res.Outcome != Up {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunStatusDown(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		w.WriteHeader(http.StatusServiceUnavailable)
	}))
	defer srv.Close()

	res := open().Run(context.Background(), target(srv.URL), time.Now())
	if res.Outcome != Down || res.Cause != CauseStatus || res.StatusCode != 503 || res.ErrorMessage != "HTTP 503" {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunValidationDown(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		_, _ = w.Write([]byte("under maintenance"))
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Validations = []config.Validation{{Type: "contains", Value: "ok"}}

	res := open().Run(context.Background(), tg, time.Now())
	if res.Outcome != Down || res.Cause != CauseValidation || res.ValidationType != "contains" ||
		res.ErrorMessage != `body does not contain "ok"` || res.StatusCode != 200 {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunTimeout(t *testing.T) {
	release := make(chan struct{})
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		select {
		case <-release:
		case <-r.Context().Done():
		}
	}))
	defer srv.Close()
	defer close(release)

	tg := target(srv.URL)
	tg.Timeout = 1

	res := open().Run(context.Background(), tg, time.Now())
	if res.Outcome != Down || res.Cause != CauseTransport || res.StatusCode != 0 || res.ErrorMessage != "timeout after 1s" {
		t.Fatalf("res = %+v", res)
	}
	if strings.Contains(res.ErrorMessage, srv.URL) {
		t.Fatal("message leaks the URL")
	}
}

func TestRunTimeoutCoversBodyRead(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		_, _ = w.Write([]byte("partial"))
		w.(http.Flusher).Flush()
		<-r.Context().Done()
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Timeout = 1

	res := open().Run(context.Background(), tg, time.Now())
	if res.Cause != CauseTransport || res.ErrorMessage != "timeout after 1s" {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunConnectionRefusedHasNoURL(t *testing.T) {
	srv := httptest.NewServer(http.NotFoundHandler())
	u := srv.URL + "/secret-path?token=abcdef"
	srv.Close()

	res := open().Run(context.Background(), target(u), time.Now())
	if res.Cause != CauseTransport || res.ErrorMessage == "" {
		t.Fatalf("res = %+v", res)
	}
	if strings.Contains(res.ErrorMessage, "secret-path") || strings.Contains(res.ErrorMessage, "http://") {
		t.Fatalf("message leaks the URL: %q", res.ErrorMessage)
	}
}

func TestRunRedirects(t *testing.T) {
	mux := http.NewServeMux()
	mux.HandleFunc("/start", func(w http.ResponseWriter, r *http.Request) { http.Redirect(w, r, "/end", http.StatusFound) })
	mux.HandleFunc("/end", func(w http.ResponseWriter, _ *http.Request) { _, _ = w.Write([]byte("ok")) })
	mux.HandleFunc("/loop", func(w http.ResponseWriter, r *http.Request) { http.Redirect(w, r, "/loop", http.StatusFound) })
	srv := httptest.NewServer(mux)
	defer srv.Close()

	t.Run("followed", func(t *testing.T) {
		tg := target(srv.URL + "/start")
		tg.Validations = []config.Validation{{Type: "contains", Value: "ok"}}

		res := open().Run(context.Background(), tg, time.Now())
		if res.Outcome != Up || res.StatusCode != 200 {
			t.Fatalf("res = %+v", res)
		}
	})

	t.Run("not followed is the final response", func(t *testing.T) {
		tg := target(srv.URL + "/start")
		tg.FollowRedirects = false

		res := open().Run(context.Background(), tg, time.Now())
		if res.Outcome != Up || res.StatusCode != 302 {
			t.Fatalf("res = %+v", res)
		}
	})

	t.Run("too many", func(t *testing.T) {
		res := open().Run(context.Background(), target(srv.URL+"/loop"), time.Now())
		if res.Cause != CauseTransport || res.ErrorMessage != "stopped after 10 redirects" {
			t.Fatalf("res = %+v", res)
		}
	})
}

func TestRunTLS(t *testing.T) {
	srv := httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		_, _ = w.Write([]byte("ok"))
	}))
	defer srv.Close()

	t.Run("trusted cert reports remaining seconds", func(t *testing.T) {
		pool := x509.NewCertPool()
		pool.AddCert(srv.Certificate())

		res := NewRunner(Options{AllowPrivate: true, RootCAs: pool}).Run(context.Background(), target(srv.URL), time.Now())
		if res.Outcome != Up || !res.HasCert {
			t.Fatalf("res = %+v", res)
		}

		want := int64(time.Until(srv.Certificate().NotAfter) / time.Second)
		if diff := want - res.CertRemaining; diff < 0 || diff > 5 {
			t.Fatalf("cert remaining = %d, want ~%d", res.CertRemaining, want)
		}
	})

	t.Run("untrusted cert is a transport failure", func(t *testing.T) {
		res := open().Run(context.Background(), target(srv.URL), time.Now())
		if res.Cause != CauseTransport || !strings.HasPrefix(res.ErrorMessage, "tls: ") || res.HasCert {
			t.Fatalf("res = %+v", res)
		}
	})
}

func TestRunLargeBodyCountsTotalSize(t *testing.T) {
	const size = MaxBody + 1234
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		_, _ = w.Write([]byte(strings.Repeat("a", size)))
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Validations = []config.Validation{{Type: "min_size", Value: fmt.Sprint(size)}, {Type: "max_size", Value: fmt.Sprint(size)}}

	if res := open().Run(context.Background(), tg, time.Now()); res.Outcome != Up {
		t.Fatalf("res = %+v", res)
	}
}

func TestFetchKeepsTheBodyOnlyWhenAValidationReadsIt(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if r.URL.Path == "/down" {
			w.WriteHeader(http.StatusInternalServerError)
		}
		_, _ = w.Write([]byte("hello"))
	}))
	defer srv.Close()

	cases := []struct {
		path string
		vs   []config.Validation
		want string
	}{
		{"/", nil, ""},
		{"/", []config.Validation{v("min_size", "5"), v("max_size", "5")}, ""},
		{"/", []config.Validation{v("min_size", "5"), v("contains", "hello")}, "hello"},
		{"/down", []config.Validation{v("contains", "hello")}, ""},
	}

	for _, c := range cases {
		req, err := http.NewRequest(http.MethodGet, srv.URL+c.path, nil)
		if err != nil {
			t.Fatal(err)
		}

		body, size, _, err := open().fetch(http.DefaultClient, req, needsBody(c.vs))
		if err != nil || string(body) != c.want || size != 5 {
			t.Errorf("%s %v: body = %q size = %d err = %v", c.path, c.vs, body, size, err)
		}
	}
}

func TestRunStopsReadingAtMaxRead(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		chunk := []byte(strings.Repeat("a", 1<<20))
		for i := 0; i < (MaxRead>>20)+16; i++ {
			if _, err := w.Write(chunk); err != nil {
				return
			}
		}
	}))
	defer srv.Close()

	tg := target(srv.URL)
	tg.Validations = []config.Validation{{Type: "max_size", Value: fmt.Sprint(MaxRead)}, {Type: "min_size", Value: fmt.Sprint(MaxRead)}}

	// The body is reported as exactly MaxRead bytes: reading stopped there.
	if res := open().Run(context.Background(), tg, time.Now()); res.Outcome != Up {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunAbortedOnShutdown(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(_ http.ResponseWriter, r *http.Request) { <-r.Context().Done() }))
	defer srv.Close()

	ctx, cancel := context.WithCancel(context.Background())
	time.AfterFunc(100*time.Millisecond, cancel)

	if res := open().Run(ctx, target(srv.URL), time.Now()); !res.Aborted {
		t.Fatalf("res = %+v", res)
	}
}

func TestRunRefusesPrivateAddress(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		t.Error("guarded runner reached a loopback server")
	}))
	defer srv.Close()

	res := NewRunner(Options{}).Run(context.Background(), target(srv.URL), time.Now())
	if res.Cause != CauseTransport || res.ErrorMessage != "address not allowed" {
		t.Fatalf("res = %+v", res)
	}
}

// The guard judges the resolved address at dial time (not the URL's host),
// which is what also covers redirects and DNS rebinding.
func TestRunRefusesHostnameResolvingToPrivate(t *testing.T) {
	srv := httptest.NewServer(http.NotFoundHandler())
	defer srv.Close()

	u := strings.Replace(srv.URL, "127.0.0.1", "localhost", 1)

	res := NewRunner(Options{}).Run(context.Background(), target(u), time.Now())
	if res.ErrorMessage != "address not allowed" {
		t.Fatalf("res = %+v", res)
	}
}

func TestDisallowed(t *testing.T) {
	blocked := []string{
		"127.0.0.1", "::1", "10.1.2.3", "172.16.0.1", "192.168.1.1", "fc00::1", "fd12::1",
		"169.254.169.254", "fe80::1", "0.0.0.0", "::", "224.0.0.1", "ff02::1", "100.64.0.1",
		"100.127.255.255", "::ffff:10.0.0.1", "64:ff9b::a00:1", "64:ff9b:1::a00:1", "64:ff9b:1:a00:0:100::", "255.255.255.255",
	}
	allowed := []string{"8.8.8.8", "1.1.1.1", "2606:4700:4700::1111", "100.128.0.1", "64:ff9b::808:808"}

	for _, s := range blocked {
		if !Disallowed(netip.MustParseAddr(s)) {
			t.Errorf("%s should be blocked", s)
		}
	}
	for _, s := range allowed {
		if Disallowed(netip.MustParseAddr(s)) {
			t.Errorf("%s should be allowed", s)
		}
	}
}

func TestSanitizeRemovesURLAndHeaderValues(t *testing.T) {
	tg := config.Target{URL: "https://x.test/a", Headers: map[string]string{"Authorization": "Bearer s3cr3t"}}

	got := sanitize(`Get "https://x.test/a": bad Bearer s3cr3t`, tg)
	if strings.Contains(got, "x.test/a") || strings.Contains(got, "s3cr3t") {
		t.Fatalf("got %q", got)
	}
}
