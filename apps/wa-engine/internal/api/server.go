package api

import (
	"crypto/subtle"
	"encoding/json"
	"net/http"
	"runtime"
	"time"

	"github.com/wagateway/wa-engine/internal/config"
	"github.com/wagateway/wa-engine/internal/session"
)

type Server struct {
	cfg       config.Config
	manager   *session.Manager
	startedAt time.Time
}

func NewServer(cfg config.Config, manager *session.Manager) *Server {
	return &Server{
		cfg:       cfg,
		manager:   manager,
		startedAt: time.Now(),
	}
}

func (s *Server) Handler() http.Handler {
	mux := http.NewServeMux()

	mux.HandleFunc("GET /health", s.handleHealth)
	mux.HandleFunc("GET /sessions", s.handleListSessions)
	mux.HandleFunc("GET /sessions/{id}", s.handleGetSession)
	mux.HandleFunc("POST /sessions/{id}/connect", s.handleConnectSession)
	mux.HandleFunc("POST /sessions/{id}/reconnect", s.handleReconnectSession)
	mux.HandleFunc("POST /sessions/{id}/disconnect", s.handleDisconnectSession)
	mux.HandleFunc("POST /sessions/{id}/messages/send", s.handleSendMessage)
	mux.HandleFunc("POST /sessions/{id}/messages/read", s.handleMarkRead)
	mux.HandleFunc("POST /sessions/{id}/messages/{msgId}/revoke", s.handleRevokeMessage)
	mux.HandleFunc("POST /sessions/{id}/messages/{msgId}/edit", s.handleEditMessage)
	mux.HandleFunc("POST /sessions/{id}/messages/{msgId}/react", s.handleReactMessage)
	mux.HandleFunc("GET /sessions/{id}/groups", s.handleListGroups)
	mux.HandleFunc("POST /sessions/{id}/groups", s.handleCreateGroup)
	mux.HandleFunc("POST /sessions/{id}/groups/join", s.handleJoinGroup)
	mux.HandleFunc("GET /sessions/{id}/groups/{jid}", s.handleGetGroupDetail)
	mux.HandleFunc("PATCH /sessions/{id}/groups/{jid}", s.handleUpdateGroupInfo)
	mux.HandleFunc("PATCH /sessions/{id}/groups/{jid}/settings", s.handleUpdateGroupSettings)
	mux.HandleFunc("POST /sessions/{id}/groups/{jid}/participants", s.handleUpdateGroupParticipants)
	mux.HandleFunc("GET /sessions/{id}/groups/{jid}/invite-link", s.handleGetGroupInviteLink)
	mux.HandleFunc("POST /sessions/{id}/groups/{jid}/leave", s.handleLeaveGroup)
	mux.HandleFunc("GET /sessions/{id}/media/{mediaId}", s.handleServeMedia)
	mux.HandleFunc("GET /sessions/{id}/contacts", s.handleListContacts)
	mux.HandleFunc("POST /sessions/{id}/contacts", s.handleSaveContact)
	mux.HandleFunc("GET /sessions/{id}/auto-download", s.handleGetAutoDownload)
	mux.HandleFunc("PUT /sessions/{id}/auto-download", s.handleSetAutoDownload)
	mux.HandleFunc("POST /sessions/{id}/chats/history", s.handleRequestChatHistory)
	mux.HandleFunc("GET /sessions/{id}/contacts/{jid}/avatar", s.handleGetAvatar)
	mux.HandleFunc("POST /sessions/{id}/numbers/check", s.handleCheckNumbers)

	return s.requireSecret(mux)
}

func (s *Server) requireSecret(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		provided := r.Header.Get("X-Node-Secret")
		if subtle.ConstantTimeCompare([]byte(provided), []byte(s.cfg.InternalSecret)) != 1 {
			writeJSON(w, http.StatusUnauthorized, map[string]any{
				"success": false,
				"error":   "unauthorized node secret",
			})
			return
		}
		next.ServeHTTP(w, r)
	})
}

func (s *Server) handleHealth(w http.ResponseWriter, r *http.Request) {
	var mem runtime.MemStats
	runtime.ReadMemStats(&mem)

	writeJSON(w, http.StatusOK, map[string]any{
		"success":          true,
		"node_id":          s.cfg.NodeID,
		"uptime_seconds":   int(time.Since(s.startedAt).Seconds()),
		"active_sessions":  s.manager.ActiveCount(),
		"memory_alloc_mb":  float64(mem.Alloc) / (1024 * 1024),
		"memory_sys_mb":    float64(mem.Sys) / (1024 * 1024),
		"goroutines_count": runtime.NumGoroutine(),
	})
}

func (s *Server) handleListSessions(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    s.manager.ListSnapshots(),
	})
}

func (s *Server) handleGetSession(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	snap, err := s.manager.GetSnapshot(r.Context(), id)
	if err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    snap,
	})
}

func (s *Server) handleConnectSession(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Mode  string `json:"mode"`
		Phone string `json:"phone"`
	}
	if r.Body != nil {
		_ = json.NewDecoder(r.Body).Decode(&payload)
	}
	if payload.Mode == "" {
		payload.Mode = "qr"
	}

	snap, err := s.manager.Connect(r.Context(), id, payload.Mode, payload.Phone)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    snap,
	})
}

func (s *Server) handleReconnectSession(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	snap, err := s.manager.Reconnect(r.Context(), id)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    snap,
	})
}

func (s *Server) handleDisconnectSession(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Logout bool `json:"logout"`
	}
	if r.Body != nil {
		_ = json.NewDecoder(r.Body).Decode(&payload)
	}

	if err := s.manager.Disconnect(r.Context(), id, payload.Logout); err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
	})
}

func (s *Server) handleSendMessage(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	r.Body = http.MaxBytesReader(w, r.Body, s.cfg.MaxMediaBytes+(2*1024*1024))
	var req session.SendMessageRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body: " + err.Error(),
		})
		return
	}

	res, err := s.manager.SendMessage(r.Context(), id, req)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    res,
	})
}

func (s *Server) handleMarkRead(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		To         string   `json:"to"`
		MessageIDs []string `json:"message_ids"`
		Sender     string   `json:"sender"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body",
		})
		return
	}

	if err := s.manager.MarkRead(r.Context(), id, payload.To, payload.MessageIDs, payload.Sender); err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
	})
}

func (s *Server) handleRevokeMessage(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	msgID := r.PathValue("msgId")

	var payload struct {
		To string `json:"to"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body",
		})
		return
	}

	res, err := s.manager.RevokeMessage(r.Context(), id, msgID, payload.To)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    res,
	})
}

func (s *Server) handleEditMessage(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	msgID := r.PathValue("msgId")

	var payload struct {
		To   string `json:"to"`
		Text string `json:"text"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body",
		})
		return
	}

	res, err := s.manager.EditMessage(r.Context(), id, msgID, payload.To, payload.Text)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    res,
	})
}

func (s *Server) handleReactMessage(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	msgID := r.PathValue("msgId")

	var payload struct {
		To          string `json:"to"`
		Reaction    string `json:"reaction"`
		FromMe      bool   `json:"from_me"`
		Participant string `json:"participant"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body",
		})
		return
	}

	res, err := s.manager.ReactMessage(r.Context(), id, msgID, payload.To, payload.Reaction, payload.FromMe, payload.Participant)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    res,
	})
}

func (s *Server) handleListGroups(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	groups, err := s.manager.ListGroups(r.Context(), id)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    groups,
	})
}

func (s *Server) handleCreateGroup(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Name         string   `json:"name"`
		Participants []string `json:"participants"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	info, err := s.manager.CreateGroup(r.Context(), id, payload.Name, payload.Participants)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusCreated, map[string]any{"success": true, "data": info})
}

func (s *Server) handleJoinGroup(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		InviteLink string `json:"invite_link"`
		Code       string `json:"code"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	link := payload.InviteLink
	if link == "" {
		link = payload.Code
	}
	info, err := s.manager.JoinGroupByLink(r.Context(), id, link)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true, "data": info})
}

func (s *Server) handleUpdateGroupSettings(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	var settings session.GroupSettingsUpdate
	if err := json.NewDecoder(r.Body).Decode(&settings); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	if err := s.manager.UpdateGroupSettings(r.Context(), id, jid, settings); err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true})
}

func (s *Server) handleGetGroupDetail(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	info, err := s.manager.GetGroupDetail(r.Context(), id, jid)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true, "data": info})
}

func (s *Server) handleUpdateGroupInfo(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	var payload struct {
		Name  string `json:"name"`
		Topic string `json:"topic"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	if err := s.manager.UpdateGroupInfo(r.Context(), id, jid, payload.Name, payload.Topic); err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true})
}

func (s *Server) handleUpdateGroupParticipants(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	var payload struct {
		Action       string   `json:"action"`
		Participants []string `json:"participants"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	res, err := s.manager.UpdateGroupParticipants(r.Context(), id, jid, payload.Action, payload.Participants)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true, "data": res})
}

func (s *Server) handleGetGroupInviteLink(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")
	reset := r.URL.Query().Get("reset") == "true" || r.URL.Query().Get("reset") == "1"

	link, err := s.manager.GetGroupInviteLink(r.Context(), id, jid, reset)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true, "data": map[string]any{"invite_link": link}})
}

func (s *Server) handleLeaveGroup(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	if err := s.manager.LeaveGroup(r.Context(), id, jid); err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{"success": true})
}

func (s *Server) handleServeMedia(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	mediaID := r.PathValue("mediaId")

	filePath, err := s.manager.ResolveMediaFile(id, mediaID)
	if err != nil {
		writeJSON(w, http.StatusNotFound, map[string]any{"success": false, "error": err.Error()})
		return
	}

	w.Header().Set("X-Content-Type-Options", "nosniff")
	http.ServeFile(w, r, filePath)
}

func (s *Server) handleListContacts(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	savedOnly := r.URL.Query().Get("saved_only") == "true" || r.URL.Query().Get("saved_only") == "1"

	contacts, err := s.manager.ListContacts(r.Context(), id, savedOnly)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    contacts,
	})
}

func (s *Server) handleSaveContact(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Phone string `json:"phone"`
		Name  string `json:"name"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	contact, err := s.manager.SaveContact(r.Context(), id, payload.Phone, payload.Name)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    contact,
	})
}

func (s *Server) handleGetAutoDownload(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	targets, err := s.manager.GetAutoDownloadTargets(id)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data": map[string]any{
			"chats": targets,
		},
	})
}

func (s *Server) handleSetAutoDownload(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Chats []string `json:"chats"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	targets, err := s.manager.SetAutoDownloadTargets(id, payload.Chats)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data": map[string]any{
			"chats": targets,
		},
	})
}

func (s *Server) handleRequestChatHistory(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload session.RequestChatHistoryRequest
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "error": "invalid json body"})
		return
	}

	res, err := s.manager.RequestChatHistory(r.Context(), id, payload)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "error": err.Error()})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    res,
	})
}

func (s *Server) handleGetAvatar(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	jid := r.PathValue("jid")

	avatar, err := s.manager.GetAvatar(r.Context(), id, jid)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    avatar,
	})
}

func (s *Server) handleCheckNumbers(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")

	var payload struct {
		Numbers []string `json:"numbers"`
	}
	if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{
			"success": false,
			"error":   "invalid json body",
		})
		return
	}

	results, err := s.manager.CheckNumbers(r.Context(), id, payload.Numbers)
	if err != nil {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{
			"success": false,
			"error":   err.Error(),
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    results,
	})
}

func writeJSON(w http.ResponseWriter, status int, payload any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(payload)
}
