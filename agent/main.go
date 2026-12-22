// judoscale-agent collects request queue times over local UDP and reports them
// to Judoscale in batches: https://judoscale.com/docs/custom-adapter
package main

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"log"
	"math/rand/v2"
	"net"
	"net/http"
	"net/url"
	"os"
	"os/signal"
	"strconv"
	"strings"
	"sync"
	"syscall"
	"time"
)

const (
	version     = "0.1.0"
	defaultAddr = "127.0.0.1:8127"
	interval    = 10 * time.Second
	maxAttempts = 3
	// Bounds memory if reports are slow. Far above what one instance serves in an interval.
	maxBuffered = 50_000
)

// metric is encoded as [unix seconds, queue time in ms, "qt"].
type metric [3]any

type report struct {
	Container string            `json:"container"`
	Adapter   map[string]string `json:"adapter"`
	Metrics   []metric          `json:"metrics"`
}

type agent struct {
	endpoint  string
	container string
	client    *http.Client

	mu      sync.Mutex
	metrics []metric
}

// add records a packet holding a queue time in milliseconds.
func (a *agent) add(packet string, now time.Time) {
	ms, err := strconv.ParseInt(strings.TrimSpace(packet), 10, 64)
	if err != nil {
		return
	}
	a.mu.Lock()
	defer a.mu.Unlock()
	if len(a.metrics) < maxBuffered {
		// Clock skew between the host and the app can make this negative.
		a.metrics = append(a.metrics, metric{now.Unix(), max(ms, 0), "qt"})
	}
}

func (a *agent) take() []metric {
	a.mu.Lock()
	defer a.mu.Unlock()
	taken := a.metrics
	a.metrics = nil
	if taken == nil {
		return []metric{}
	}
	return taken
}

// flush reports everything collected so far. An empty report still tells
// Judoscale that this instance is alive.
func (a *agent) flush() {
	metrics := a.take()
	body, err := json.Marshal(report{a.container, map[string]string{"judoscale-php": version}, metrics})
	if err != nil {
		log.Printf("encoding report: %v", err)
		return
	}
	for attempt := 1; ; attempt++ {
		var retry bool
		if retry, err = a.post(body); err == nil {
			return
		}
		if !retry || attempt == maxAttempts {
			log.Printf("report failed, dropped %d metrics: %v", len(metrics), err)
			return
		}
		time.Sleep(250 * time.Millisecond << (attempt - 1))
	}
}

func (a *agent) post(body []byte) (retry bool, err error) {
	resp, err := a.client.Post(a.endpoint, "application/json", bytes.NewReader(body))
	if err != nil {
		return true, withoutURL(err)
	}
	defer resp.Body.Close()
	io.Copy(io.Discard, resp.Body)
	if resp.StatusCode/100 != 2 {
		return false, fmt.Errorf("HTTP %d", resp.StatusCode)
	}
	return false, nil
}

// withoutURL drops the URL from an HTTP error, because it contains the Judoscale token.
func withoutURL(err error) error {
	var urlErr *url.Error
	if errors.As(err, &urlErr) {
		return urlErr.Err
	}
	return err
}

func (a *agent) listen(conn net.PacketConn) {
	buf := make([]byte, 64)
	for {
		n, _, err := conn.ReadFrom(buf)
		if errors.Is(err, net.ErrClosed) {
			return
		}
		if err == nil {
			a.add(string(buf[:n]), time.Now())
		}
	}
}

func main() {
	log.SetFlags(0)
	log.SetPrefix("[judoscale-agent] ")

	hostname, _ := os.Hostname()
	name, web := container(os.Getenv, hostname)
	if !web {
		return
	}
	base := strings.TrimRight(os.Getenv("JUDOSCALE_URL"), "/")
	if base == "" {
		log.Print("not started, JUDOSCALE_URL is not set")
		return
	}
	addr := os.Getenv("JUDOSCALE_AGENT_ADDR")
	if addr == "" {
		addr = defaultAddr
	}

	ctx, stop := signal.NotifyContext(context.Background(), syscall.SIGTERM, syscall.SIGINT)
	defer stop()

	conn, err := net.ListenPacket("udp", addr)
	if err != nil {
		log.Fatal(err)
	}
	a := &agent{
		endpoint:  base + "/v3/reports",
		container: name,
		client:    &http.Client{Timeout: 5 * time.Second},
	}
	go a.listen(conn)
	log.Printf("%s listening on %s, reporting as %s", version, addr, name)

	for {
		// Staggered so that instances don't all report at the same moment.
		wait := interval - rand.N(interval/4)
		select {
		case <-time.After(wait):
			a.flush()
		case <-ctx.Done():
			conn.Close()
			a.flush()
			return
		}
	}
}
