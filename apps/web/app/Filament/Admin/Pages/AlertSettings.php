<?php

namespace App\Filament\Admin\Pages;

use App\Models\SystemSetting;
use App\Services\HealthAlertService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class AlertSettings extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Pengaturan Alert';

    protected static ?string $title = 'Pengaturan Alert Kesehatan Node & Worker';

    protected static string | UnitEnum | null $navigationGroup = 'Infrastruktur';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.admin.pages.alert-settings';

    public string $alertEmail = HealthAlertService::DEFAULT_ALERT_EMAIL;

    public bool $alertEnabled = true;

    public int $alertCooldownMinutes = 30;

    public int $workerTimeoutMinutes = 5;

    public ?string $lastWorkerHeartbeat = null;

    public function mount(): void
    {
        $this->alertEmail = (string) SystemSetting::getValue('alert_email', HealthAlertService::DEFAULT_ALERT_EMAIL);
        $this->alertEnabled = SystemSetting::getBool('alert_enabled', true);
        $this->alertCooldownMinutes = max(1, SystemSetting::getInt('alert_cooldown_minutes', 30));
        $this->workerTimeoutMinutes = max(1, SystemSetting::getInt('worker_heartbeat_timeout_minutes', 5));
        $this->lastWorkerHeartbeat = SystemSetting::getValue('last_worker_heartbeat_at');
    }

    public function save(): void
    {
        $validated = $this->validate([
            'alertEmail' => ['required', 'email', 'max:255'],
            'alertEnabled' => ['boolean'],
            'alertCooldownMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'workerTimeoutMinutes' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        SystemSetting::setValue('alert_email', trim($validated['alertEmail']));
        SystemSetting::setValue('alert_enabled', $validated['alertEnabled'] ? '1' : '0');
        SystemSetting::setValue('alert_cooldown_minutes', (string) $validated['alertCooldownMinutes']);
        SystemSetting::setValue('worker_heartbeat_timeout_minutes', (string) $validated['workerTimeoutMinutes']);

        Notification::make()
            ->title('Pengaturan alert berhasil disimpan')
            ->body("Notifikasi kesehatan Node & Worker akan dikirim ke {$validated['alertEmail']}.")
            ->success()
            ->send();
    }

    public function sendTestEmail(HealthAlertService $alertService): void
    {
        $this->validate([
            'alertEmail' => ['required', 'email', 'max:255'],
        ]);

        $sent = $alertService->sendTestAlert(trim($this->alertEmail));

        if ($sent) {
            Notification::make()
                ->title('Email uji coba terkirim')
                ->body("Silakan periksa kotak masuk {$this->alertEmail}.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Gagal mengirim email uji coba')
                ->body('Periksa konfigurasi MAIL_* di file .env server Anda.')
                ->danger()
                ->send();
        }
    }
}
