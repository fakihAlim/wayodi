<?php

namespace App\Filament\App\Pages;

use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use App\Models\QuickReply;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InboxService;
use App\Services\MediaAutoDownloadService;
use App\Services\PhonebookSyncService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class SharedInbox extends Page
{
    use WithFileUploads;
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationLabel = 'Shared Inbox';

    protected static ?string $title = 'Shared Inbox & Multi-CS Agent';

    protected static string | UnitEnum | null $navigationGroup = 'Harian';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return null;
        }

        $unread = (int) Conversation::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_archived', false)
            ->sum('unread_count');

        return $unread > 0 ? ($unread > 99 ? '99+' : (string) $unread) : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    protected string $view = 'filament.app.pages.shared-inbox';

    public string $filter = 'all'; // all, mine, unassigned, groups, pinned, archived, open, resolved

    public string $deviceFilter = '';

    public string $labelFilter = '';

    public string $search = '';

    public string $threadSearch = '';

    public bool $mediaOnly = false;

    public string $mediaTypeFilter = 'all'; // all, image, video, audio, document

    public bool $revokedOrEditedOnly = false;

    public bool $internalNoteMode = false;

    public string $newLabel = '';

    public bool $showExtraComposer = false;

    public ?string $selectedConversationId = null;

    public string $replyText = '';

    public string $replyMediaUrl = '';

    public $attachment = null;

    public ?string $replyToWaId = null;

    public ?string $replyToSender = null;

    public ?string $replyToPreview = null;

    public ?string $editingMessageId = null;

    public string $editingText = '';

    public string $specialPanel = ''; // '', 'location', 'contact', 'poll'

    public string $locLat = '';

    public string $locLng = '';

    public string $locName = '';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $pollQuestion = '';

    public string $pollOptions = '';

    public ?string $forwardingMessageId = null;

    public string $forwardTo = '';

    public bool $showNewContactPanel = false;

    public string $newContactName = '';

    public string $newContactPhone = '';

    public ?string $newContactDeviceId = null;

    public bool $showEditContactPanel = false;

    public string $editContactName = '';

    public int $syncHistoryCount = 50;

    public int $messageLimit = 60;

    public function mount(): void
    {
        $first = $this->conversations->first();
        if ($first) {
            $this->selectConversation($first->id, $first);
        }
    }

    public function loadOlderMessages(): void
    {
        $this->messageLimit = min(2000, $this->messageLimit + 60);
    }

    public function selectConversation(string $conversationId, ?Conversation $preloaded = null): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $conversation = ($preloaded && $preloaded->id === $conversationId && $preloaded->tenant_id === $tenant->id)
            ? $preloaded
            : ($this->conversations->firstWhere('id', $conversationId)
                ?? Conversation::query()
                    ->where('tenant_id', $tenant->id)
                    ->find($conversationId));

        if (! $conversation) {
            return;
        }

        $this->selectedConversationId = $conversation->id;
        $this->threadSearch = '';
        $this->mediaOnly = false;
        $this->mediaTypeFilter = 'all';
        $this->revokedOrEditedOnly = false;
        $this->internalNoteMode = false;
        $this->newLabel = '';
        $this->messageLimit = 60;
        $this->cancelReply();
        $this->cancelEdit();
        $this->specialPanel = '';
        $this->cancelForward();
        $this->showExtraComposer = false;
        $this->showEditContactPanel = false;
        $this->editContactName = '';
        app(InboxService::class)->markAsRead($conversation);
    }

    public function toggleNewContactPanel(): void
    {
        $this->showNewContactPanel = ! $this->showNewContactPanel;
        if ($this->showNewContactPanel && ! $this->newContactDeviceId) {
            $firstDevice = $this->getConnectedDevicesProperty()->first();
            $this->newContactDeviceId = $firstDevice?->id;
        }
    }

    public function addNewContact(PhonebookSyncService $syncService): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $devices = $this->getConnectedDevicesProperty();
        $device = $this->newContactDeviceId
            ? Device::query()->with('waNode')->where('tenant_id', $tenant->id)->find($this->newContactDeviceId)
            : $devices->first();

        if (! $device) {
            $device = Device::query()->with('waNode')->where('tenant_id', $tenant->id)->first();
        } else {
            $device->loadMissing('waNode');
        }

        try {
            $result = $syncService->addOrUpdateContact(
                tenant: $tenant,
                device: $device,
                name: $this->newContactName,
                phone: $this->newContactPhone,
                ensureConversation: $device !== null,
            );

            $this->newContactName = '';
            $this->newContactPhone = '';
            $this->showNewContactPanel = false;

            if ($result['conversation']) {
                $this->selectedConversationId = $result['conversation']->id;
            }

            $body = $result['engine_synced']
                ? 'Kontak tersimpan di aplikasi dan disinkronkan ke engine WA.'
                : 'Kontak tersimpan di aplikasi.';

            Notification::make()
                ->title('Kontak disimpan: ' . $result['contact']->name)
                ->body($body)
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menambah kontak')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function toggleEditContactPanel(): void
    {
        $conversation = $this->getSelectedConversationProperty();
        if (! $conversation || $conversation->is_group) {
            return;
        }

        $this->showEditContactPanel = ! $this->showEditContactPanel;
        if ($this->showEditContactPanel) {
            $this->editContactName = (string) ($conversation->contact_name ?: '');
        }
    }

    public function saveActiveContact(PhonebookSyncService $syncService): void
    {
        $tenant = $this->getTenant();
        $conversation = $this->getSelectedConversationProperty();
        if (! $tenant || ! $conversation || $conversation->is_group) {
            return;
        }

        try {
            $result = $syncService->addOrUpdateContact(
                tenant: $tenant,
                device: $conversation->device,
                name: $this->editContactName,
                phone: $conversation->phone_number,
                ensureConversation: false,
            );

            $this->showEditContactPanel = false;
            $this->editContactName = '';

            $body = $result['engine_synced']
                ? 'Nama kontak diperbarui di Buku Kontak, percakapan, dan engine WA.'
                : 'Nama kontak diperbarui di Buku Kontak dan percakapan.';

            Notification::make()
                ->title('Kontak disimpan: ' . $result['contact']->name)
                ->body($body)
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menyimpan kontak')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function togglePin(): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }
        $next = ! (bool) $conversation->is_pinned;
        $conversation->update(['is_pinned' => $next]);
        Notification::make()->title($next ? 'Chat disematkan (Pin)' : 'Pin chat dilepas')->success()->send();
    }

    public function toggleArchive(): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }
        $next = ! (bool) $conversation->is_archived;
        $conversation->update(['is_archived' => $next]);
        Notification::make()->title($next ? 'Chat diarsipkan' : 'Chat dikeluarkan dari arsip')->success()->send();
    }

    public function toggleMute(): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }
        $next = ! (bool) $conversation->is_muted;
        $conversation->update(['is_muted' => $next]);
        Notification::make()->title($next ? 'Notifikasi chat dibisukan' : 'Notifikasi chat aktif kembali')->success()->send();
    }

    public function markUnread(InboxService $inboxService): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }
        $inboxService->markAsUnread($conversation);
        Notification::make()->title('Chat ditandai belum dibaca')->info()->send();
    }

    public function addLabel(): void
    {
        $conversation = $this->selectedConversation;
        $tag = trim($this->newLabel);
        if (! $conversation || $tag === '') {
            return;
        }
        $labels = is_array($conversation->labels) ? $conversation->labels : [];
        if (! in_array($tag, $labels, true)) {
            $labels[] = mb_substr($tag, 0, 28);
            $conversation->update(['labels' => array_values($labels)]);
        }
        $this->newLabel = '';
    }

    public function removeLabel(string $label): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }
        $labels = is_array($conversation->labels) ? $conversation->labels : [];
        $filtered = array_values(array_filter($labels, static fn ($l): bool => (string) $l !== $label));
        $conversation->update(['labels' => $filtered !== [] ? $filtered : null]);
    }

    public function applyQuickReply(string $quickReplyId): void
    {
        if ($quickReplyId === '') {
            return;
        }
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }
        $tpl = QuickReply::query()
            ->where('tenant_id', $tenant->id)
            ->find((int) $quickReplyId);
        if (! $tpl) {
            return;
        }
        $this->replyText = trim($this->replyText) === ''
            ? $tpl->body
            : $this->replyText . "\n" . $tpl->body;
        $this->internalNoteMode = false;
    }

    public function toggleAutoDownloadMedia(MediaAutoDownloadService $autoDL): void
    {
        $conversation = $this->selectedConversation;
        if (! $conversation) {
            return;
        }

        $next = ! (bool) $conversation->auto_download_media;
        $autoDL->setForConversation($conversation, $next);

        Notification::make()
            ->title($next ? 'Auto-download semua media aktif' : 'Auto-download semua media nonaktif')
            ->body($next
                ? 'Semua media (termasuk file besar & saat Sync Pesan) untuk chat ini akan diunduh otomatis dan disimpan permanen.'
                : 'Chat ini kembali memakai batas media standar.')
            ->success()
            ->send();
    }

    public function syncChatHistory(InboxService $inboxService): void
    {
        $conversation = $this->getSelectedConversationProperty();
        if (! $conversation) {
            return;
        }

        try {
            $res = $inboxService->syncChatHistory($conversation, $this->syncHistoryCount);
            $count = (int) ($res['requested_count'] ?? $this->syncHistoryCount);
            $anchorLabel = (string) ($res['anchor_label'] ?? '');

            Notification::make()
                ->title("Permintaan sync {$count} pesan dikirim")
                ->body($anchorLabel !== ''
                    ? "Meminta hingga {$count} pesan sebelum {$anchorLabel} WIB dari HP. Pesan akan muncul otomatis dalam beberapa detik."
                    : "Meminta hingga {$count} pesan lama dari HP. Pesan akan muncul otomatis dalam beberapa detik.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal sync pesan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function toggleSpecialPanel(string $panel): void
    {
        $this->cancelEdit();
        $this->cancelForward();
        $this->specialPanel = $this->specialPanel === $panel ? '' : $panel;
    }

    public function sendSpecialMessage(InboxService $inboxService): void
    {
        $conversation = $this->getSelectedConversationProperty();
        /** @var User|null $user */
        $user = auth()->user();
        if (! $conversation || ! $user) {
            return;
        }

        try {
            if ($this->specialPanel === 'location') {
                if ($this->locLat === '' || $this->locLng === '') {
                    throw new \InvalidArgumentException('Latitude dan Longitude wajib diisi.');
                }
                $label = trim($this->locName) !== '' ? trim($this->locName) : "{$this->locLat}, {$this->locLng}";
                $inboxService->sendSpecial($conversation, $user, 'location', [
                    'latitude' => (float) $this->locLat,
                    'longitude' => (float) $this->locLng,
                    'location_name' => trim($this->locName) ?: null,
                ], $label);
                $this->reset(['locLat', 'locLng', 'locName']);
            } elseif ($this->specialPanel === 'contact') {
                if (trim($this->contactName) === '' || trim($this->contactPhone) === '') {
                    throw new \InvalidArgumentException('Nama dan nomor kontak wajib diisi.');
                }
                $inboxService->sendSpecial($conversation, $user, 'contact', [
                    'contact_name' => trim($this->contactName),
                    'contact_phone' => trim($this->contactPhone),
                ], trim($this->contactName));
                $this->reset(['contactName', 'contactPhone']);
            } elseif ($this->specialPanel === 'poll') {
                $opts = array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', $this->pollOptions) ?: [])));
                if (trim($this->pollQuestion) === '' || count($opts) < 2) {
                    throw new \InvalidArgumentException('Pertanyaan dan minimal 2 opsi poll wajib diisi.');
                }
                $inboxService->sendSpecial($conversation, $user, 'poll', [
                    'poll_question' => trim($this->pollQuestion),
                    'poll_options' => $opts,
                    'poll_selectable_count' => 1,
                ], trim($this->pollQuestion));
                $this->reset(['pollQuestion', 'pollOptions']);
            } else {
                return;
            }

            $this->specialPanel = '';
            Notification::make()->title('Pesan masuk antrean kirim')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal mengirim pesan')->body($e->getMessage())->danger()->send();
        }
    }

    public function startForward(string $messageId): void
    {
        $this->cancelReply();
        $this->cancelEdit();
        $this->specialPanel = '';
        $this->forwardingMessageId = $messageId;
        $this->forwardTo = '';
    }

    public function cancelForward(): void
    {
        $this->forwardingMessageId = null;
        $this->forwardTo = '';
    }

    public function submitForward(\App\Services\MessageDispatcher $dispatcher): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $this->forwardingMessageId || trim($this->forwardTo) === '') {
            Notification::make()->title('Isi nomor atau JID grup tujuan forward')->warning()->send();
            return;
        }

        $msg = \App\Models\Message::query()
            ->with('device.waNode')
            ->where('tenant_id', $tenant->id)
            ->find($this->forwardingMessageId);

        if (! $msg || ! $msg->device) {
            $this->cancelForward();
            return;
        }

        try {
            $origMeta = is_array($msg->metadata) ? $msg->metadata : [];
            $meta = ['forward' => true];
            foreach (['latitude', 'longitude', 'location_name', 'location_address', 'contact_name', 'contact_phone', 'vcard', 'poll_question', 'poll_options', 'poll_selectable_count'] as $k) {
                if (array_key_exists($k, $origMeta) && $origMeta[$k] !== null) {
                    $meta[$k] = $origMeta[$k];
                }
            }

            $payload = [
                'to' => trim($this->forwardTo),
                'type' => $msg->type,
                'text' => $msg->body,
                'media_url' => $msg->media_url,
                'filename' => $msg->media_filename,
                'source' => 'inbox',
                'user_id' => auth()->id(),
                'metadata' => $meta,
            ];

            $newMsg = $dispatcher->queueOutbound($msg->device, $payload);

            // Preserve local uploaded/inbound attachment when forwarding media messages.
            if (! empty($msg->media_path) && ! empty($msg->media_disk)) {
                $newMsg->update([
                    'media_disk' => $msg->media_disk,
                    'media_path' => $msg->media_path,
                    'media_mime' => $msg->media_mime,
                    'media_filename' => $msg->media_filename,
                ]);
            }

            $this->cancelForward();
            $this->dispatch('wa-scroll-bottom');
            Notification::make()->title('Pesan diteruskan ke antrean kirim')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Gagal meneruskan pesan')->body($e->getMessage())->danger()->send();
        }
    }

    public function startEdit(string $messageId): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $msg = \App\Models\Message::query()
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->find($messageId);

        if (! $msg || empty($msg->wa_message_id) || $msg->type !== 'text') {
            Notification::make()->title('Hanya pesan teks terkirim yang bisa diedit')->warning()->send();
            return;
        }

        $this->cancelReply();
        $this->editingMessageId = $msg->id;
        $this->editingText = (string) ($msg->body ?? '');
    }

    public function cancelEdit(): void
    {
        $this->editingMessageId = null;
        $this->editingText = '';
    }

    public function saveEdit(InboxService $inboxService): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $this->editingMessageId) {
            return;
        }

        $msg = \App\Models\Message::query()
            ->with('device.waNode')
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->find($this->editingMessageId);

        if (! $msg) {
            $this->cancelEdit();
            return;
        }

        try {
            $inboxService->edit($msg, $this->editingText);
            $this->cancelEdit();
            Notification::make()->title('Pesan berhasil diperbarui')->success()->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mengedit pesan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function setReplyTo(string $messageId): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $msg = \App\Models\Message::query()
            ->where('tenant_id', $tenant->id)
            ->find($messageId);

        if (! $msg || empty($msg->wa_message_id)) {
            Notification::make()->title('Pesan ini belum bisa dibalas langsung')->warning()->send();
            return;
        }

        $this->replyToWaId = $msg->wa_message_id;
        $this->replyToSender = $msg->direction === 'outbound'
            ? ($msg->device?->phone_number ?? $msg->phone_number)
            : $msg->phone_number;
        $this->replyToPreview = \Illuminate\Support\Str::limit((string) ($msg->body ?: "[{$msg->type}]"), 90);
    }

    public function cancelReply(): void
    {
        $this->replyToWaId = null;
        $this->replyToSender = null;
        $this->replyToPreview = null;
    }

    public function reactToMessage(string $messageId, string $emoji, InboxService $inboxService): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $msg = \App\Models\Message::query()
            ->with('device.waNode')
            ->where('tenant_id', $tenant->id)
            ->find($messageId);

        if (! $msg) {
            return;
        }

        try {
            $inboxService->react($msg, $emoji);
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mengirim reaksi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function revokeMessage(string $messageId, InboxService $inboxService): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $msg = \App\Models\Message::query()
            ->with('device.waNode')
            ->where('tenant_id', $tenant->id)
            ->find($messageId);

        if (! $msg) {
            return;
        }

        try {
            $inboxService->revoke($msg, auth()->user()?->name ?? 'inbox');
            Notification::make()->title('Pesan dihapus untuk semua')->success()->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menghapus pesan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function sendReply(InboxService $inboxService): void
    {
        $conversation = $this->getSelectedConversationProperty();
        /** @var User|null $user */
        $user = auth()->user();

        if (! $conversation || ! $user) {
            return;
        }

        try {
            if ($this->internalNoteMode) {
                $inboxService->addInternalNote($conversation, $user, $this->replyText);
                $this->replyText = '';
                $this->dispatch('wa-scroll-bottom');
                Notification::make()->title('Catatan internal CS disimpan')->success()->send();
                return;
            }

            if ($this->attachment !== null) {
                $maxKb = (int) config('wagateway.max_upload_kb', 16384);
                $this->validate([
                    'attachment' => ["file", "max:{$maxKb}"],
                ]);
            }

            $inboxService->reply(
                conversation: $conversation,
                agent: $user,
                text: $this->replyText,
                mediaUrl: $this->replyMediaUrl !== '' ? $this->replyMediaUrl : null,
                attachment: $this->attachment instanceof UploadedFile ? $this->attachment : null,
                replyMeta: [
                    'reply_message_id' => $this->replyToWaId,
                    'reply_sender' => $this->replyToSender,
                    'reply_text' => $this->replyToPreview,
                ],
            );

            $this->replyText = '';
            $this->replyMediaUrl = '';
            $this->attachment = null;
            $this->cancelReply();
            $this->dispatch('wa-scroll-bottom');
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mengirim balasan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function assignAgent(?string $userId, InboxService $inboxService): void
    {
        $conversation = $this->getSelectedConversationProperty();
        if (! $conversation) {
            return;
        }

        $tenant = $this->getTenant();
        $resolvedUserId = ($userId !== null && $userId !== '') ? (int) $userId : null;

        if ($resolvedUserId !== null && $tenant && ! $tenant->users()->where('users.id', $resolvedUserId)->exists()) {
            return;
        }

        $inboxService->assign($conversation, $resolvedUserId);

        Notification::make()
            ->title('Penugasan CS diperbarui')
            ->success()
            ->send();
    }

    public function changeStatus(string $status, InboxService $inboxService): void
    {
        $conversation = $this->getSelectedConversationProperty();
        if (! $conversation) {
            return;
        }

        try {
            $inboxService->updateStatus($conversation, $status);
            Notification::make()
                ->title("Status percakapan diubah menjadi {$status}")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mengubah status')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getConversationsProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        $query = Conversation::query()
            ->select([
                'id',
                'tenant_id',
                'device_id',
                'contact_id',
                'phone_number',
                'is_group',
                'auto_download_media',
                'is_pinned',
                'is_archived',
                'is_muted',
                'labels',
                'contact_name',
                'assigned_user_id',
                'status',
                'unread_count',
                'last_message_at',
                'resolved_at',
                'updated_at',
            ])
            ->with(['device:id,tenant_id,wa_node_id,name,phone_number,status,simulate_typing', 'assignedUser:id,name'])
            ->where('tenant_id', $tenant->id);

        if ($this->deviceFilter !== '') {
            $query->where('device_id', $this->deviceFilter);
        }

        if ($this->labelFilter !== '') {
            $query->whereJsonContains('labels', $this->labelFilter);
        }

        if ($this->filter === 'archived') {
            $query->where('is_archived', true);
        } else {
            $query->where('is_archived', false);
            if ($this->filter === 'mine') {
                $query->where('assigned_user_id', auth()->id());
            } elseif ($this->filter === 'unassigned') {
                $query->whereNull('assigned_user_id');
            } elseif ($this->filter === 'open') {
                $query->where('status', 'open');
            } elseif ($this->filter === 'groups') {
                $query->where('is_group', true);
            } elseif ($this->filter === 'pinned') {
                $query->where('is_pinned', true);
            } elseif ($this->filter === 'resolved') {
                $query->where('status', 'resolved');
            }
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('phone_number', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('last_message_preview', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();
    }

    public function getSelectedConversationProperty(): ?Conversation
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $this->selectedConversationId) {
            return null;
        }

        $fromList = $this->conversations->firstWhere('id', $this->selectedConversationId);
        if ($fromList) {
            return $fromList;
        }

        return Conversation::query()
            ->with(['device:id,tenant_id,wa_node_id,name,phone_number,status,simulate_typing', 'assignedUser:id,name'])
            ->where('tenant_id', $tenant->id)
            ->find($this->selectedConversationId);
    }

    /**
     * @return array{messages: Collection, messagesByWaId: Collection, hasMore: bool}
     */
    public function getThreadDataProperty(): array
    {
        $active = $this->selectedConversation;
        if (! $active) {
            return [
                'messages' => collect(),
                'messagesByWaId' => collect(),
                'hasMore' => false,
            ];
        }

        $limit = max(20, min(2000, $this->messageLimit));
        $tSearch = trim($this->threadSearch);
        $like = $tSearch !== '' ? '%' . addcslashes($tSearch, '%_\\') . '%' : null;

        $applyFilters = function ($query) use ($like): void {
            if ($like !== null) {
                $query->where(function ($q) use ($like): void {
                    $q->where('body', 'like', $like)
                        ->orWhere('media_filename', 'like', $like);
                });
            }

            if ($this->mediaOnly) {
                if (in_array($this->mediaTypeFilter, ['image', 'video', 'audio', 'document'], true)) {
                    if ($this->mediaTypeFilter === 'image') {
                        $query->whereIn('type', ['image', 'sticker']);
                    } else {
                        $query->where('type', $this->mediaTypeFilter);
                    }
                } else {
                    $query->where(function ($q): void {
                        $q->whereIn('type', ['image', 'video', 'audio', 'document', 'sticker'])
                            ->orWhere(function ($m): void {
                                $m->whereNotNull('media_path')->where('media_path', '!=', '');
                            })
                            ->orWhere(function ($m): void {
                                $m->whereNotNull('media_url')->where('media_url', '!=', '');
                            });
                    });
                }
            }

            if ($this->revokedOrEditedOnly) {
                $query->where(function ($q): void {
                    $q->where('is_revoked', true)->orWhere('is_edited', true);
                });
            }
        };

        // Split OR into two composite-index-friendly queries so MariaDB avoids index_merge/filesort.
        $byConvQuery = Message::query()
            ->with('user:id,name')
            ->where('conversation_id', $active->id)
            ->where('tenant_id', $active->tenant_id)
            ->where('device_id', $active->device_id);
        $applyFilters($byConvQuery);
        $byConvRows = $byConvQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get();

        $byPhoneQuery = Message::query()
            ->with('user:id,name')
            ->where('device_id', $active->device_id)
            ->where('phone_number', $active->phone_number)
            ->where('tenant_id', $active->tenant_id);
        $applyFilters($byPhoneQuery);
        $byPhoneRows = $byPhoneQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get();

        $rows = $byConvRows
            ->concat($byPhoneRows)
            ->unique('id')
            ->sort(function (Message $a, Message $b): int {
                $tsCompare = ($b->created_at?->getTimestamp() ?? 0) <=> ($a->created_at?->getTimestamp() ?? 0);
                if ($tsCompare !== 0) {
                    return $tsCompare;
                }

                return strcmp((string) $b->id, (string) $a->id);
            })
            ->values();

        $hasMore = $rows->count() > $limit;
        if ($hasMore) {
            $rows = $rows->take($limit);
        }

        $messages = $rows->reverse()->values();
        $messagesByWaId = $messages->whereNotNull('wa_message_id')->keyBy('wa_message_id');

        $missingQuotedIds = [];
        foreach ($messages as $m) {
            $meta = is_array($m->metadata) ? $m->metadata : [];
            $quotedId = $meta['quoted_message_id'] ?? null;
            if (is_string($quotedId) && $quotedId !== '' && ! $messagesByWaId->has($quotedId)) {
                $missingQuotedIds[$quotedId] = $quotedId;
            }
        }

        if ($missingQuotedIds !== []) {
            $quotedMessages = Message::query()
                ->select(['id', 'wa_message_id', 'direction', 'sender_name', 'phone_number', 'type', 'body'])
                ->where('tenant_id', $active->tenant_id)
                ->where('device_id', $active->device_id)
                ->whereIn('wa_message_id', array_values($missingQuotedIds))
                ->get()
                ->keyBy('wa_message_id');

            $messagesByWaId = $messagesByWaId->union($quotedMessages);
        }

        return [
            'messages' => $messages,
            'messagesByWaId' => $messagesByWaId,
            'hasMore' => $hasMore,
        ];
    }

    public function getAgentsProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return $tenant->users()->select(['users.id', 'users.name'])->orderBy('users.name')->get();
    }

    public function getConnectedDevicesProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return Device::query()
            ->select(['id', 'tenant_id', 'wa_node_id', 'name', 'status', 'simulate_typing'])
            ->where('tenant_id', $tenant->id)
            ->where('status', 'connected')
            ->orderBy('name')
            ->get();
    }

    public function getAllDevicesProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return Device::query()
            ->select(['id', 'name', 'status'])
            ->where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get();
    }

    public function getQuickRepliesProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return QuickReply::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('shortcut')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    public function getAvailableLabelsProperty(): array
    {
        $labels = [];
        foreach ($this->conversations as $conv) {
            if (is_array($conv->labels)) {
                foreach ($conv->labels as $lbl) {
                    $trimmed = trim((string) $lbl);
                    if ($trimmed !== '') {
                        $labels[$trimmed] = $trimmed;
                    }
                }
            }
        }
        sort($labels);

        return array_values($labels);
    }

    protected function getTenant(): ?Tenant
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        return $tenant;
    }
}
