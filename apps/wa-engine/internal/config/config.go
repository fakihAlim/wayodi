package config

import (
	"os"
	"strconv"
)

type Config struct {
	NodeID             string
	ListenAddr         string
	InternalSecret     string
	SessionsDir        string
	MediaDir           string
	LaravelCallbackURL string
	LogLevel           string
	MaxMediaBytes      int64
	FullHistorySync    bool
}

func Load() Config {
	maxMB := int64(16)
	if raw := os.Getenv("WA_MAX_MEDIA_MB"); raw != "" {
		if parsed, err := strconv.ParseInt(raw, 10, 64); err == nil && parsed > 0 {
			maxMB = parsed
		}
	}

	fullHistorySync := true
	if raw := os.Getenv("WA_FULL_HISTORY_SYNC"); raw != "" {
		if parsed, err := strconv.ParseBool(raw); err == nil {
			fullHistorySync = parsed
		}
	}

	return Config{
		NodeID:             envOr("WA_NODE_ID", "local-node-1"),
		ListenAddr:         envOr("WA_LISTEN_ADDR", "127.0.0.1:8081"),
		InternalSecret:     envOr("WA_INTERNAL_SECRET", "change-me-internal-secret"),
		SessionsDir:        envOr("WA_SESSIONS_DIR", "./storage/sessions"),
		MediaDir:           envOr("WA_MEDIA_DIR", "./storage/media"),
		LaravelCallbackURL: envOr("WA_LARAVEL_CALLBACK_URL", "http://127.0.0.1:8000/api/internal/wa-events"),
		LogLevel:           envOr("WA_LOG_LEVEL", "INFO"),
		MaxMediaBytes:      maxMB * 1024 * 1024,
		FullHistorySync:    fullHistorySync,
	}
}

func envOr(key, fallback string) string {
	if val := os.Getenv(key); val != "" {
		return val
	}
	return fallback
}
