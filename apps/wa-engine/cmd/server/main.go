package main

import (
	"context"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"github.com/wagateway/wa-engine/internal/api"
	"github.com/wagateway/wa-engine/internal/config"
	"github.com/wagateway/wa-engine/internal/session"
	"github.com/wagateway/wa-engine/internal/webhook"
	"go.mau.fi/whatsmeow/proto/waCompanionReg"
	"go.mau.fi/whatsmeow/store"
	"google.golang.org/protobuf/proto"
)

func init() {
	// Masquerade WhatsApp companion as Google Chrome on macOS (clean stealth identity, identical to Baileys / WA Web)
	store.DeviceProps.PlatformType = waCompanionReg.DeviceProps_CHROME.Enum()
	store.SetOSInfo("macOS", [3]uint32{14, 5, 0})
}

func main() {
	cfg := config.Load()
	store.DeviceProps.RequireFullSync = proto.Bool(cfg.FullHistorySync)
	log.Printf("[wa-engine] starting node=%s listen=%s sessions_dir=%s full_history_sync=%v", cfg.NodeID, cfg.ListenAddr, cfg.SessionsDir, cfg.FullHistorySync)

	notifier := webhook.NewNotifier(cfg.LaravelCallbackURL, cfg.NodeID, cfg.InternalSecret)
	manager, err := session.NewManager(cfg.SessionsDir, cfg.MediaDir, cfg.LogLevel, cfg.MaxMediaBytes, notifier)
	if err != nil {
		log.Fatalf("[wa-engine] failed to initialize session manager: %v", err)
	}
	manager.SetAutoDownloadMaxBytes(cfg.AutoDownloadMaxBytes)

	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()

	go manager.AutoReconnectExisting(ctx)

	apiServer := api.NewServer(cfg, manager)
	httpServer := &http.Server{
		Addr:              cfg.ListenAddr,
		Handler:           apiServer.Handler(),
		ReadHeaderTimeout: 10 * time.Second,
		ReadTimeout:       60 * time.Second,
		WriteTimeout:      60 * time.Second,
		IdleTimeout:       120 * time.Second,
	}

	go func() {
		if err := httpServer.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("[wa-engine] http server error: %v", err)
		}
	}()

	stopChan := make(chan os.Signal, 1)
	signal.Notify(stopChan, os.Interrupt, syscall.SIGTERM)
	<-stopChan

	log.Printf("[wa-engine] shutting down gracefully...")
	shutdownCtx, shutdownCancel := context.WithTimeout(context.Background(), 15*time.Second)
	defer shutdownCancel()

	_ = httpServer.Shutdown(shutdownCtx)
	manager.Shutdown()
	notifier.Close(5 * time.Second)
	log.Printf("[wa-engine] stopped cleanly.")
}
