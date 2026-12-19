package session

import (
	"context"
	"database/sql"
	"encoding/base64"
	"errors"
	"fmt"
	"io"
	"log"
	"mime"
	"net/http"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"time"
	"unicode"

	"github.com/wagateway/wa-engine/internal/webhook"
	"go.mau.fi/whatsmeow"
	"go.mau.fi/whatsmeow/proto/waE2E"
	"go.mau.fi/whatsmeow/store/sqlstore"
	"go.mau.fi/whatsmeow/types"
	"go.mau.fi/whatsmeow/types/events"
	waLog "go.mau.fi/whatsmeow/util/log"
	"google.golang.org/protobuf/proto"
	_ "modernc.org/sqlite"
)

type SessionSnapshot struct {
	DeviceID    string    `json:"device_id"`
	Status      string    `json:"status"`
	PhoneNumber string    `json:"phone_number,omitempty"`
	JID         string    `json:"jid,omitempty"`
	PushName    string    `json:"push_name,omitempty"`
	QRCode      string    `json:"qr_code,omitempty"`
	PairingCode string    `json:"pairing_code,omitempty"`
	UpdatedAt   time.Time `json:"updated_at"`
}

type SendMessageRequest struct {
	To                string `json:"to"`
	Type              string `json:"type"`
	Text              string `json:"text"`
	MediaURL          string `json:"media_url"`
	MediaBase64       string `json:"media_base64"`
	Filename          string `json:"filename"`
	MimeType          string `json:"mime_type"`
	Typing            bool   `json:"typing"`
	TypingDurationSec int    `json:"typing_duration_sec"`
}

type SendMessageResult struct {
	WAMessageID string    `json:"wa_message_id"`
	Recipient   string    `json:"recipient"`
	Timestamp   time.Time `json:"timestamp"`
}

type NumberCheckResult struct {
	Query        string `json:"query"`
	Normalized   string `json:"normalized"`
	IsRegistered bool   `json:"is_registered"`
	JID          string `json:"jid,omitempty"`
}

type ManagedSession struct {
	mu          sync.RWMutex
	deviceID    string
	db          *sql.DB
	dbPath      string
	client      *whatsmeow.Client
	status      string
	qrCode      string
	pairingCode string
	updatedAt   time.Time
}

type Manager struct {
	mu            sync.RWMutex
	sessionsDir   string
	logLevel      string
	maxMediaBytes int64
	notifier      *webhook.Notifier
	sessions      map[string]*ManagedSession
	httpClient    *http.Client
}

func NewManager(sessionsDir, logLevel string, maxMediaBytes int64, notifier *webhook.Notifier) (*Manager, error) {
	if err := os.MkdirAll(sessionsDir, 0700); err != nil {
		return nil, fmt.Errorf("create sessions dir: %w", err)
	}

	return &Manager{
		sessionsDir:   sessionsDir,
		logLevel:      logLevel,
		maxMediaBytes: maxMediaBytes,
		notifier:      notifier,
		sessions:      make(map[string]*ManagedSession),
		httpClient: &http.Client{
			Timeout: 30 * time.Second,
		},
	}, nil
}

// AutoReconnectExisting scans SESSIONS_DIR on startup and restores previously linked WhatsApp sessions.
func (m *Manager) AutoReconnectExisting(ctx context.Context) {
	entries, err := os.ReadDir(m.sessionsDir)
	if err != nil {
		log.Printf("[session] read sessions dir error: %v", err)
		return
	}

	for _, entry := range entries {
		if entry.IsDir() || !strings.HasSuffix(entry.Name(), ".db") {
			continue
		}
		deviceID := strings.TrimSuffix(entry.Name(), ".db")
		if !isSafeID(deviceID) {
			continue
		}

		sess, loadErr := m.getOrCreateSession(ctx, deviceID)
		if loadErr != nil {
			log.Printf("[session] skip %s: %v", deviceID, loadErr)
			continue
		}

		if sess.client.Store.ID != nil {
			log.Printf("[session] auto-reconnecting linked device %s (%s)", deviceID, sess.client.Store.ID.User)
			sess.setStatus("connecting", "", "")
			if connErr := sess.client.Connect(); connErr != nil {
				log.Printf("[session] reconnect error for %s: %v", deviceID, connErr)
				sess.setStatus("disconnected", "", "")
			}
		}
	}
}

func (m *Manager) Shutdown() {
	m.mu.Lock()
	defer m.mu.Unlock()

	for id, sess := range m.sessions {
		log.Printf("[session] disconnecting %s...", id)
		sess.client.Disconnect()
		if sess.db != nil {
			_ = sess.db.Close()
		}
	}
}

func (m *Manager) ListSnapshots() []SessionSnapshot {
	m.mu.RLock()
	defer m.mu.RUnlock()

	out := make([]SessionSnapshot, 0, len(m.sessions))
	for _, s := range m.sessions {
		out = append(out, s.snapshot())
	}
	return out
}

func (m *Manager) ActiveCount() int {
	m.mu.RLock()
	defer m.mu.RUnlock()

	count := 0
	for _, s := range m.sessions {
		if s.client.IsConnected() {
			count++
		}
	}
	return count
}

func (m *Manager) GetSnapshot(ctx context.Context, deviceID string) (SessionSnapshot, error) {
	if !isSafeID(deviceID) {
		return SessionSnapshot{}, errors.New("invalid device id")
	}

	m.mu.RLock()
	existing, ok := m.sessions[deviceID]
	m.mu.RUnlock()

	if ok {
		return existing.snapshot(), nil
	}

	return SessionSnapshot{
		DeviceID:  deviceID,
		Status:    "disconnected",
		UpdatedAt: time.Now(),
	}, nil
}

func (m *Manager) Connect(ctx context.Context, deviceID, mode, phone string) (SessionSnapshot, error) {
	if !isSafeID(deviceID) {
		return SessionSnapshot{}, errors.New("invalid device id")
	}

	sess, err := m.getOrCreateSession(ctx, deviceID)
	if err != nil {
		return SessionSnapshot{}, err
	}

	// Already authenticated session: simply ensure socket connection is live.
	if sess.client.Store.ID != nil {
		if !sess.client.IsConnected() {
			sess.setStatus("connecting", "", "")
			if err := sess.client.Connect(); err != nil && !errors.Is(err, whatsmeow.ErrAlreadyConnected) {
				return SessionSnapshot{}, fmt.Errorf("connect existing session: %w", err)
			}
		} else {
			sess.setStatus("connected", "", "")
		}
		return sess.snapshot(), nil
	}

	// Fresh unauthenticated session: disconnect stale socket if already open so QR channel binds cleanly.
	if sess.client.IsConnected() {
		sess.client.Disconnect()
		time.Sleep(300 * time.Millisecond)
	}

	qrChan, err := sess.client.GetQRChannel(context.Background())
	if err != nil && !errors.Is(err, whatsmeow.ErrQRStoreContainsID) {
		return SessionSnapshot{}, fmt.Errorf("init qr channel: %w", err)
	}

	firstQRReady := make(chan string, 1)
	go m.consumeQRChannel(sess, qrChan, firstQRReady)

	sess.setStatus("connecting", "", "")
	if err := sess.client.Connect(); err != nil && !errors.Is(err, whatsmeow.ErrAlreadyConnected) {
		return SessionSnapshot{}, fmt.Errorf("connect whatsapp socket: %w", err)
	}

	if strings.EqualFold(mode, "pair") {
		cleanPhone := digitsOnly(phone)
		if len(cleanPhone) < 8 {
			return SessionSnapshot{}, errors.New("valid international phone number is required for pairing mode")
		}

		// Wait until socket initializes (first QR event or short timeout) before calling PairPhone.
		select {
		case <-firstQRReady:
		case <-time.After(3 * time.Second):
		case <-ctx.Done():
			return SessionSnapshot{}, ctx.Err()
		}

		pairCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
		defer cancel()

		code, pairErr := sess.client.PairPhone(pairCtx, cleanPhone, true, whatsmeow.PairClientChrome, "Chrome (Linux)")
		if pairErr != nil {
			return SessionSnapshot{}, fmt.Errorf("generate pairing code: %w", pairErr)
		}

		sess.setStatus("pairing_waiting", "", code)
		m.notifier.Emit("device.pairing_code", deviceID, map[string]any{
			"pairing_code": code,
			"phone_number": cleanPhone,
		})
		return sess.snapshot(), nil
	}

	// QR mode: wait up to 5 seconds so initial response already includes the first QR string.
	select {
	case <-firstQRReady:
	case <-time.After(5 * time.Second):
	case <-ctx.Done():
		return SessionSnapshot{}, ctx.Err()
	}

	return sess.snapshot(), nil
}

func (m *Manager) Disconnect(ctx context.Context, deviceID string, logout bool) error {
	if !isSafeID(deviceID) {
		return errors.New("invalid device id")
	}

	m.mu.Lock()
	sess, ok := m.sessions[deviceID]
	if logout && ok {
		delete(m.sessions, deviceID)
	}
	m.mu.Unlock()

	if !ok {
		if logout {
			_ = m.removeSessionFiles(deviceID)
		}
		return nil
	}

	if logout {
		if sess.client.Store.ID != nil && sess.client.IsConnected() {
			logoutCtx, cancel := context.WithTimeout(ctx, 10*time.Second)
			_ = sess.client.Logout(logoutCtx)
			cancel()
		}
		sess.client.Disconnect()
		if sess.db != nil {
			_ = sess.db.Close()
		}
		_ = m.removeSessionFiles(deviceID)
		m.notifier.Emit("device.status", deviceID, map[string]any{
			"status": "logged_out",
			"reason": "manual_logout",
		})
		return nil
	}

	sess.client.Disconnect()
	sess.setStatus("disconnected", "", "")
	m.notifier.Emit("device.status", deviceID, map[string]any{
		"status": "disconnected",
		"reason": "manual_disconnect",
	})
	return nil
}

func (m *Manager) SendMessage(ctx context.Context, deviceID string, req SendMessageRequest) (SendMessageResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return SendMessageResult{}, err
	}

	trimmedTo := strings.TrimSpace(req.To)
	var recipientJID types.JID
	var cleanRecipient string
	if strings.HasSuffix(trimmedTo, "@g.us") {
		parsedJID, parseErr := types.ParseJID(trimmedTo)
		if parseErr != nil || parsedJID.Server != types.GroupServer {
			return SendMessageResult{}, errors.New("invalid group JID")
		}
		recipientJID = parsedJID
		cleanRecipient = parsedJID.String()
	} else {
		cleanRecipient = normalizePhone(trimmedTo)
		if cleanRecipient == "" {
			return SendMessageResult{}, errors.New("invalid recipient phone number (personal number or @g.us group JID required)")
		}
		recipientJID = types.NewJID(cleanRecipient, types.DefaultUserServer)
	}

	if req.Typing {
		dur := req.TypingDurationSec
		if dur <= 0 {
			dur = 2
		}
		if dur > 10 {
			dur = 10
		}
		_ = sess.client.SendPresence(ctx, types.PresenceAvailable)
		_ = sess.client.SendChatPresence(ctx, recipientJID, types.ChatPresenceComposing, types.ChatPresenceMediaText)
		select {
		case <-time.After(time.Duration(dur) * time.Second):
		case <-ctx.Done():
			return SendMessageResult{}, ctx.Err()
		}
		_ = sess.client.SendChatPresence(ctx, recipientJID, types.ChatPresencePaused, types.ChatPresenceMediaText)
	}

	msgType := strings.ToLower(strings.TrimSpace(req.Type))
	if msgType == "" {
		if req.MediaURL != "" || req.MediaBase64 != "" {
			msgType = "document"
		} else {
			msgType = "text"
		}
	}

	var waMsg *waE2E.Message
	switch msgType {
	case "text":
		if strings.TrimSpace(req.Text) == "" {
			return SendMessageResult{}, errors.New("text content cannot be empty")
		}
		waMsg = &waE2E.Message{
			Conversation: proto.String(req.Text),
		}
	case "image", "video", "audio", "document":
		rawBytes, detectedMime, filename, mediaErr := m.resolveMedia(ctx, req)
		if mediaErr != nil {
			return SendMessageResult{}, mediaErr
		}
		waMsg, err = m.buildMediaMessage(ctx, sess.client, msgType, rawBytes, detectedMime, filename, req.Text)
		if err != nil {
			return SendMessageResult{}, err
		}
	default:
		return SendMessageResult{}, fmt.Errorf("unsupported message type: %s", msgType)
	}

	sendCtx, cancel := context.WithTimeout(ctx, 30*time.Second)
	defer cancel()

	resp, err := sess.client.SendMessage(sendCtx, recipientJID, waMsg)
	if err != nil {
		return SendMessageResult{}, fmt.Errorf("whatsapp send failed: %w", err)
	}

	return SendMessageResult{
		WAMessageID: string(resp.ID),
		Recipient:   cleanRecipient,
		Timestamp:   resp.Timestamp,
	}, nil
}

func (m *Manager) CheckNumbers(ctx context.Context, deviceID string, numbers []string) ([]NumberCheckResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return nil, err
	}

	if len(numbers) == 0 {
		return []NumberCheckResult{}, nil
	}
	if len(numbers) > 500 {
		numbers = numbers[:500]
	}

	formatted := make([]string, 0, len(numbers))
	originalByPlus := make(map[string]string, len(numbers))
	for _, raw := range numbers {
		norm := normalizePhone(raw)
		if norm == "" {
			continue
		}
		plus := "+" + norm
		formatted = append(formatted, plus)
		originalByPlus[plus] = raw
	}

	if len(formatted) == 0 {
		return []NumberCheckResult{}, nil
	}

	checkCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	waRes, err := sess.client.IsOnWhatsApp(checkCtx, formatted)
	if err != nil {
		return nil, fmt.Errorf("whatsapp number check error: %w", err)
	}

	results := make([]NumberCheckResult, 0, len(waRes))
	for _, item := range waRes {
		norm := strings.TrimPrefix(item.Query, "+")
		orig := originalByPlus[item.Query]
		if orig == "" {
			orig = norm
		}
		results = append(results, NumberCheckResult{
			Query:        orig,
			Normalized:   norm,
			IsRegistered: item.IsIn,
			JID:          item.JID.String(),
		})
	}
	return results, nil
}

func (m *Manager) getConnectedSession(deviceID string) (*ManagedSession, error) {
	if !isSafeID(deviceID) {
		return nil, errors.New("invalid device id")
	}

	m.mu.RLock()
	sess, ok := m.sessions[deviceID]
	m.mu.RUnlock()

	if !ok || sess.client == nil || sess.client.Store.ID == nil || !sess.client.IsConnected() {
		return nil, errors.New("device is not connected to WhatsApp")
	}
	return sess, nil
}

func (m *Manager) getOrCreateSession(ctx context.Context, deviceID string) (*ManagedSession, error) {
	m.mu.Lock()
	defer m.mu.Unlock()

	if existing, ok := m.sessions[deviceID]; ok {
		return existing, nil
	}

	dbPath := filepath.Join(m.sessionsDir, deviceID+".db")
	dsn := fmt.Sprintf("file:%s?_pragma=journal_mode(WAL)&_pragma=foreign_keys(1)&_pragma=busy_timeout(5000)&_pragma=synchronous(NORMAL)", filepath.ToSlash(dbPath))

	db, err := sql.Open("sqlite", dsn)
	if err != nil {
		return nil, fmt.Errorf("open session sqlite: %w", err)
	}
	// Single writer per isolated device DB eliminates SQLITE_BUSY under heavy Signal ratchet updates.
	db.SetMaxOpenConns(1)

	dbLogger := waLog.Stdout("DB:"+deviceID, m.logLevel, false)
	container := sqlstore.NewWithDB(db, "sqlite", dbLogger)
	if err := container.Upgrade(ctx); err != nil {
		_ = db.Close()
		return nil, fmt.Errorf("upgrade whatsmeow sqlstore: %w", err)
	}

	deviceStore, err := container.GetFirstDevice(ctx)
	if err != nil {
		_ = db.Close()
		return nil, fmt.Errorf("get first device store: %w", err)
	}

	cliLogger := waLog.Stdout("WA:"+deviceID, m.logLevel, false)
	cli := whatsmeow.NewClient(deviceStore, cliLogger)

	sess := &ManagedSession{
		deviceID:  deviceID,
		db:        db,
		dbPath:    dbPath,
		client:    cli,
		status:    "disconnected",
		updatedAt: time.Now(),
	}

	cli.AddEventHandler(func(evt any) {
		m.handleWhatsAppEvent(sess, evt)
	})

	m.sessions[deviceID] = sess
	return sess, nil
}

func (m *Manager) consumeQRChannel(sess *ManagedSession, qrChan <-chan whatsmeow.QRChannelItem, firstQRReady chan<- string) {
	if qrChan == nil {
		return
	}
	sentFirst := false
	for item := range qrChan {
		switch item.Event {
		case "code":
			sess.setStatus("qr_waiting", item.Code, "")
			if !sentFirst {
				sentFirst = true
				select {
				case firstQRReady <- item.Code:
				default:
				}
			}
			m.notifier.Emit("device.qr", sess.deviceID, map[string]any{
				"qr_code": item.Code,
				"timeout": int(item.Timeout.Seconds()),
			})
		case "success":
			sess.setStatus("connected", "", "")
		case "timeout", "err-client-outdated", "err-scanned-without-multidevice":
			sess.setStatus("disconnected", "", "")
			m.notifier.Emit("device.status", sess.deviceID, map[string]any{
				"status": "disconnected",
				"reason": item.Event,
			})
		}
	}
}

func (m *Manager) handleWhatsAppEvent(sess *ManagedSession, rawEvt any) {
	switch evt := rawEvt.(type) {
	case *events.Connected:
		sess.setStatus("connected", "", "")
		_ = sess.client.SendPresence(context.Background(), types.PresenceAvailable)
		snap := sess.snapshot()
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status":       "connected",
			"phone_number": snap.PhoneNumber,
			"jid":          snap.JID,
			"push_name":    snap.PushName,
		})

	case *events.Disconnected:
		sess.setStatus("disconnected", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "disconnected",
			"reason": "socket_disconnected",
		})

	case *events.StreamReplaced:
		sess.setStatus("disconnected", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "disconnected",
			"reason": "stream_replaced",
		})

	case *events.LoggedOut:
		sess.setStatus("logged_out", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "logged_out",
			"reason": evt.Reason.String(),
		})

	case *events.Receipt:
		if evt.Chat.Server != types.DefaultUserServer && evt.Chat.Server != types.HiddenUserServer && evt.Chat.Server != types.GroupServer {
			return
		}
		mappedStatus := mapReceiptType(evt.Type)
		if mappedStatus == "" {
			return
		}
		for _, msgID := range evt.MessageIDs {
			m.notifier.Emit("message.status", sess.deviceID, map[string]any{
				"wa_message_id": string(msgID),
				"status":        mappedStatus,
				"recipient":     evt.Chat.User,
				"receipt_at":    evt.Timestamp.Unix(),
			})
		}

	case *events.Message:
		// Ignore status broadcasts, newsletters, and our own outbound echoes.
		if evt.Info.IsFromMe {
			return
		}
		if evt.Info.Chat.Server != types.DefaultUserServer && evt.Info.Chat.Server != types.HiddenUserServer && evt.Info.Chat.Server != types.GroupServer {
			return
		}

		senderPhone := evt.Info.Sender.User
		if evt.Info.SenderAlt.Server == types.DefaultUserServer && evt.Info.SenderAlt.User != "" {
			senderPhone = evt.Info.SenderAlt.User
		}

		// Anti-revoke: emit message.revoked when sender deletes a message for everyone.
		if pm := evt.Message.GetProtocolMessage(); pm != nil && pm.GetType() == waE2E.ProtocolMessage_REVOKE && pm.GetKey() != nil {
			m.notifier.Emit("message.revoked", sess.deviceID, map[string]any{
				"wa_message_id": pm.GetKey().GetID(),
				"chat_jid":      evt.Info.Chat.String(),
				"is_group":      evt.Info.IsGroup,
				"revoked_by":    senderPhone,
				"revoked_at":    evt.Info.Timestamp.Unix(),
			})
			return
		}

		msgType, textBody, mimeType, fileName, downloadable := extractInboundContent(evt.Message)
		if msgType == "" {
			return
		}

		var mediaBase64 string
		if downloadable != nil {
			dlCtx, cancel := context.WithTimeout(context.Background(), 20*time.Second)
			data, dlErr := sess.client.Download(dlCtx, downloadable)
			cancel()
			if dlErr != nil {
				log.Printf("[session] download inbound %s failed for %s: %v", msgType, sess.deviceID, dlErr)
			} else if int64(len(data)) > 0 && int64(len(data)) <= 5*1024*1024 && int64(len(data)) <= m.maxMediaBytes {
				if mimeType == "" {
					mimeType = http.DetectContentType(data)
				}
				if fileName == "" {
					fileName = defaultFilename(mimeType)
				}
				mediaBase64 = base64.StdEncoding.EncodeToString(data)
			}
		}

		fromValue := senderPhone
		groupName := ""
		if evt.Info.IsGroup {
			fromValue = evt.Info.Chat.String()
			gCtx, gCancel := context.WithTimeout(context.Background(), 3*time.Second)
			if gInfo, gErr := sess.client.GetGroupInfo(gCtx, evt.Info.Chat); gErr == nil && gInfo != nil {
				groupName = gInfo.Name
			}
			gCancel()
		}

		payload := map[string]any{
			"wa_message_id": string(evt.Info.ID),
			"from":          fromValue,
			"sender_phone":  senderPhone,
			"sender_jid":    evt.Info.Sender.String(),
			"chat_jid":      evt.Info.Chat.String(),
			"is_group":      evt.Info.IsGroup,
			"group_name":    groupName,
			"push_name":     evt.Info.PushName,
			"type":          msgType,
			"text":          textBody,
			"mime_type":     mimeType,
			"filename":      fileName,
			"received_at":   evt.Info.Timestamp.Unix(),
		}
		if mediaBase64 != "" {
			payload["media_base64"] = mediaBase64
		}

		m.notifier.Emit("message.received", sess.deviceID, payload)
	}
}

func (m *Manager) resolveMedia(ctx context.Context, req SendMessageRequest) ([]byte, string, string, error) {
	filename := strings.TrimSpace(req.Filename)
	mimeType := strings.TrimSpace(req.MimeType)

	if req.MediaBase64 != "" {
		raw, err := base64.StdEncoding.DecodeString(req.MediaBase64)
		if err != nil {
			return nil, "", "", fmt.Errorf("invalid media_base64: %w", err)
		}
		if int64(len(raw)) > m.maxMediaBytes {
			return nil, "", "", fmt.Errorf("media exceeds max size (%d MB)", m.maxMediaBytes/(1024*1024))
		}
		if mimeType == "" {
			mimeType = http.DetectContentType(raw)
		}
		if filename == "" {
			filename = defaultFilename(mimeType)
		}
		return raw, mimeType, filename, nil
	}

	if req.MediaURL == "" {
		return nil, "", "", errors.New("media_url or media_base64 is required for media messages")
	}

	httpReq, err := http.NewRequestWithContext(ctx, http.MethodGet, req.MediaURL, nil)
	if err != nil {
		return nil, "", "", fmt.Errorf("invalid media_url: %w", err)
	}

	resp, err := m.httpClient.Do(httpReq)
	if err != nil {
		return nil, "", "", fmt.Errorf("download media_url failed: %w", err)
	}
	defer resp.Body.Close()

	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return nil, "", "", fmt.Errorf("media_url returned status %d", resp.StatusCode)
	}

	limited := io.LimitReader(resp.Body, m.maxMediaBytes+1)
	raw, err := io.ReadAll(limited)
	if err != nil {
		return nil, "", "", fmt.Errorf("read media_url body: %w", err)
	}
	if int64(len(raw)) > m.maxMediaBytes {
		return nil, "", "", fmt.Errorf("media exceeds max size (%d MB)", m.maxMediaBytes/(1024*1024))
	}

	if mimeType == "" {
		mimeType = strings.Split(resp.Header.Get("Content-Type"), ";")[0]
	}
	if mimeType == "" || mimeType == "application/octet-stream" {
		mimeType = http.DetectContentType(raw)
	}
	if filename == "" {
		base := filepath.Base(strings.Split(req.MediaURL, "?")[0])
		if base != "" && base != "." && base != "/" {
			filename = base
		} else {
			filename = defaultFilename(mimeType)
		}
	}

	return raw, mimeType, filename, nil
}

func (m *Manager) buildMediaMessage(ctx context.Context, cli *whatsmeow.Client, msgType string, data []byte, mimeType, filename, caption string) (*waE2E.Message, error) {
	uploadCtx, cancel := context.WithTimeout(ctx, 45*time.Second)
	defer cancel()

	fileLen := uint64(len(data))

	switch msgType {
	case "image":
		up, err := cli.Upload(uploadCtx, data, whatsmeow.MediaImage)
		if err != nil {
			return nil, fmt.Errorf("upload image: %w", err)
		}
		return &waE2E.Message{
			ImageMessage: &waE2E.ImageMessage{
				URL:           proto.String(up.URL),
				DirectPath:    proto.String(up.DirectPath),
				MediaKey:      up.MediaKey,
				Mimetype:      proto.String(mimeType),
				FileEncSHA256: up.FileEncSHA256,
				FileSHA256:    up.FileSHA256,
				FileLength:    proto.Uint64(fileLen),
				Caption:       proto.String(caption),
			},
		}, nil

	case "video":
		up, err := cli.Upload(uploadCtx, data, whatsmeow.MediaVideo)
		if err != nil {
			return nil, fmt.Errorf("upload video: %w", err)
		}
		return &waE2E.Message{
			VideoMessage: &waE2E.VideoMessage{
				URL:           proto.String(up.URL),
				DirectPath:    proto.String(up.DirectPath),
				MediaKey:      up.MediaKey,
				Mimetype:      proto.String(mimeType),
				FileEncSHA256: up.FileEncSHA256,
				FileSHA256:    up.FileSHA256,
				FileLength:    proto.Uint64(fileLen),
				Caption:       proto.String(caption),
			},
		}, nil

	case "audio":
		up, err := cli.Upload(uploadCtx, data, whatsmeow.MediaAudio)
		if err != nil {
			return nil, fmt.Errorf("upload audio: %w", err)
		}
		return &waE2E.Message{
			AudioMessage: &waE2E.AudioMessage{
				URL:           proto.String(up.URL),
				DirectPath:    proto.String(up.DirectPath),
				MediaKey:      up.MediaKey,
				Mimetype:      proto.String(mimeType),
				FileEncSHA256: up.FileEncSHA256,
				FileSHA256:    up.FileSHA256,
				FileLength:    proto.Uint64(fileLen),
			},
		}, nil

	default:
		up, err := cli.Upload(uploadCtx, data, whatsmeow.MediaDocument)
		if err != nil {
			return nil, fmt.Errorf("upload document: %w", err)
		}
		return &waE2E.Message{
			DocumentMessage: &waE2E.DocumentMessage{
				URL:           proto.String(up.URL),
				DirectPath:    proto.String(up.DirectPath),
				MediaKey:      up.MediaKey,
				Mimetype:      proto.String(mimeType),
				FileEncSHA256: up.FileEncSHA256,
				FileSHA256:    up.FileSHA256,
				FileLength:    proto.Uint64(fileLen),
				FileName:      proto.String(filename),
				Title:         proto.String(filename),
				Caption:       proto.String(caption),
			},
		}, nil
	}
}

func (m *Manager) removeSessionFiles(deviceID string) error {
	base := filepath.Join(m.sessionsDir, deviceID+".db")
	for _, suffix := range []string{"", "-wal", "-shm"} {
		_ = os.Remove(base + suffix)
	}
	return nil
}

func (s *ManagedSession) setStatus(status, qr, pairCode string) {
	s.mu.Lock()
	defer s.mu.Unlock()
	s.status = status
	s.qrCode = qr
	s.pairingCode = pairCode
	s.updatedAt = time.Now()
}

func (s *ManagedSession) snapshot() SessionSnapshot {
	s.mu.RLock()
	defer s.mu.RUnlock()

	snap := SessionSnapshot{
		DeviceID:    s.deviceID,
		Status:      s.status,
		QRCode:      s.qrCode,
		PairingCode: s.pairingCode,
		UpdatedAt:   s.updatedAt,
	}

	if s.client != nil && s.client.Store != nil && s.client.Store.ID != nil {
		snap.JID = s.client.Store.ID.String()
		snap.PhoneNumber = s.client.Store.ID.User
		snap.PushName = s.client.Store.PushName
		if s.client.IsConnected() {
			snap.Status = "connected"
			snap.QRCode = ""
			snap.PairingCode = ""
		}
	}

	return snap
}

func mapReceiptType(rt types.ReceiptType) string {
	switch rt {
	case types.ReceiptTypeDelivered:
		return "delivered"
	case types.ReceiptTypeRead, types.ReceiptTypePlayed:
		return "read"
	case types.ReceiptTypeSender:
		return "sent"
	default:
		return ""
	}
}

func extractInboundContent(msg *waE2E.Message) (msgType, body, mimeType, fileName string, downloadable whatsmeow.DownloadableMessage) {
	if msg == nil {
		return "", "", "", "", nil
	}
	if txt := msg.GetConversation(); txt != "" {
		return "text", txt, "", "", nil
	}
	if ext := msg.GetExtendedTextMessage(); ext != nil && ext.GetText() != "" {
		return "text", ext.GetText(), "", "", nil
	}
	if img := msg.GetImageMessage(); img != nil {
		return "image", img.GetCaption(), img.GetMimetype(), "", img
	}
	if stk := msg.GetStickerMessage(); stk != nil {
		mimeType = stk.GetMimetype()
		if mimeType == "" {
			mimeType = "image/webp"
		}
		return "sticker", "", mimeType, "sticker.webp", stk
	}
	if doc := msg.GetDocumentMessage(); doc != nil {
		return "document", doc.GetCaption(), doc.GetMimetype(), doc.GetFileName(), doc
	}
	if vid := msg.GetVideoMessage(); vid != nil {
		return "video", vid.GetCaption(), vid.GetMimetype(), "", vid
	}
	if aud := msg.GetAudioMessage(); aud != nil {
		return "audio", "", aud.GetMimetype(), "", aud
	}
	return "", "", "", "", nil
}

func defaultFilename(mimeType string) string {
	exts, _ := mime.ExtensionsByType(mimeType)
	if len(exts) > 0 {
		return "attachment" + exts[0]
	}
	return "attachment.bin"
}

func normalizePhone(raw string) string {
	raw = strings.TrimSpace(raw)
	if strings.Contains(raw, "@g.us") || strings.Contains(raw, "broadcast") {
		return ""
	}
	if idx := strings.IndexByte(raw, '@'); idx > 0 {
		raw = raw[:idx]
	}
	digits := digitsOnly(raw)
	if strings.HasPrefix(digits, "08") {
		digits = "62" + digits[1:]
	}
	if len(digits) < 8 || len(digits) > 16 {
		return ""
	}
	return digits
}

func digitsOnly(s string) string {
	var b strings.Builder
	for _, r := range s {
		if unicode.IsDigit(r) {
			b.WriteRune(r)
		}
	}
	return b.String()
}

func isSafeID(id string) bool {
	if len(id) < 3 || len(id) > 64 {
		return false
	}
	for _, r := range id {
		if !unicode.IsLetter(r) && !unicode.IsDigit(r) && r != '-' && r != '_' {
			return false
		}
	}
	return true
}
