package main

import (
	"io"
	"net/http"
	"net/http/httptest"
	"strings"
	"sync/atomic"
	"testing"
	"time"
)

func newAgent(url string) *agent {
	return &agent{endpoint: url + "/v3/reports", container: "web.1", client: &http.Client{Timeout: time.Second}}
}

func TestFlushSendsDocumentedPayload(t *testing.T) {
	var path, body string
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		b, _ := io.ReadAll(r.Body)
		path, body = r.URL.Path, string(b)
		w.WriteHeader(http.StatusNoContent)
	}))
	defer srv.Close()

	a := newAgent(srv.URL + "/token")
	now := time.Unix(1706557668, 0)
	for _, p := range []string{"12", " 7\n", "-3", "junk", ""} {
		a.add(p, now)
	}
	a.flush()
	want := `{"container":"web.1","adapter":{"judoscale-php":"` + version + `"},"metrics":[[1706557668,12,"qt"],[1706557668,7,"qt"],[1706557668,0,"qt"]]}`
	if path != "/token/v3/reports" || body != want {
		t.Fatalf("got %s %s", path, body)
	}
	a.flush()
	if !strings.HasSuffix(body, `"metrics":[]}`) {
		t.Fatalf("empty report: %s", body)
	}
}

func TestRetriesOnlyConnectionErrors(t *testing.T) {
	var calls atomic.Int32
	status := http.StatusInternalServerError
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if calls.Add(1); status == 0 {
			panic(http.ErrAbortHandler)
		}
		w.WriteHeader(status)
	}))
	defer srv.Close()

	newAgent(srv.URL).flush()
	if n := calls.Swap(0); n != 1 {
		t.Fatalf("HTTP 500 was sent %d times", n)
	}
	status = 0
	newAgent(srv.URL).flush()
	if n := calls.Load(); n != maxAttempts {
		t.Fatalf("connection error was tried %d times", n)
	}
}

func TestErrorsNeverContainTheToken(t *testing.T) {
	_, err := newAgent("http://127.0.0.1:1/secret-token").post(nil)
	if err == nil || strings.Contains(err.Error(), "secret-token") {
		t.Fatalf("got %v", err)
	}
}

func TestBufferIsBounded(t *testing.T) {
	a := newAgent("")
	for range maxBuffered + 10 {
		a.add("1", time.Now())
	}
	if n := len(a.take()); n != maxBuffered {
		t.Fatalf("buffered %d", n)
	}
}
