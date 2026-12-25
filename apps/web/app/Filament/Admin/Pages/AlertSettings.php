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

    public string $activeMailer = '';

    public string $mailHost = '';

    public string $mailPort = '';

    public string $mailFrom = '';

    public ?string $lastTestError = null;

    public function mount(): void
    {
        $this->alertEmail = (string) SystemSetting::getValue('alert_email', HealthAlertService::DEFAULT_ALERT_EMAIL);
        $this->alertEnabled = SystemSetting::getBool('alert_enabled', true);
        $this->alertCooldownMinutes = max(1, SystemSetting::getInt('alert_cooldown_minutes', 30));
        $this->workerTimeoutMinutes = max(1, SystemSetting::getInt('worker_heartbeat_timeout_minutes', 5));
        $this->lastWorkerHeartbeat = SystemSetting::getValue('last_worker_heartbeat_at');
        $this->activeMailer = (string) config('mail.default', 'log');
        $this->mailHost = (string) config('mail.mailers.smtp.host', '');
        $this->mailPort = (string) config('mail.mailers.smtp.port', '');
        $this->mailFrom = (string) config('mail.from.address', '');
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

        $this->lastTestError = null;
        $mailer = (string) config('mail.default', 'log');

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->lastTestError = "MAIL_MAILER saat ini '{$mailer}'. Email hanya ditulis ke log, tidak dikirim ke inbox.";
            Notification::make()
                ->title("MAIL_MAILER masih '{$mailer}'")
                ->body('Ubah MAIL_MAILER=smtp dan isi MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS di file .env VPS lalu jalankan php8.5 artisan optimize.')
                ->warning()
                ->persistent()
                ->send();

            return;
        }

        $sent = $alertService->sendTestAlert(trim($this->alertEmail));

        if ($sent) {
            Notification::make()
                ->title('Email uji coba terkirim')
                ->body("Silakan periksa kotak masuk / spam {$this->alertEmail} (mailer: {$mailer}).")
                ->success()
                ->send();
        } else {
            $err = $alertService->getLastError() ?: 'Periksa konfigurasi MAIL_* di file .env server Anda.';
            $this->lastTestError = $err;
            Notification::make()
                ->title('Gagal mengirim email uji coba')
                ->body($err)
                ->danger()
                ->persistent()
                ->send();
        }
    }
}
