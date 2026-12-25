<?php

namespace App\Filament\App\Pages;

use App\Exceptions\QuotaExceededException;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\QuotaGuardService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class TeamAgents extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Tim CS';

    protected static ?string $title = 'Tim CS & Akses Inbox';

    protected static string | UnitEnum | null $navigationGroup = 'Perangkat & Tim';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.app.pages.team-agents';

    public string $search = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'agent';

    public function addAgent(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:agent,admin'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        $alreadyMember = $user && $tenant->users()->where('users.id', $user->id)->exists();
        if (! $alreadyMember) {
            try {
                app(QuotaGuardService::class)->ensureCanAddCsAgent($tenant);
            } catch (QuotaExceededException $e) {
                Notification::make()
                    ->title('Batas CS Agent Tercapai')
                    ->body($e->getMessage())
                    ->danger()
                    ->send();

                return;
            }
        }

        if (! $user) {
            if (empty($validated['password'])) {
                $this->addError('password', 'Password minimal 8 karakter wajib diisi untuk akun CS baru.');

                return;
            }

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_super_admin' => false,
                'is_active' => true,
            ]);
        }

        $tenant->users()->syncWithoutDetaching([
            $user->id => ['role' => $validated['role']],
        ]);
        AuditLog::record('agent.added', $user, ['email' => $user->email, 'role' => $validated['role']], $tenant->id);

        $this->reset(['name', 'email', 'password']);
        $this->role = 'agent';

        Notification::make()
            ->title('CS Agent berhasil ditambahkan')
            ->body("{$user->email} sekarang memiliki akses ke Shared Inbox workspace ini.")
            ->success()
            ->send();
    }

    public function removeAgent(int $userId): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || $tenant->owner_id === $userId) {
            Notification::make()
                ->title('Tidak dapat menghapus pemilik workspace')
                ->danger()
                ->send();

            return;
        }

        $tenant->users()->detach($userId);
        AuditLog::record('agent.removed', null, ['removed_user_id' => $userId], $tenant->id);

        Notification::make()
            ->title('CS Agent dihapus dari workspace')
            ->warning()
            ->send();
    }

    public function getMembersProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        $query = $tenant->users()->orderBy('users.name');
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->where('users.name', 'like', "%{$term}%")
                    ->orWhere('users.email', 'like', "%{$term}%");
            });
        }

        return $query->get();
    }

    /**
     * @return array{used: int, max: ?int, label: string, isFull: bool}
     */
    public function getAgentQuotaProperty(): array
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return ['used' => 0, 'max' => null, 'label' => '0 CS', 'isFull' => false];
        }

        $used = (int) $tenant->users()->where('users.id', '!=', $tenant->owner_id)->count();
        $plan = $tenant->subscription()->with('plan')->first()?->plan;
        $rawMax = ($plan && $plan->slug !== 'internal-unlimited')
            ? data_get($plan->features, 'max_cs_agents')
            : null;
        $max = $rawMax === null ? null : max(0, (int) $rawMax);

        return [
            'used' => $used,
            'max' => $max,
            'label' => $max === null ? "{$used} CS · Unlimited" : "{$used} / {$max} CS",
            'isFull' => $max !== null && $used >= $max,
        ];
    }

    protected function getTenant(): ?Tenant
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        return $tenant;
    }
}
