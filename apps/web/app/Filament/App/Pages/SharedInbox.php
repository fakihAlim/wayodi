<?php

namespace App\Filament\App\Pages;

use App\Models\Conversation;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InboxService;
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

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.app.pages.shared-inbox';

    public string $filter = 'all'; // all, mine, unassigned, open, resolved

    public string $search = '';

    public ?string $selectedConversationId = null;

    public string $replyText = '';

    public string $replyMediaUrl = '';

    public $attachment = null;

    public ?string $replyToWaId = null;

    public ?string $replyToSender = null;

    public ?string $replyToPreview = null;

    public ?string $editingMessageId = null;

    public string $editingText = '';

    public function mount(): void
    {
        $first = $this->getConversationsProperty()->first();
        if ($first) {
            $this->selectConversation($first->id);
        }
    }

    public function selectConversation(string $conversationId): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $conversation = Conversation::query()
            ->where('tenant_id', $tenant->id)
            ->find($conversationId);

        if (! $conversation) {
            return;
        }

        $this->selectedConversationId = $conversation->id;
        $this->cancelReply();
        $this->cancelEdit();
        app(InboxService::class)->markAsRead($conversation);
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
            ->with(['device', 'assignedUser'])
            ->where('tenant_id', $tenant->id);

        if ($this->filter === 'mine') {
            $query->where('assigned_user_id', auth()->id());
        } elseif ($this->filter === 'unassigned') {
            $query->whereNull('assigned_user_id');
        } elseif ($this->filter === 'open') {
            $query->where('status', 'open');
        } elseif ($this->filter === 'groups') {
            $query->where('is_group', true);
        } elseif ($this->filter === 'resolved') {
            $query->where('status', 'resolved');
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

        return Conversation::query()
            ->with(['device', 'assignedUser', 'messages.user'])
            ->where('tenant_id', $tenant->id)
            ->find($this->selectedConversationId);
    }

    public function getAgentsProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return $tenant->users()->orderBy('users.name')->get();
    }

    protected function getTenant(): ?Tenant
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        return $tenant;
    }
}
