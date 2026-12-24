package session

import (
	"context"
	"database/sql"
	"encoding/base64"
	"encoding/json"
	"errors"
	"fmt"
	"html"
	"io"
	"log"
	"mime"
	"net"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"regexp"
	"sort"
	"strings"
	"sync"
	"time"
	"unicode"

	"github.com/wagateway/wa-engine/internal/webhook"
	"go.mau.fi/whatsmeow"
	"go.mau.fi/whatsmeow/proto/waE2E"
	"go.mau.fi/whatsmeow/proto/waHistorySync"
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
	To                  string   `json:"to"`
	Type                string   `json:"type"`
	Text                string   `json:"text"`
	MediaURL            string   `json:"media_url"`
	MediaBase64         string   `json:"media_base64"`
	Filename            string   `json:"filename"`
	MimeType            string   `json:"mime_type"`
	Typing              bool     `json:"typing"`
	TypingDurationSec   int      `json:"typing_duration_sec"`
	ReplyMessageID      string   `json:"reply_message_id,omitempty"`
	ReplySender         string   `json:"reply_sender,omitempty"`
	ReplyText           string   `json:"reply_text,omitempty"`
	Mentions            []string `json:"mentions,omitempty"`
	Latitude            float64  `json:"latitude,omitempty"`
	Longitude           float64  `json:"longitude,omitempty"`
	LocationName        string   `json:"location_name,omitempty"`
	LocationAddress     string   `json:"location_address,omitempty"`
	ContactName         string   `json:"contact_name,omitempty"`
	ContactPhone        string   `json:"contact_phone,omitempty"`
	VCard               string   `json:"vcard,omitempty"`
	PollQuestion        string   `json:"poll_question,omitempty"`
	PollOptions         []string `json:"poll_options,omitempty"`
	PollSelectableCount int      `json:"poll_selectable_count,omitempty"`
	Forward             bool     `json:"forward,omitempty"`
	LinkPreview         bool     `json:"link_preview,omitempty"`
	ViewOnce            bool     `json:"view_once,omitempty"`
}

type GroupSettingsUpdate struct {
	Announce     *bool `json:"announce,omitempty"`
	Locked       *bool `json:"locked,omitempty"`
	ApprovalMode *bool `json:"approval_mode,omitempty"`
	EphemeralSec *int  `json:"ephemeral_sec,omitempty"`
}

type GroupParticipantInfo struct {
	JID          string `json:"jid"`
	Phone        string `json:"phone,omitempty"`
	IsAdmin      bool   `json:"is_admin"`
	IsSuperAdmin bool   `json:"is_super_admin"`
}

type GroupDetailInfo struct {
	JID              string                 `json:"jid"`
	Name             string                 `json:"name"`
	Topic            string                 `json:"topic,omitempty"`
	OwnerJID         string                 `json:"owner_jid,omitempty"`
	IsAnnounce       bool                   `json:"is_announce"`
	IsLocked         bool                   `json:"is_locked"`
	ParticipantCount int                    `json:"participant_count"`
	Participants     []GroupParticipantInfo `json:"participants"`
}

type GroupInfo struct {
	JID              string `json:"jid"`
	Name             string `json:"name"`
	Topic            string `json:"topic,omitempty"`
	ParticipantCount int    `json:"participant_count"`
	OwnerJID         string `json:"owner_jid,omitempty"`
	IsAnnounce       bool   `json:"is_announce"`
}

type AvatarInfo struct {
	JID string `json:"jid"`
	URL string `json:"url"`
	ID  string `json:"id,omitempty"`
}

type PhonebookContact struct {
	JID          string `json:"jid"`
	Phone        string `json:"phone"`
	Name         string `json:"name"`
	FullName     string `json:"full_name,omitempty"`
	FirstName    string `json:"first_name,omitempty"`
	BusinessName string `json:"business_name,omitempty"`
	PushName     string `json:"push_name,omitempty"`
	IsSaved      bool   `json:"is_saved"`
}

type RequestChatHistoryRequest struct {
	ChatJID         string `json:"chat_jid"`
	Count           int    `json:"count"`
	AnchorMessageID string `json:"anchor_message_id"`
	AnchorIsFromMe  bool   `json:"anchor_is_from_me"`
	AnchorTimestamp int64  `json:"anchor_timestamp"`
}

type RequestChatHistoryResult struct {
	Status          string `json:"status"`
	ChatJID         string `json:"chat_jid"`
	RequestedCount  int    `json:"requested_count"`
	AnchorMessageID string `json:"anchor_message_id"`
	AnchorTimestamp int64  `json:"anchor_timestamp"`
}

type cachedGroupName struct {
	name      string
	expiresAt time.Time
}

type cachedAvatar struct {
	info      AvatarInfo
	expiresAt time.Time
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
	mu               sync.RWMutex
	deviceID         string
	db               *sql.DB
	dbPath           string
	client           *whatsmeow.Client
	status           string
	qrCode           string
	pairingCode      string
	manualDisconnect bool
	reconnecting     bool
	updatedAt        time.Time
}

type Manager struct {
	mu             sync.RWMutex
	sessionsDir    string
	mediaDir       string
	logLevel       string
	maxMediaBytes  int64
	autoDLMaxBytes int64
	notifier       *webhook.Notifier
	sessions       map[string]*ManagedSession
	httpClient     *http.Client
	groupCacheMu   sync.RWMutex
	groupCache     map[string]cachedGroupName
	avatarCacheMu  sync.RWMutex
	avatarCache    map[string]cachedAvatar
	autoDLMu       sync.RWMutex
	autoDL         map[string]map[string]struct{}
}

func NewManager(sessionsDir, mediaDir, logLevel string, maxMediaBytes int64, notifier *webhook.Notifier) (*Manager, error) {
	if err := os.MkdirAll(sessionsDir, 0700); err != nil {
		return nil, fmt.Errorf("create sessions dir: %w", err)
	}
	if mediaDir == "" {
		mediaDir = "./storage/media"
	}
	if err := os.MkdirAll(mediaDir, 0700); err != nil {
		return nil, fmt.Errorf("create media dir: %w", err)
	}

	m := &Manager{
		sessionsDir:    sessionsDir,
		mediaDir:       mediaDir,
		logLevel:       logLevel,
		maxMediaBytes:  maxMediaBytes,
		autoDLMaxBytes: 500 * 1024 * 1024,
		notifier:       notifier,
		sessions:       make(map[string]*ManagedSession),
		groupCache:     make(map[string]cachedGroupName),
		avatarCache:    make(map[string]cachedAvatar),
		autoDL:         make(map[string]map[string]struct{}),
		httpClient: &http.Client{
			Timeout: 30 * time.Second,
		},
	}
	m.loadAllAutoDownloadRules()

	return m, nil
}

func (m *Manager) SetAutoDownloadMaxBytes(maxBytes int64) {
	m.autoDLMu.Lock()
	defer m.autoDLMu.Unlock()
	if maxBytes >= 0 {
		m.autoDLMaxBytes = maxBytes
	}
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
	sess.setManualDisconnect(false)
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

		code, pairErr := sess.client.PairPhone(pairCtx, cleanPhone, true, whatsmeow.PairClientChrome, "Chrome (macOS)")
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
		sess.setManualDisconnect(true)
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

	sess.setManualDisconnect(true)
	sess.client.Disconnect()
	sess.setStatus("disconnected", "", "")
	m.notifier.Emit("device.status", deviceID, map[string]any{
		"status": "disconnected",
		"reason": "manual_disconnect",
	})
	return nil
}

func (m *Manager) Reconnect(ctx context.Context, deviceID string) (SessionSnapshot, error) {
	if !isSafeID(deviceID) {
		return SessionSnapshot{}, errors.New("invalid device id")
	}

	sess, err := m.getOrCreateSession(ctx, deviceID)
	if err != nil {
		return SessionSnapshot{}, err
	}

	if sess.client.Store.ID == nil {
		return SessionSnapshot{}, errors.New("device is not paired yet; use connect endpoint first")
	}

	sess.setManualDisconnect(false)
	if sess.client.IsConnected() {
		sess.client.Disconnect()
		time.Sleep(300 * time.Millisecond)
	}

	sess.setStatus("connecting", "", "")
	sess.setManualDisconnect(false)
	if err := sess.client.Connect(); err != nil && !errors.Is(err, whatsmeow.ErrAlreadyConnected) {
		sess.setStatus("disconnected", "", "")
		return SessionSnapshot{}, fmt.Errorf("reconnect whatsapp socket: %w", err)
	}

	return sess.snapshot(), nil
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
	ctxInfo := buildContextInfo(req, recipientJID)
	switch msgType {
	case "text":
		if strings.TrimSpace(req.Text) == "" {
			return SendMessageResult{}, errors.New("text content cannot be empty")
		}
		var previewURL, previewTitle, previewDesc string
		if req.LinkPreview {
			previewURL, previewTitle, previewDesc = m.fetchLinkPreview(ctx, req.Text)
		}
		if ctxInfo != nil || previewURL != "" {
			extMsg := &waE2E.ExtendedTextMessage{
				Text:        proto.String(req.Text),
				ContextInfo: ctxInfo,
			}
			if previewURL != "" {
				extMsg.MatchedText = proto.String(previewURL)
				if previewTitle != "" {
					extMsg.Title = proto.String(previewTitle)
				}
				if previewDesc != "" {
					extMsg.Description = proto.String(previewDesc)
				}
			}
			waMsg = &waE2E.Message{ExtendedTextMessage: extMsg}
		} else {
			waMsg = &waE2E.Message{
				Conversation: proto.String(req.Text),
			}
		}
	case "image", "video", "audio", "document", "sticker":
		rawBytes, detectedMime, filename, mediaErr := m.resolveMedia(ctx, req)
		if mediaErr != nil {
			return SendMessageResult{}, mediaErr
		}
		waMsg, err = m.buildMediaMessage(ctx, sess.client, msgType, rawBytes, detectedMime, filename, req.Text)
		if err != nil {
			return SendMessageResult{}, err
		}
		attachContextInfo(waMsg, ctxInfo)
		if req.ViewOnce && (msgType == "image" || msgType == "video") {
			if waMsg.ImageMessage != nil {
				waMsg.ImageMessage.ViewOnce = proto.Bool(true)
			}
			if waMsg.VideoMessage != nil {
				waMsg.VideoMessage.ViewOnce = proto.Bool(true)
			}
			waMsg = &waE2E.Message{
				ViewOnceMessageV2: &waE2E.FutureProofMessage{
					Message: waMsg,
				},
			}
		}
	case "location":
		if req.Latitude == 0 && req.Longitude == 0 {
			return SendMessageResult{}, errors.New("latitude and longitude are required for location message")
		}
		locMsg := &waE2E.LocationMessage{
			DegreesLatitude:  proto.Float64(req.Latitude),
			DegreesLongitude: proto.Float64(req.Longitude),
			ContextInfo:      ctxInfo,
		}
		if strings.TrimSpace(req.LocationName) != "" {
			locMsg.Name = proto.String(strings.TrimSpace(req.LocationName))
		}
		if strings.TrimSpace(req.LocationAddress) != "" {
			locMsg.Address = proto.String(strings.TrimSpace(req.LocationAddress))
		}
		waMsg = &waE2E.Message{LocationMessage: locMsg}
	case "contact":
		displayName := strings.TrimSpace(req.ContactName)
		vcard := strings.TrimSpace(req.VCard)
		if vcard == "" {
			normPhone := normalizePhone(req.ContactPhone)
			if displayName == "" || normPhone == "" {
				return SendMessageResult{}, errors.New("contact_name and contact_phone (or vcard) are required")
			}
			vcard = fmt.Sprintf("BEGIN:VCARD\nVERSION:3.0\nFN:%s\nTEL;type=CELL;waid=%s:+%s\nEND:VCARD", displayName, normPhone, normPhone)
		}
		if displayName == "" {
			displayName = "Kontak"
		}
		waMsg = &waE2E.Message{
			ContactMessage: &waE2E.ContactMessage{
				DisplayName: proto.String(displayName),
				Vcard:       proto.String(vcard),
				ContextInfo: ctxInfo,
			},
		}
	case "poll":
		question := strings.TrimSpace(req.PollQuestion)
		if question == "" {
			question = strings.TrimSpace(req.Text)
		}
		options := make([]string, 0, len(req.PollOptions))
		for _, opt := range req.PollOptions {
			if trimmed := strings.TrimSpace(opt); trimmed != "" {
				options = append(options, trimmed)
			}
		}
		if question == "" || len(options) < 2 {
			return SendMessageResult{}, errors.New("poll_question and at least 2 poll_options are required")
		}
		selectable := req.PollSelectableCount
		if selectable <= 0 {
			selectable = 1
		}
		if selectable > len(options) {
			selectable = len(options)
		}
		waMsg = sess.client.BuildPollCreation(question, options, selectable)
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

func (m *Manager) RevokeMessage(ctx context.Context, deviceID, messageID, to string) (SendMessageResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return SendMessageResult{}, err
	}
	if strings.TrimSpace(messageID) == "" {
		return SendMessageResult{}, errors.New("message_id is required")
	}

	recipientJID, cleanRecipient, err := parseRecipientJID(to)
	if err != nil {
		return SendMessageResult{}, err
	}

	revokeMsg := sess.client.BuildRevoke(recipientJID, types.EmptyJID, types.MessageID(strings.TrimSpace(messageID)))
	sendCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	resp, err := sess.client.SendMessage(sendCtx, recipientJID, revokeMsg)
	if err != nil {
		return SendMessageResult{}, fmt.Errorf("whatsapp revoke failed: %w", err)
	}

	return SendMessageResult{
		WAMessageID: string(resp.ID),
		Recipient:   cleanRecipient,
		Timestamp:   resp.Timestamp,
	}, nil
}

func (m *Manager) EditMessage(ctx context.Context, deviceID, messageID, to, newText string) (SendMessageResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return SendMessageResult{}, err
	}
	if strings.TrimSpace(messageID) == "" {
		return SendMessageResult{}, errors.New("message_id is required")
	}
	if strings.TrimSpace(newText) == "" {
		return SendMessageResult{}, errors.New("text cannot be empty")
	}

	recipientJID, cleanRecipient, err := parseRecipientJID(to)
	if err != nil {
		return SendMessageResult{}, err
	}

	editPayload := &waE2E.Message{
		Conversation: proto.String(newText),
	}
	editMsg := sess.client.BuildEdit(recipientJID, types.MessageID(strings.TrimSpace(messageID)), editPayload)
	sendCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	resp, err := sess.client.SendMessage(sendCtx, recipientJID, editMsg)
	if err != nil {
		return SendMessageResult{}, fmt.Errorf("whatsapp edit failed: %w", err)
	}

	return SendMessageResult{
		WAMessageID: string(resp.ID),
		Recipient:   cleanRecipient,
		Timestamp:   resp.Timestamp,
	}, nil
}

func (m *Manager) ReactMessage(ctx context.Context, deviceID, messageID, to, reaction string, fromMe bool, participant string) (SendMessageResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return SendMessageResult{}, err
	}
	if strings.TrimSpace(messageID) == "" {
		return SendMessageResult{}, errors.New("message_id is required")
	}

	recipientJID, cleanRecipient, err := parseRecipientJID(to)
	if err != nil {
		return SendMessageResult{}, err
	}

	var senderJID types.JID
	if participant != "" {
		if parsed, parseErr := types.ParseJID(participant); parseErr == nil {
			senderJID = parsed
		} else if norm := normalizePhone(participant); norm != "" {
			senderJID = types.NewJID(norm, types.DefaultUserServer)
		}
	}

	reactMsg := sess.client.BuildReaction(recipientJID, senderJID, types.MessageID(strings.TrimSpace(messageID)), reaction)
	// Ensure FromMe matches the target message key when reacting to outbound messages.
	if rm := reactMsg.GetReactionMessage(); rm != nil && rm.Key != nil {
		rm.Key.FromMe = proto.Bool(fromMe)
	}

	sendCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	resp, err := sess.client.SendMessage(sendCtx, recipientJID, reactMsg)
	if err != nil {
		return SendMessageResult{}, fmt.Errorf("whatsapp reaction failed: %w", err)
	}

	return SendMessageResult{
		WAMessageID: string(resp.ID),
		Recipient:   cleanRecipient,
		Timestamp:   resp.Timestamp,
	}, nil
}

func (m *Manager) MarkRead(ctx context.Context, deviceID, to string, messageIDs []string, sender string) error {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return err
	}
	if len(messageIDs) == 0 {
		return errors.New("message_ids cannot be empty")
	}

	chatJID, _, err := parseRecipientJID(to)
	if err != nil {
		return err
	}

	senderJID := chatJID
	if sender != "" {
		if parsed, parseErr := types.ParseJID(sender); parseErr == nil {
			senderJID = parsed
		} else if norm := normalizePhone(sender); norm != "" {
			senderJID = types.NewJID(norm, types.DefaultUserServer)
		}
	}

	ids := make([]types.MessageID, 0, len(messageIDs))
	for _, id := range messageIDs {
		trimmed := strings.TrimSpace(id)
		if trimmed != "" {
			ids = append(ids, types.MessageID(trimmed))
		}
	}
	if len(ids) == 0 {
		return errors.New("no valid message_ids provided")
	}

	readCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()

	if err := sess.client.MarkRead(readCtx, ids, time.Now(), chatJID, senderJID); err != nil {
		return fmt.Errorf("whatsapp mark read failed: %w", err)
	}
	return nil
}

func (m *Manager) ListGroups(ctx context.Context, deviceID string) ([]GroupInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return nil, err
	}

	gCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	groups, err := sess.client.GetJoinedGroups(gCtx)
	if err != nil {
		return nil, fmt.Errorf("fetch joined groups: %w", err)
	}

	now := time.Now()
	out := make([]GroupInfo, 0, len(groups))
	m.groupCacheMu.Lock()
	for _, g := range groups {
		if g == nil {
			continue
		}
		jidStr := g.JID.String()
		m.groupCache[jidStr] = cachedGroupName{
			name:      g.Name,
			expiresAt: now.Add(15 * time.Minute),
		}
		out = append(out, GroupInfo{
			JID:              jidStr,
			Name:             g.Name,
			Topic:            g.Topic,
			ParticipantCount: len(g.Participants),
			OwnerJID:         g.OwnerJID.String(),
			IsAnnounce:       g.IsAnnounce,
		})
	}
	m.groupCacheMu.Unlock()

	return out, nil
}

func (m *Manager) GetGroupDetail(ctx context.Context, deviceID, rawGroupJID string) (GroupDetailInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return GroupDetailInfo{}, err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return GroupDetailInfo{}, err
	}
	gCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()

	g, err := sess.client.GetGroupInfo(gCtx, groupJID)
	if err != nil {
		return GroupDetailInfo{}, fmt.Errorf("fetch group info: %w", err)
	}

	participants := make([]GroupParticipantInfo, 0, len(g.Participants))
	for _, p := range g.Participants {
		participants = append(participants, GroupParticipantInfo{
			JID:          p.JID.String(),
			Phone:        m.resolvePhoneFromJID(sess.client, p.JID, p.PhoneNumber),
			IsAdmin:      p.IsAdmin,
			IsSuperAdmin: p.IsSuperAdmin,
		})
	}

	return GroupDetailInfo{
		JID:              g.JID.String(),
		Name:             g.Name,
		Topic:            g.Topic,
		OwnerJID:         g.OwnerJID.String(),
		IsAnnounce:       g.IsAnnounce,
		IsLocked:         g.IsLocked,
		ParticipantCount: len(participants),
		Participants:     participants,
	}, nil
}

func (m *Manager) CreateGroup(ctx context.Context, deviceID, name string, rawParticipants []string) (GroupDetailInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return GroupDetailInfo{}, err
	}
	name = strings.TrimSpace(name)
	if name == "" || len([]rune(name)) > 25 {
		return GroupDetailInfo{}, errors.New("group name is required and must be at most 25 characters")
	}

	participants := parseParticipantJIDs(rawParticipants)
	gCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	g, err := sess.client.CreateGroup(gCtx, whatsmeow.ReqCreateGroup{
		Name:         name,
		Participants: participants,
	})
	if err != nil {
		return GroupDetailInfo{}, fmt.Errorf("create group failed: %w", err)
	}

	m.groupCacheMu.Lock()
	m.groupCache[g.JID.String()] = cachedGroupName{name: g.Name, expiresAt: time.Now().Add(15 * time.Minute)}
	m.groupCacheMu.Unlock()

	return GroupDetailInfo{
		JID:              g.JID.String(),
		Name:             g.Name,
		Topic:            g.Topic,
		OwnerJID:         g.OwnerJID.String(),
		IsAnnounce:       g.IsAnnounce,
		IsLocked:         g.IsLocked,
		ParticipantCount: len(g.Participants),
	}, nil
}

func (m *Manager) UpdateGroupParticipants(ctx context.Context, deviceID, rawGroupJID, action string, rawParticipants []string) ([]GroupParticipantInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return nil, err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return nil, err
	}

	var waAction whatsmeow.ParticipantChange
	switch strings.ToLower(strings.TrimSpace(action)) {
	case "add":
		waAction = whatsmeow.ParticipantChangeAdd
	case "remove":
		waAction = whatsmeow.ParticipantChangeRemove
	case "promote":
		waAction = whatsmeow.ParticipantChangePromote
	case "demote":
		waAction = whatsmeow.ParticipantChangeDemote
	default:
		return nil, errors.New("invalid participant action (allowed: add, remove, promote, demote)")
	}

	participants := parseParticipantJIDs(rawParticipants)
	if len(participants) == 0 {
		return nil, errors.New("at least one valid participant phone/JID is required")
	}

	gCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	res, err := sess.client.UpdateGroupParticipants(gCtx, groupJID, participants, waAction)
	if err != nil {
		return nil, fmt.Errorf("update group participants failed: %w", err)
	}

	out := make([]GroupParticipantInfo, 0, len(res))
	for _, p := range res {
		out = append(out, GroupParticipantInfo{
			JID:          p.JID.String(),
			Phone:        p.JID.User,
			IsAdmin:      p.IsAdmin,
			IsSuperAdmin: p.IsSuperAdmin,
		})
	}
	return out, nil
}

func (m *Manager) GetGroupInviteLink(ctx context.Context, deviceID, rawGroupJID string, reset bool) (string, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return "", err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return "", err
	}

	gCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()

	link, err := sess.client.GetGroupInviteLink(gCtx, groupJID, reset)
	if err != nil {
		return "", fmt.Errorf("get group invite link failed: %w", err)
	}
	return link, nil
}

func (m *Manager) LeaveGroup(ctx context.Context, deviceID, rawGroupJID string) error {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return err
	}

	gCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()

	if err := sess.client.LeaveGroup(gCtx, groupJID); err != nil {
		return fmt.Errorf("leave group failed: %w", err)
	}
	return nil
}

func (m *Manager) UpdateGroupInfo(ctx context.Context, deviceID, rawGroupJID, name, topic string) error {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return err
	}

	gCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	if trimmedName := strings.TrimSpace(name); trimmedName != "" {
		if len([]rune(trimmedName)) > 25 {
			return errors.New("group name must be at most 25 characters")
		}
		if err := sess.client.SetGroupName(gCtx, groupJID, trimmedName); err != nil {
			return fmt.Errorf("set group name failed: %w", err)
		}
		m.groupCacheMu.Lock()
		m.groupCache[groupJID.String()] = cachedGroupName{name: trimmedName, expiresAt: time.Now().Add(15 * time.Minute)}
		m.groupCacheMu.Unlock()
	}

	if topic != "" {
		if err := sess.client.SetGroupTopic(gCtx, groupJID, "", "", topic); err != nil {
			return fmt.Errorf("set group topic failed: %w", err)
		}
	}

	return nil
}

func (m *Manager) JoinGroupByLink(ctx context.Context, deviceID, linkOrCode string) (GroupDetailInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return GroupDetailInfo{}, err
	}

	code := strings.TrimSpace(linkOrCode)
	if idx := strings.Index(code, "chat.whatsapp.com/"); idx >= 0 {
		code = code[idx+len("chat.whatsapp.com/"):]
	}
	if qIdx := strings.IndexAny(code, "?#/"); qIdx >= 0 {
		code = code[:qIdx]
	}
	code = strings.TrimSpace(code)
	if code == "" {
		return GroupDetailInfo{}, errors.New("valid WhatsApp group invite link or code is required")
	}

	jCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	groupJID, err := sess.client.JoinGroupWithLink(jCtx, code)
	if err != nil {
		return GroupDetailInfo{}, fmt.Errorf("join group failed: %w", err)
	}

	detail, detailErr := m.GetGroupDetail(ctx, deviceID, groupJID.String())
	if detailErr != nil {
		return GroupDetailInfo{JID: groupJID.String()}, nil
	}
	return detail, nil
}

func (m *Manager) UpdateGroupSettings(ctx context.Context, deviceID, rawGroupJID string, settings GroupSettingsUpdate) error {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return err
	}
	groupJID, err := parseGroupJID(rawGroupJID)
	if err != nil {
		return err
	}

	sCtx, cancel := context.WithTimeout(ctx, 25*time.Second)
	defer cancel()

	if settings.Announce != nil {
		if err := sess.client.SetGroupAnnounce(sCtx, groupJID, *settings.Announce); err != nil {
			return fmt.Errorf("set group announce failed: %w", err)
		}
	}
	if settings.Locked != nil {
		if err := sess.client.SetGroupLocked(sCtx, groupJID, *settings.Locked); err != nil {
			return fmt.Errorf("set group locked failed: %w", err)
		}
	}
	if settings.ApprovalMode != nil {
		if err := sess.client.SetGroupJoinApprovalMode(sCtx, groupJID, *settings.ApprovalMode); err != nil {
			return fmt.Errorf("set group approval mode failed: %w", err)
		}
	}
	if settings.EphemeralSec != nil {
		sec := *settings.EphemeralSec
		if sec != 0 && sec != 86400 && sec != 604800 && sec != 7776000 {
			return errors.New("ephemeral_sec must be 0, 86400 (24h), 604800 (7d), or 7776000 (90d)")
		}
		if err := sess.client.SetDisappearingTimer(sCtx, groupJID, time.Duration(sec)*time.Second, time.Now()); err != nil {
			return fmt.Errorf("set disappearing timer failed: %w", err)
		}
	}

	return nil
}

func (m *Manager) ResolveMediaFile(deviceID, mediaID string) (string, error) {
	if !isSafeID(deviceID) {
		return "", errors.New("invalid device id")
	}
	cleanName := filepath.Base(strings.TrimSpace(mediaID))
	if cleanName == "" || cleanName == "." || cleanName == "/" || !strings.HasPrefix(cleanName, deviceID+"_") {
		return "", errors.New("invalid media id")
	}
	fullPath := filepath.Join(m.mediaDir, cleanName)
	absDir, _ := filepath.Abs(m.mediaDir)
	absFile, _ := filepath.Abs(fullPath)
	if !strings.HasPrefix(absFile, absDir+string(os.PathSeparator)) {
		return "", errors.New("invalid media path")
	}
	if _, err := os.Stat(absFile); err != nil {
		return "", errors.New("media file not found")
	}
	return absFile, nil
}

func (m *Manager) autoDownloadRulePath(deviceID string) string {
	return filepath.Join(m.sessionsDir, deviceID+".autodownload.json")
}

func (m *Manager) loadAllAutoDownloadRules() {
	entries, err := os.ReadDir(m.sessionsDir)
	if err != nil {
		return
	}
	const suffix = ".autodownload.json"
	for _, entry := range entries {
		if entry.IsDir() || !strings.HasSuffix(entry.Name(), suffix) {
			continue
		}
		deviceID := strings.TrimSuffix(entry.Name(), suffix)
		if !isSafeID(deviceID) {
			continue
		}
		raw, readErr := os.ReadFile(filepath.Join(m.sessionsDir, entry.Name()))
		if readErr != nil {
			continue
		}
		var list []string
		if json.Unmarshal(raw, &list) != nil {
			continue
		}
		set := make(map[string]struct{}, len(list))
		for _, item := range list {
			if norm := normalizeAutoDownloadTarget(item); norm != "" {
				set[norm] = struct{}{}
			}
		}
		m.autoDLMu.Lock()
		m.autoDL[deviceID] = set
		m.autoDLMu.Unlock()
	}
}

func normalizeAutoDownloadTarget(raw string) string {
	trimmed := strings.TrimSpace(raw)
	if trimmed == "" {
		return ""
	}
	if strings.HasSuffix(strings.ToLower(trimmed), "@g.us") {
		return strings.ToLower(trimmed)
	}
	return normalizePhone(trimmed)
}

func (m *Manager) GetAutoDownloadTargets(deviceID string) ([]string, error) {
	if !isSafeID(deviceID) {
		return nil, errors.New("invalid device id")
	}
	m.autoDLMu.RLock()
	set := m.autoDL[deviceID]
	out := make([]string, 0, len(set))
	for target := range set {
		out = append(out, target)
	}
	m.autoDLMu.RUnlock()
	sort.Strings(out)
	return out, nil
}

func (m *Manager) SetAutoDownloadTargets(deviceID string, targets []string) ([]string, error) {
	if !isSafeID(deviceID) {
		return nil, errors.New("invalid device id")
	}

	set := make(map[string]struct{}, len(targets))
	out := make([]string, 0, len(targets))
	for _, raw := range targets {
		norm := normalizeAutoDownloadTarget(raw)
		if norm == "" {
			continue
		}
		if _, exists := set[norm]; !exists {
			set[norm] = struct{}{}
			out = append(out, norm)
		}
	}
	sort.Strings(out)

	encoded, err := json.Marshal(out)
	if err != nil {
		return nil, fmt.Errorf("encode auto-download targets: %w", err)
	}
	rulePath := m.autoDownloadRulePath(deviceID)
	tmpPath := rulePath + ".tmp"
	if err := os.WriteFile(tmpPath, encoded, 0600); err != nil {
		return nil, fmt.Errorf("write auto-download rules: %w", err)
	}
	if err := os.Rename(tmpPath, rulePath); err != nil {
		_ = os.Remove(tmpPath)
		return nil, fmt.Errorf("persist auto-download rules: %w", err)
	}

	m.autoDLMu.Lock()
	m.autoDL[deviceID] = set
	m.autoDLMu.Unlock()

	return out, nil
}

func (m *Manager) isAutoDownloadTarget(deviceID string, candidates ...string) bool {
	m.autoDLMu.RLock()
	set := m.autoDL[deviceID]
	if len(set) == 0 {
		m.autoDLMu.RUnlock()
		return false
	}
	for _, raw := range candidates {
		norm := normalizeAutoDownloadTarget(raw)
		if norm == "" {
			continue
		}
		if _, ok := set[norm]; ok {
			m.autoDLMu.RUnlock()
			return true
		}
	}
	m.autoDLMu.RUnlock()
	return false
}

func (m *Manager) saveInboundMedia(
	sess *ManagedSession,
	msgID, msgType, mimeType, fileName string,
	downloadable whatsmeow.DownloadableMessage,
	allowLarge bool,
) (mediaBase64, mediaID string, mediaSize int64, outMime, outFileName, dlErrMsg string) {
	outMime = mimeType
	outFileName = fileName
	if downloadable == nil {
		return "", "", 0, outMime, outFileName, ""
	}

	safeMsgID := strings.Map(func(r rune) rune {
		if unicode.IsLetter(r) || unicode.IsDigit(r) || r == '-' || r == '_' {
			return r
		}
		return '_'
	}, msgID)

	if allowLarge {
		m.autoDLMu.RLock()
		limit := m.autoDLMaxBytes
		m.autoDLMu.RUnlock()

		tmpFile, err := os.CreateTemp(m.mediaDir, sess.deviceID+"_dl_*.tmp")
		if err != nil {
			log.Printf("[session] create temp media file failed for %s: %v", sess.deviceID, err)
			return "", "", 0, outMime, outFileName, fmt.Sprintf("temp file failed: %v", err)
		}
		tmpPath := tmpFile.Name()

		dlCtx, cancel := context.WithTimeout(context.Background(), 5*time.Minute)
		dlErr := sess.client.DownloadToFile(dlCtx, downloadable, tmpFile)
		cancel()
		if dlErr != nil {
			_ = tmpFile.Close()
			_ = os.Remove(tmpPath)
			log.Printf("[session] auto-download %s failed for %s: %v", msgType, sess.deviceID, dlErr)
			return "", "", 0, outMime, outFileName, dlErr.Error()
		}

		info, statErr := tmpFile.Stat()
		if statErr != nil || info.Size() <= 0 {
			_ = tmpFile.Close()
			_ = os.Remove(tmpPath)
			return "", "", 0, outMime, outFileName, "downloaded file is empty"
		}
		mediaSize = info.Size()
		if limit > 0 && mediaSize > limit {
			_ = tmpFile.Close()
			_ = os.Remove(tmpPath)
			log.Printf("[session] auto-download %s exceeded limit (%d > %d) for %s", msgType, mediaSize, limit, sess.deviceID)
			return "", "", 0, outMime, outFileName, fmt.Sprintf("exceeded auto-download limit (%d MB)", limit/(1024*1024))
		}

		if outMime == "" {
			if _, seekErr := tmpFile.Seek(0, io.SeekStart); seekErr == nil {
				head := make([]byte, 512)
				n, _ := tmpFile.Read(head)
				if n > 0 {
					outMime = http.DetectContentType(head[:n])
				}
			}
		}
		if outFileName == "" {
			outFileName = defaultFilename(outMime)
		}
		_ = tmpFile.Close()

		if mediaSize <= 5*1024*1024 {
			data, readErr := os.ReadFile(tmpPath)
			_ = os.Remove(tmpPath)
			if readErr == nil {
				mediaBase64 = base64.StdEncoding.EncodeToString(data)
			}
			return mediaBase64, "", mediaSize, outMime, outFileName, ""
		}

		ext := filepath.Ext(outFileName)
		if ext == "" {
			ext = ".bin"
		}
		storedName := fmt.Sprintf("%s_%s%s", sess.deviceID, safeMsgID, ext)
		if renameErr := os.Rename(tmpPath, filepath.Join(m.mediaDir, storedName)); renameErr != nil {
			_ = os.Remove(tmpPath)
			log.Printf("[session] finalize auto-download media %s failed: %v", storedName, renameErr)
			return "", "", 0, outMime, outFileName, renameErr.Error()
		}
		return "", storedName, mediaSize, outMime, outFileName, ""
	}

	dlCtx, cancel := context.WithTimeout(context.Background(), 30*time.Second)
	data, dlErr := sess.client.Download(dlCtx, downloadable)
	cancel()
	if dlErr != nil {
		log.Printf("[session] download %s failed for %s: %v", msgType, sess.deviceID, dlErr)
		return "", "", 0, outMime, outFileName, dlErr.Error()
	}
	if int64(len(data)) <= 0 {
		return "", "", 0, outMime, outFileName, "downloaded file is empty"
	}
	if int64(len(data)) > m.maxMediaBytes {
		return "", "", 0, outMime, outFileName, fmt.Sprintf("exceeded max size (%d MB)", m.maxMediaBytes/(1024*1024))
	}

	mediaSize = int64(len(data))
	if outMime == "" {
		outMime = http.DetectContentType(data)
	}
	if outFileName == "" {
		outFileName = defaultFilename(outMime)
	}
	if mediaSize <= 5*1024*1024 {
		return base64.StdEncoding.EncodeToString(data), "", mediaSize, outMime, outFileName, ""
	}

	ext := filepath.Ext(outFileName)
	if ext == "" {
		ext = ".bin"
	}
	storedName := fmt.Sprintf("%s_%s%s", sess.deviceID, safeMsgID, ext)
	if writeErr := os.WriteFile(filepath.Join(m.mediaDir, storedName), data, 0600); writeErr != nil {
		log.Printf("[session] save large media %s failed: %v", storedName, writeErr)
		return "", "", 0, outMime, outFileName, writeErr.Error()
	}
	return "", storedName, mediaSize, outMime, outFileName, ""
}

func parseGroupJID(raw string) (types.JID, error) {
	trimmed := strings.TrimSpace(raw)
	parsed, err := types.ParseJID(trimmed)
	if err != nil || parsed.Server != types.GroupServer {
		return types.EmptyJID, errors.New("valid @g.us group JID is required")
	}
	return parsed, nil
}

func parseParticipantJIDs(raws []string) []types.JID {
	out := make([]types.JID, 0, len(raws))
	for _, raw := range raws {
		raw = strings.TrimSpace(raw)
		if raw == "" {
			continue
		}
		if strings.Contains(raw, "@") {
			if parsed, err := types.ParseJID(raw); err == nil {
				out = append(out, parsed)
			}
			continue
		}
		if norm := normalizePhone(raw); norm != "" {
			out = append(out, types.NewJID(norm, types.DefaultUserServer))
		}
	}
	return out
}

func (m *Manager) GetAvatar(ctx context.Context, deviceID, rawJID string) (AvatarInfo, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return AvatarInfo{}, err
	}

	targetJID, _, err := parseRecipientJID(rawJID)
	if err != nil {
		return AvatarInfo{}, err
	}

	cacheKey := deviceID + ":" + targetJID.String()
	m.avatarCacheMu.RLock()
	if cached, ok := m.avatarCache[cacheKey]; ok && time.Now().Before(cached.expiresAt) {
		m.avatarCacheMu.RUnlock()
		return cached.info, nil
	}
	m.avatarCacheMu.RUnlock()

	avCtx, cancel := context.WithTimeout(ctx, 10*time.Second)
	defer cancel()

	pic, err := sess.client.GetProfilePictureInfo(avCtx, targetJID, &whatsmeow.GetProfilePictureParams{
		Preview: true,
	})
	if err != nil {
		return AvatarInfo{}, fmt.Errorf("fetch profile picture: %w", err)
	}

	info := AvatarInfo{
		JID: targetJID.String(),
	}
	if pic != nil {
		info.URL = pic.URL
		info.ID = pic.ID
	}

	m.avatarCacheMu.Lock()
	m.avatarCache[cacheKey] = cachedAvatar{
		info:      info,
		expiresAt: time.Now().Add(30 * time.Minute),
	}
	m.avatarCacheMu.Unlock()

	return info, nil
}

func (m *Manager) ListContacts(ctx context.Context, deviceID string, savedOnly bool) ([]PhonebookContact, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return nil, err
	}

	cCtx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()

	all, err := sess.client.Store.Contacts.GetAllContacts(cCtx)
	if err != nil {
		return nil, fmt.Errorf("fetch contacts store: %w", err)
	}

	byPhone := make(map[string]PhonebookContact, len(all))
	for key, info := range all {
		jid := key.ToNonAD()
		if (jid.Server != types.DefaultUserServer && jid.Server != types.HiddenUserServer) || jid.IsBot() {
			continue
		}

		phone := m.resolvePhoneFromJID(sess.client, jid, types.EmptyJID)
		norm := normalizePhone(phone)
		if norm == "" {
			continue
		}

		fullName := strings.TrimSpace(info.FullName)
		firstName := strings.TrimSpace(info.FirstName)
		bizName := strings.TrimSpace(info.BusinessName)
		pushName := strings.TrimSpace(info.PushName)
		isSaved := fullName != "" || firstName != ""

		displayName := fullName
		if displayName == "" {
			displayName = firstName
		}
		if displayName == "" {
			displayName = bizName
		}
		if displayName == "" {
			displayName = pushName
		}

		candidate := PhonebookContact{
			JID:          types.NewJID(norm, types.DefaultUserServer).String(),
			Phone:        norm,
			Name:         displayName,
			FullName:     fullName,
			FirstName:    firstName,
			BusinessName: bizName,
			PushName:     pushName,
			IsSaved:      isSaved,
		}

		existing, ok := byPhone[norm]
		if !ok {
			byPhone[norm] = candidate
			continue
		}
		// Merge preferring saved phonebook names over push names.
		if !existing.IsSaved && candidate.IsSaved {
			if candidate.PushName == "" {
				candidate.PushName = existing.PushName
			}
			if candidate.BusinessName == "" {
				candidate.BusinessName = existing.BusinessName
			}
			byPhone[norm] = candidate
		} else if existing.Name == "" && candidate.Name != "" {
			byPhone[norm] = candidate
		} else {
			if existing.PushName == "" && candidate.PushName != "" {
				existing.PushName = candidate.PushName
			}
			if existing.BusinessName == "" && candidate.BusinessName != "" {
				existing.BusinessName = candidate.BusinessName
			}
			byPhone[norm] = existing
		}
	}

	out := make([]PhonebookContact, 0, len(byPhone))
	for _, c := range byPhone {
		if savedOnly && !c.IsSaved {
			continue
		}
		if c.Name == "" {
			continue
		}
		out = append(out, c)
	}
	return out, nil
}

func (m *Manager) lookupSavedContactName(ctx context.Context, client *whatsmeow.Client, rawJID types.JID) string {
	if client == nil || client.Store == nil || client.Store.Contacts == nil {
		return ""
	}
	jid := rawJID.ToNonAD()
	if jid.IsEmpty() || jid.IsBot() {
		return ""
	}
	cCtx, cancel := context.WithTimeout(ctx, 2*time.Second)
	defer cancel()

	// Try direct JID (may be @s.whatsapp.net or @lid), then PN fallback for @lid.
	candidates := []types.JID{jid}
	if jid.Server == types.HiddenUserServer && client.Store.LIDs != nil {
		if pn, err := client.Store.LIDs.GetPNForLID(cCtx, jid); err == nil && !pn.IsEmpty() {
			candidates = append(candidates, pn.ToNonAD())
		}
	}
	for _, cand := range candidates {
		info, err := client.Store.Contacts.GetContact(cCtx, cand)
		if err != nil {
			continue
		}
		if name := strings.TrimSpace(info.FullName); name != "" {
			return name
		}
		if name := strings.TrimSpace(info.FirstName); name != "" {
			return name
		}
	}
	return ""
}

func (m *Manager) SaveContact(ctx context.Context, deviceID, phone, fullName string) (PhonebookContact, error) {
	sess, err := m.getOrCreateSession(ctx, deviceID)
	if err != nil {
		return PhonebookContact{}, err
	}
	norm := normalizePhone(phone)
	if norm == "" {
		return PhonebookContact{}, errors.New("valid international phone number is required")
	}
	fullName = strings.TrimSpace(fullName)
	if fullName == "" {
		return PhonebookContact{}, errors.New("contact name is required")
	}

	firstName := fullName
	if idx := strings.IndexByte(fullName, ' '); idx > 0 {
		firstName = fullName[:idx]
	}

	targetJID := types.NewJID(norm, types.DefaultUserServer)
	sCtx, cancel := context.WithTimeout(ctx, 10*time.Second)
	defer cancel()

	if err := sess.client.Store.Contacts.PutContactName(sCtx, targetJID, fullName, firstName); err != nil {
		return PhonebookContact{}, fmt.Errorf("save contact name failed: %w", err)
	}

	return PhonebookContact{
		JID:       targetJID.String(),
		Phone:     norm,
		Name:      fullName,
		FullName:  fullName,
		FirstName: firstName,
		IsSaved:   true,
	}, nil
}

func (m *Manager) RequestChatHistory(ctx context.Context, deviceID string, req RequestChatHistoryRequest) (RequestChatHistoryResult, error) {
	sess, err := m.getConnectedSession(deviceID)
	if err != nil {
		return RequestChatHistoryResult{}, err
	}

	targetJID, _, err := parseRecipientJID(req.ChatJID)
	if err != nil {
		return RequestChatHistoryResult{}, err
	}

	anchorID := strings.TrimSpace(req.AnchorMessageID)
	if anchorID == "" {
		return RequestChatHistoryResult{}, errors.New("anchor_message_id is required to request older chat history")
	}
	if req.AnchorTimestamp <= 0 {
		return RequestChatHistoryResult{}, errors.New("valid anchor_timestamp is required")
	}

	count := req.Count
	if count <= 0 {
		count = 50
	}
	if count > 500 {
		count = 500
	}

	anchor := &types.MessageInfo{
		MessageSource: types.MessageSource{
			Chat:     targetJID,
			IsFromMe: req.AnchorIsFromMe,
		},
		ID:        anchorID,
		Timestamp: time.Unix(req.AnchorTimestamp, 0),
	}

	historyMsg := sess.client.BuildHistorySyncRequest(anchor, count)
	sCtx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()

	if _, err := sess.client.SendPeerMessage(sCtx, historyMsg); err != nil {
		return RequestChatHistoryResult{}, fmt.Errorf("send history sync request failed: %w", err)
	}

	log.Printf("[session] requested on-demand history for device=%s chat=%s count=%d anchor=%s", deviceID, targetJID.String(), count, anchorID)

	return RequestChatHistoryResult{
		Status:          "requested",
		ChatJID:         targetJID.String(),
		RequestedCount:  count,
		AnchorMessageID: anchorID,
		AnchorTimestamp: req.AnchorTimestamp,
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
		if !sess.isManualDisconnect() && sess.client.Store.ID != nil {
			go m.tryAutoReconnect(sess)
		}

	case *events.KeepAliveTimeout:
		log.Printf("[session] keepalive timeout for %s (errors=%d)", sess.deviceID, evt.ErrorCount)
		if evt.ErrorCount >= 3 && !sess.isManualDisconnect() && sess.client.Store.ID != nil {
			go m.tryAutoReconnect(sess)
		}

	case *events.TemporaryBan:
		sess.setStatus("banned", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "banned",
			"reason": fmt.Sprintf("temporary_ban_%d", evt.Code),
			"expire": evt.Expire.Seconds(),
		})

	case *events.ClientOutdated:
		sess.setStatus("disconnected", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "disconnected",
			"reason": "client_outdated",
		})

	case *events.PairError:
		sess.setStatus("disconnected", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "disconnected",
			"reason": "pair_error",
			"error":  fmt.Sprintf("%v", evt.Error),
		})

	case *events.StreamReplaced:
		sess.setStatus("disconnected", "", "")
		m.notifier.Emit("device.status", sess.deviceID, map[string]any{
			"status": "disconnected",
			"reason": "stream_replaced",
		})

	case *events.LoggedOut:
		sess.setManualDisconnect(true)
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

	case *events.HistorySync:
		go m.processHistorySync(sess, evt)

	case *events.Message:
		// Ignore status broadcasts and newsletters.
		if evt.Info.Chat.Server != types.DefaultUserServer && evt.Info.Chat.Server != types.HiddenUserServer && evt.Info.Chat.Server != types.GroupServer {
			return
		}

		isFromMe := evt.Info.IsFromMe
		senderPhone := m.resolvePhoneFromJID(sess.client, evt.Info.Sender, evt.Info.SenderAlt)

		// Unwrap DeviceSentMessage/Ephemeral/ViewOnce/DocumentWithCaption envelopes before inspecting.
		rawChatJID := evt.Info.Chat
		if dsm := evt.Message.GetDeviceSentMessage(); dsm != nil && dsm.GetDestinationJID() != "" {
			if destJID, parseErr := types.ParseJID(dsm.GetDestinationJID()); parseErr == nil {
				rawChatJID = destJID
			}
		}
		isGroup := evt.Info.IsGroup || rawChatJID.Server == types.GroupServer
		innerMsg := unwrapMessage(evt.Message)

		// Anti-revoke and edit events via ProtocolMessage.
		if pm := innerMsg.GetProtocolMessage(); pm != nil {
			if pm.GetType() == waE2E.ProtocolMessage_REVOKE && pm.GetKey() != nil {
				m.notifier.Emit("message.revoked", sess.deviceID, map[string]any{
					"wa_message_id": pm.GetKey().GetID(),
					"chat_jid":      rawChatJID.String(),
					"is_group":      isGroup,
					"revoked_by":    senderPhone,
					"revoked_at":    evt.Info.Timestamp.Unix(),
				})
				return
			}
			if pm.GetType() == waE2E.ProtocolMessage_MESSAGE_EDIT && pm.GetKey() != nil {
				editedMsg := unwrapMessage(pm.GetEditedMessage())
				editedText := ""
				if editedMsg != nil {
					if t := editedMsg.GetConversation(); t != "" {
						editedText = t
					} else if ext := editedMsg.GetExtendedTextMessage(); ext != nil {
						editedText = ext.GetText()
					}
				}
				m.notifier.Emit("message.edited", sess.deviceID, map[string]any{
					"wa_message_id": pm.GetKey().GetID(),
					"chat_jid":      rawChatJID.String(),
					"is_group":      isGroup,
					"edited_by":     senderPhone,
					"text":          editedText,
					"edited_at":     evt.Info.Timestamp.Unix(),
				})
				return
			}
		}

		msgType, textBody, mimeType, fileName, downloadable := extractInboundContent(innerMsg)
		if msgType == "" {
			return
		}

		chatUser := m.resolvePhoneFromJID(sess.client, rawChatJID, evt.Info.RecipientAlt)

		fromValue := senderPhone
		if isFromMe && !isGroup {
			// For messages sent from our own phone/WhatsApp Web, group under the recipient chat.
			fromValue = chatUser
		}
		groupName := ""
		if isGroup {
			fromValue = rawChatJID.String()
			groupName = m.getCachedGroupName(sess.client, rawChatJID)
		}

		autoDL := m.isAutoDownloadTarget(sess.deviceID, fromValue, rawChatJID.String(), senderPhone, chatUser)
		mediaBase64, mediaID, mediaSize, mimeType, fileName, mediaDLErr := m.saveInboundMedia(
			sess,
			string(evt.Info.ID),
			msgType,
			mimeType,
			fileName,
			downloadable,
			autoDL,
		)

		quotedMessageID, quotedSender, quotedText := extractQuotedInfo(innerMsg)
		savedName := ""
		if !isFromMe {
			savedName = m.lookupSavedContactName(context.Background(), sess.client, evt.Info.Sender)
		}

		payload := map[string]any{
			"wa_message_id": string(evt.Info.ID),
			"from":          fromValue,
			"sender_phone":  senderPhone,
			"sender_jid":    evt.Info.Sender.String(),
			"chat_jid":      rawChatJID.String(),
			"is_from_me":    isFromMe,
			"is_group":      isGroup,
			"group_name":    groupName,
			"push_name":     evt.Info.PushName,
			"type":          msgType,
			"text":          textBody,
			"mime_type":     mimeType,
			"filename":      fileName,
			"received_at":   evt.Info.Timestamp.Unix(),
		}
		if savedName != "" {
			payload["saved_name"] = savedName
		}
		if quotedMessageID != "" {
			payload["quoted_message_id"] = quotedMessageID
		}
		if quotedSender != "" {
			payload["quoted_sender"] = quotedSender
		}
		if quotedText != "" {
			payload["quoted_text"] = quotedText
		}
		if mediaBase64 != "" {
			payload["media_base64"] = mediaBase64
		}
		if mediaID != "" {
			payload["media_id"] = mediaID
			payload["media_size"] = mediaSize
		}
		if mediaDLErr != "" {
			payload["media_download_error"] = mediaDLErr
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
	case "sticker":
		up, err := cli.Upload(uploadCtx, data, whatsmeow.MediaImage)
		if err != nil {
			return nil, fmt.Errorf("upload sticker: %w", err)
		}
		if mimeType == "" || mimeType == "application/octet-stream" {
			mimeType = "image/webp"
		}
		return &waE2E.Message{
			StickerMessage: &waE2E.StickerMessage{
				URL:           proto.String(up.URL),
				DirectPath:    proto.String(up.DirectPath),
				MediaKey:      up.MediaKey,
				Mimetype:      proto.String(mimeType),
				FileEncSHA256: up.FileEncSHA256,
				FileSHA256:    up.FileSHA256,
				FileLength:    proto.Uint64(fileLen),
			},
		}, nil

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

func (m *Manager) getCachedGroupName(cli *whatsmeow.Client, chat types.JID) string {
	jidStr := chat.String()
	m.groupCacheMu.RLock()
	if cached, ok := m.groupCache[jidStr]; ok && time.Now().Before(cached.expiresAt) {
		m.groupCacheMu.RUnlock()
		return cached.name
	}
	m.groupCacheMu.RUnlock()

	gCtx, gCancel := context.WithTimeout(context.Background(), 3*time.Second)
	defer gCancel()

	gInfo, gErr := cli.GetGroupInfo(gCtx, chat)
	if gErr != nil || gInfo == nil {
		return ""
	}

	m.groupCacheMu.Lock()
	m.groupCache[jidStr] = cachedGroupName{
		name:      gInfo.Name,
		expiresAt: time.Now().Add(15 * time.Minute),
	}
	m.groupCacheMu.Unlock()
	return gInfo.Name
}

func (m *Manager) tryAutoReconnect(sess *ManagedSession) {
	sess.mu.Lock()
	if sess.reconnecting || sess.manualDisconnect {
		sess.mu.Unlock()
		return
	}
	sess.reconnecting = true
	sess.mu.Unlock()

	defer func() {
		sess.mu.Lock()
		sess.reconnecting = false
		sess.mu.Unlock()
	}()

	backoffs := []time.Duration{3 * time.Second, 8 * time.Second, 20 * time.Second, 45 * time.Second}
	for attempt, wait := range backoffs {
		time.Sleep(wait)
		if sess.isManualDisconnect() || sess.client.Store.ID == nil || sess.client.IsConnected() {
			return
		}
		log.Printf("[session] auto-reconnect attempt %d for %s", attempt+1, sess.deviceID)
		if err := sess.client.Connect(); err == nil || errors.Is(err, whatsmeow.ErrAlreadyConnected) {
			return
		}
	}
}

func (s *ManagedSession) setManualDisconnect(val bool) {
	s.mu.Lock()
	defer s.mu.Unlock()
	s.manualDisconnect = val
}

func (s *ManagedSession) isManualDisconnect() bool {
	s.mu.RLock()
	defer s.mu.RUnlock()
	return s.manualDisconnect
}

func parseRecipientJID(raw string) (types.JID, string, error) {
	trimmed := strings.TrimSpace(raw)
	if strings.HasSuffix(trimmed, "@g.us") {
		parsedJID, err := types.ParseJID(trimmed)
		if err != nil || parsedJID.Server != types.GroupServer {
			return types.EmptyJID, "", errors.New("invalid group JID")
		}
		return parsedJID, parsedJID.String(), nil
	}
	clean := normalizePhone(trimmed)
	if clean == "" {
		return types.EmptyJID, "", errors.New("invalid recipient phone number (personal number or @g.us group JID required)")
	}
	return types.NewJID(clean, types.DefaultUserServer), clean, nil
}

func (m *Manager) processHistorySync(sess *ManagedSession, evt *events.HistorySync) {
	if evt == nil || evt.Data == nil {
		return
	}

	syncType := evt.Data.GetSyncType()
	isOnDemand := syncType == waHistorySync.HistorySync_ON_DEMAND
	maxPerConv := 25
	if isOnDemand {
		maxPerConv = 500
	}

	conversations := evt.Data.GetConversations()
	totalEmitted := 0
	for _, conv := range conversations {
		if conv == nil {
			continue
		}
		rawID := strings.TrimSpace(conv.GetID())
		if rawID == "" {
			continue
		}
		parsedChat, err := types.ParseJID(rawID)
		if err != nil {
			continue
		}
		if parsedChat.Server != types.DefaultUserServer && parsedChat.Server != types.HiddenUserServer && parsedChat.Server != types.GroupServer {
			continue
		}
		isGroup := parsedChat.Server == types.GroupServer
		convKey := rawID
		if !isGroup {
			altJID := types.EmptyJID
			if conv.GetPnJID() != "" {
				if parsedPN, pnErr := types.ParseJID(conv.GetPnJID()); pnErr == nil {
					altJID = parsedPN
				}
			}
			convKey = m.resolvePhoneFromJID(sess.client, parsedChat, altJID)
		}
		convName := strings.TrimSpace(conv.GetName())
		if convName == "" {
			convName = strings.TrimSpace(conv.GetDisplayName())
		}

		chatSavedName := ""
		if !isGroup {
			chatSavedName = m.lookupSavedContactName(context.Background(), sess.client, parsedChat)
		}

		msgs := conv.GetMessages()
		start := 0
		if len(msgs) > maxPerConv {
			start = len(msgs) - maxPerConv
		}
		for _, hMsg := range msgs[start:] {
			if hMsg == nil || hMsg.GetMessage() == nil || hMsg.GetMessage().GetKey() == nil {
				continue
			}
			wMsg := hMsg.GetMessage()
			key := wMsg.GetKey()
			inner := unwrapMessage(wMsg.GetMessage())
			msgType, textBody, mimeType, fileName, downloadable := extractInboundContent(inner)
			if msgType == "" || msgType == "reaction" {
				continue
			}
			isFromMe := key.GetFromMe()
			senderPhone := convKey
			savedName := chatSavedName
			if isFromMe && !isGroup {
				savedName = ""
			}
			if isGroup && key.GetParticipant() != "" {
				if pJID, pErr := types.ParseJID(key.GetParticipant()); pErr == nil {
					senderPhone = m.resolvePhoneFromJID(sess.client, pJID, types.EmptyJID)
					savedName = m.lookupSavedContactName(context.Background(), sess.client, pJID)
				}
			}
			var mediaBase64 string
			var mediaID string
			var mediaSize int64
			var mediaDLErr string
			if downloadable != nil && m.isAutoDownloadTarget(sess.deviceID, convKey, rawID, senderPhone) {
				mediaBase64, mediaID, mediaSize, mimeType, fileName, mediaDLErr = m.saveInboundMedia(
					sess,
					key.GetID(),
					msgType,
					mimeType,
					fileName,
					downloadable,
					true,
				)
			}
			quotedMessageID, quotedSender, quotedText := extractQuotedInfo(inner)
			ts := int64(wMsg.GetMessageTimestamp())
			if ts <= 0 {
				ts = time.Now().Unix()
			}
			payload := map[string]any{
				"wa_message_id": key.GetID(),
				"from":          convKey,
				"sender_phone":  senderPhone,
				"chat_jid":      rawID,
				"is_from_me":    isFromMe,
				"is_group":      isGroup,
				"group_name":    convName,
				"push_name":     convName,
				"type":          msgType,
				"text":          textBody,
				"mime_type":     mimeType,
				"filename":      fileName,
				"received_at":   ts,
				"is_history":    true,
			}
			if mediaBase64 != "" {
				payload["media_base64"] = mediaBase64
			}
			if mediaID != "" {
				payload["media_id"] = mediaID
				payload["media_size"] = mediaSize
			}
			if mediaDLErr != "" {
				payload["media_download_error"] = mediaDLErr
			}
			if savedName != "" {
				payload["saved_name"] = savedName
			}
			if quotedMessageID != "" {
				payload["quoted_message_id"] = quotedMessageID
			}
			if quotedSender != "" {
				payload["quoted_sender"] = quotedSender
			}
			if quotedText != "" {
				payload["quoted_text"] = quotedText
			}
			if !isGroup {
				delete(payload, "group_name")
			}
			m.notifier.Emit("message.received", sess.deviceID, payload)
			totalEmitted++
		}
	}
	if totalEmitted > 0 {
		log.Printf("[session] history sync (%s) queued %d messages for device %s", syncType.String(), totalEmitted, sess.deviceID)
	}
}

var (
	urlExtractRe   = regexp.MustCompile(`https?://[^\s<>"']+`)
	htmlTitleRe    = regexp.MustCompile(`(?is)<title[^>]*>(.*?)</title>`)
	ogTitleRe      = regexp.MustCompile(`(?is)<meta[^>]+property=["']og:title["'][^>]+content=["']([^"']+)["']`)
	ogDescRe       = regexp.MustCompile(`(?is)<meta[^>]+(?:property=["']og:description["']|name=["']description["'])[^>]+content=["']([^"']+)["']`)
)

func (m *Manager) fetchLinkPreview(ctx context.Context, text string) (matchedURL, title, desc string) {
	found := urlExtractRe.FindString(text)
	if found == "" {
		return "", "", ""
	}
	parsed, err := url.Parse(found)
	if err != nil || (parsed.Scheme != "http" && parsed.Scheme != "https") {
		return "", "", ""
	}
	host := parsed.Hostname()
	if host == "" || strings.EqualFold(host, "localhost") {
		return "", "", ""
	}
	if ips, lookupErr := net.LookupIP(host); lookupErr == nil {
		for _, ip := range ips {
			if ip.IsLoopback() || ip.IsPrivate() || ip.IsLinkLocalUnicast() || ip.IsUnspecified() {
				return "", "", ""
			}
		}
	}

	pCtx, cancel := context.WithTimeout(ctx, 4*time.Second)
	defer cancel()

	req, reqErr := http.NewRequestWithContext(pCtx, http.MethodGet, found, nil)
	if reqErr != nil {
		return found, "", ""
	}
	req.Header.Set("User-Agent", "WhatsApp/2.24")

	resp, doErr := m.httpClient.Do(req)
	if doErr != nil {
		return found, "", ""
	}
	defer resp.Body.Close()

	ct := strings.ToLower(resp.Header.Get("Content-Type"))
	if !strings.Contains(ct, "text/html") {
		return found, "", ""
	}

	body, _ := io.ReadAll(io.LimitReader(resp.Body, 256*1024))
	rawHTML := string(body)

	if match := ogTitleRe.FindStringSubmatch(rawHTML); len(match) > 1 {
		title = strings.TrimSpace(html.UnescapeString(match[1]))
	} else if match := htmlTitleRe.FindStringSubmatch(rawHTML); len(match) > 1 {
		title = strings.TrimSpace(html.UnescapeString(match[1]))
	}
	if match := ogDescRe.FindStringSubmatch(rawHTML); len(match) > 1 {
		desc = strings.TrimSpace(html.UnescapeString(match[1]))
	}
	if len([]rune(title)) > 120 {
		title = string([]rune(title)[:120])
	}
	if len([]rune(desc)) > 240 {
		desc = string([]rune(desc)[:240])
	}
	return found, title, desc
}

func buildContextInfo(req SendMessageRequest, recipientJID types.JID) *waE2E.ContextInfo {
	hasReply := strings.TrimSpace(req.ReplyMessageID) != ""
	hasMentions := len(req.Mentions) > 0
	if !hasReply && !hasMentions && !req.Forward {
		return nil
	}

	ci := &waE2E.ContextInfo{}
	if req.Forward {
		ci.IsForwarded = proto.Bool(true)
		ci.ForwardingScore = proto.Uint32(1)
	}
	if hasReply {
		ci.StanzaID = proto.String(strings.TrimSpace(req.ReplyMessageID))
		participant := recipientJID.String()
		if trimmedSender := strings.TrimSpace(req.ReplySender); trimmedSender != "" {
			if strings.Contains(trimmedSender, "@") {
				participant = trimmedSender
			} else if norm := normalizePhone(trimmedSender); norm != "" {
				participant = types.NewJID(norm, types.DefaultUserServer).String()
			}
		}
		ci.Participant = proto.String(participant)
		if strings.TrimSpace(req.ReplyText) != "" {
			ci.QuotedMessage = &waE2E.Message{
				Conversation: proto.String(req.ReplyText),
			}
		}
	}

	if hasMentions {
		mentioned := make([]string, 0, len(req.Mentions))
		for _, m := range req.Mentions {
			m = strings.TrimSpace(m)
			if m == "" {
				continue
			}
			if strings.Contains(m, "@") {
				mentioned = append(mentioned, m)
			} else if norm := normalizePhone(m); norm != "" {
				mentioned = append(mentioned, types.NewJID(norm, types.DefaultUserServer).String())
			}
		}
		if len(mentioned) > 0 {
			ci.MentionedJID = mentioned
		}
	}

	return ci
}

func attachContextInfo(msg *waE2E.Message, ci *waE2E.ContextInfo) {
	if msg == nil || ci == nil {
		return
	}
	switch {
	case msg.ImageMessage != nil:
		msg.ImageMessage.ContextInfo = ci
	case msg.StickerMessage != nil:
		msg.StickerMessage.ContextInfo = ci
	case msg.VideoMessage != nil:
		msg.VideoMessage.ContextInfo = ci
	case msg.AudioMessage != nil:
		msg.AudioMessage.ContextInfo = ci
	case msg.DocumentMessage != nil:
		msg.DocumentMessage.ContextInfo = ci
	}
}

func (m *Manager) resolvePhoneFromJID(cli *whatsmeow.Client, jid, alt types.JID) string {
	if alt.Server == types.DefaultUserServer && alt.User != "" {
		return alt.User
	}
	if jid.Server == types.DefaultUserServer && jid.User != "" {
		return jid.User
	}
	if jid.Server == types.HiddenUserServer && cli != nil && cli.Store != nil && cli.Store.LIDs != nil {
		lidCtx, cancel := context.WithTimeout(context.Background(), 2*time.Second)
		pn, err := cli.Store.LIDs.GetPNForLID(lidCtx, jid)
		cancel()
		if err == nil && pn.Server == types.DefaultUserServer && pn.User != "" {
			return pn.User
		}
	}
	return jid.User
}

func unwrapMessage(msg *waE2E.Message) *waE2E.Message {
	for i := 0; i < 6 && msg != nil; i++ {
		switch {
		case msg.GetDeviceSentMessage().GetMessage() != nil:
			msg = msg.GetDeviceSentMessage().GetMessage()
		case msg.GetEphemeralMessage().GetMessage() != nil:
			msg = msg.GetEphemeralMessage().GetMessage()
		case msg.GetViewOnceMessage().GetMessage() != nil:
			msg = msg.GetViewOnceMessage().GetMessage()
		case msg.GetViewOnceMessageV2().GetMessage() != nil:
			msg = msg.GetViewOnceMessageV2().GetMessage()
		case msg.GetViewOnceMessageV2Extension().GetMessage() != nil:
			msg = msg.GetViewOnceMessageV2Extension().GetMessage()
		case msg.GetDocumentWithCaptionMessage().GetMessage() != nil:
			msg = msg.GetDocumentWithCaptionMessage().GetMessage()
		case msg.GetEditedMessage().GetMessage() != nil:
			msg = msg.GetEditedMessage().GetMessage()
		default:
			return msg
		}
	}
	return msg
}

func extractQuotedInfo(msg *waE2E.Message) (stanzaID, sender, preview string) {
	msg = unwrapMessage(msg)
	if msg == nil {
		return "", "", ""
	}
	var ci *waE2E.ContextInfo
	switch {
	case msg.GetExtendedTextMessage().GetContextInfo() != nil:
		ci = msg.GetExtendedTextMessage().GetContextInfo()
	case msg.GetImageMessage().GetContextInfo() != nil:
		ci = msg.GetImageMessage().GetContextInfo()
	case msg.GetVideoMessage().GetContextInfo() != nil:
		ci = msg.GetVideoMessage().GetContextInfo()
	case msg.GetDocumentMessage().GetContextInfo() != nil:
		ci = msg.GetDocumentMessage().GetContextInfo()
	case msg.GetAudioMessage().GetContextInfo() != nil:
		ci = msg.GetAudioMessage().GetContextInfo()
	case msg.GetStickerMessage().GetContextInfo() != nil:
		ci = msg.GetStickerMessage().GetContextInfo()
	default:
		return "", "", ""
	}

	stanzaID = ci.GetStanzaID()
	sender = ci.GetParticipant()
	if idx := strings.IndexByte(sender, '@'); idx > 0 {
		sender = sender[:idx]
	}

	if q := ci.GetQuotedMessage(); q != nil {
		qInner := unwrapMessage(q)
		qType, qText, _, qFile, _ := extractInboundContent(qInner)
		preview = strings.TrimSpace(qText)
		if preview == "" && qType != "" {
			if qFile != "" {
				preview = "[" + qType + "] " + qFile
			} else {
				preview = "[" + qType + "]"
			}
		}
		if len([]rune(preview)) > 140 {
			preview = string([]rune(preview)[:140])
		}
	}

	return stanzaID, sender, preview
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
	msg = unwrapMessage(msg)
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
	if loc := msg.GetLocationMessage(); loc != nil {
		label := loc.GetName()
		if label == "" {
			label = loc.GetAddress()
		}
		coords := fmt.Sprintf("%.6f, %.6f", loc.GetDegreesLatitude(), loc.GetDegreesLongitude())
		if label != "" {
			return "location", label + " (" + coords + ")", "", "", nil
		}
		return "location", coords, "", "", nil
	}
	if contact := msg.GetContactMessage(); contact != nil {
		return "contact", contact.GetDisplayName(), "text/vcard", contact.GetDisplayName() + ".vcf", nil
	}
	if contacts := msg.GetContactsArrayMessage(); contacts != nil {
		return "contact", contacts.GetDisplayName(), "text/vcard", "", nil
	}
	if react := msg.GetReactionMessage(); react != nil {
		targetID := ""
		if react.GetKey() != nil {
			targetID = react.GetKey().GetID()
		}
		return "reaction", react.GetText(), "", targetID, nil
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
