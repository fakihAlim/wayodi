package webhook

import (
	"bytes"
	"context"
	"crypto/hmac"
	"crypto/sha256"
	"encoding/hex"
	"encoding/json"
	"log"
	"net/http"
	"time"
)

type Event struct {
	Event     string         `json:"event"`
	NodeID    string         `json:"node_id"`
	DeviceID  string         `json:"device_id"`
	Timestamp int64          `json:"timestamp"`
	Data      map[string]any `json:"data"`
}

type Notifier struct {
	callbackURL string
	nodeID      string
	secret      string
	client      *http.Client
	queue       chan Event
}

func NewNotifier(callbackURL, nodeID, secret string) *Notifier {
	n := &Notifier{
		callbackURL: callbackURL,
		nodeID:      nodeID,
		secret:      secret,
		client: &http.Client{
			Timeout: 10 * time.Second,
		},
		queue: make(chan Event, 2048),
	}

	for i := 0; i < 4; i++ {
		go n.worker()
	}

	return n
}

func (n *Notifier) Emit(eventName, deviceID string, data map[string]any) {
	if n.callbackURL == "" {
		return
	}

	evt := Event{
		Event:     eventName,
		NodeID:    n.nodeID,
		DeviceID:  deviceID,
		Timestamp: time.Now().Unix(),
		Data:      data,
	}

	select {
	case n.queue <- evt:
	default:
		log.Printf("[webhook] event queue full, dropping %s for device %s", eventName, deviceID)
	}
}

func (n *Notifier) worker() {
	for evt := range n.queue {
		n.deliverWithRetry(evt)
	}
}

func (n *Notifier) deliverWithRetry(evt Event) {
	body, err := json.Marshal(evt)
	if err != nil {
		log.Printf("[webhook] marshal error: %v", err)
		return
	}

	mac := hmac.New(sha256.New, []byte(n.secret))
	mac.Write(body)
	signature := hex.EncodeToString(mac.Sum(nil))

	backoffs := []time.Duration{0, 2 * time.Second, 5 * time.Second}
	for attempt, delay := range backoffs {
		if delay > 0 {
			time.Sleep(delay)
		}

		ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
		req, reqErr := http.NewRequestWithContext(ctx, http.MethodPost, n.callbackURL, bytes.NewReader(body))
		if reqErr != nil {
			cancel()
			return
		}

		req.Header.Set("Content-Type", "application/json")
		req.Header.Set("Accept", "application/json")
		req.Header.Set("X-Node-Secret", n.secret)
		req.Header.Set("X-Node-Signature", "sha256="+signature)

		resp, doErr := n.client.Do(req)
		cancel()

		if doErr == nil {
			_ = resp.Body.Close()
			if resp.StatusCode >= 200 && resp.StatusCode < 300 {
				return
			}
			log.Printf("[webhook] attempt %d got status %d for %s (%s)", attempt+1, resp.StatusCode, evt.Event, evt.DeviceID)
		} else {
			log.Printf("[webhook] attempt %d failed for %s (%s): %v", attempt+1, evt.Event, evt.DeviceID, doErr)
		}
	}
}
