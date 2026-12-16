<?php

namespace App\Services;

use App\Jobs\RecordWorkerHeartbeatJob;
use App\Mail\HealthAlertMail;
use App\Models\SystemSetting;
use App\Models\WaNode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HealthAlertService
{
    public const DEFAULT_ALERT_EMAIL = 'yodi@uvers.ac.id';

    public function getAlertEmail(): string
    {
        $email = trim((string) SystemSetting::getValue('alert_email', self::DEFAULT_ALERT_EMAIL));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : self::DEFAULT_ALERT_EMAIL;
    }

    public function isAlertEnabled(): bool
    {
        return SystemSetting::getBool('alert_enabled', true);
    }

    public function getCooldownMinutes(): int
    {
        return max(1, SystemSetting::getInt('alert_cooldown_minutes', 30));
    }

    public function getWorkerTimeoutMinutes(): int
    {
        return max(1, SystemSetting::getInt('worker_heartbeat_timeout_minutes', 5));
    }

    public function notifyNodeOffline(WaNode $node, string $errorMessage = ''): bool
    {
        if (! $this->isAlertEnabled()) {
            return false;
        }

        $cooldownKey = "last_node_alert_at:{$node->id}";
        if (! $this->canSendAlert($cooldownKey)) {
            return false;
        }

        $sent = $this->sendAlert(
            title: "WA Node Offline: {$node->name} ({$node->code})",
            severity: 'critical',
            summary: "WA Engine Node '{$node->name}' tidak merespons health check dan berstatus OFFLINE.",
            details: [
                'Node Code' => $node->code,
                'Base URL' => $node->base_url,
                'Last Seen' => $node->last_seen_at?->toDateTimeString() ?? 'Belum pernah',
                'Error' => $errorMessage !== '' ? $errorMessage : 'Connection failed / timeout',
                'Waktu Deteksi' => now()->toDateTimeString(),
            ],
        );

        if ($sent) {
            SystemSetting::setValue($cooldownKey, now()->toIso8601String());
        }

        return $sent;
    }

    public function notifyNodeRecovered(WaNode $node): bool
    {
        $hadAlert = SystemSetting::getValue("last_node_alert_at:{$node->id}") !== null;
        if (! $hadAlert) {
            return false;
        }

        SystemSetting::setValue("last_node_alert_at:{$node->id}", null);

        if (! $this->isAlertEnabled()) {
            return false;
        }

        return $this->sendAlert(
            title: "WA Node Pulih: {$node->name} ({$node->code})",
            severity: 'resolved',
            summary: "WA Engine Node '{$node->name}' kembali ONLINE.",
            details: [
                'Node Code' => $node->code,
                'Base URL' => $node->base_url,
                'Sesi Aktif' => (string) $node->active_sessions_count,
                'RAM Go Engine' => $node->memory_mb !== null ? "{$node->memory_mb} MB" : '-',
                'Waktu Pulih' => now()->toDateTimeString(),
            ],
        );
    }

    public function dispatchWorkerHeartbeat(): void
    {
        if (SystemSetting::getValue('worker_heartbeat_dispatched_at') === null) {
            SystemSetting::setValue('worker_heartbeat_dispatched_at', now()->toIso8601String());
        }

        RecordWorkerHeartbeatJob::dispatch()->onQueue('wa-outbound');
    }

    public function checkWorkerHealth(): bool
    {
        if (! $this->isAlertEnabled()) {
            return true;
        }

        $timeoutMinutes = $this->getWorkerTimeoutMinutes();
        $lastHeartbeatRaw = SystemSetting::getValue('last_worker_heartbeat_at');
        $dispatchedRaw = SystemSetting::getValue('worker_heartbeat_dispatched_at');

        $referenceTime = $lastHeartbeatRaw
            ? Carbon::parse((string) $lastHeartbeatRaw)
            : ($dispatchedRaw ? Carbon::parse((string) $dispatchedRaw) : null);

        $isStale = $referenceTime !== null && $referenceTime->lte(now()->subMinutes($timeoutMinutes));

        $oldestPendingSeconds = null;
        if (Schema::hasTable('jobs')) {
            $oldestCreatedAt = DB::table('jobs')->min('created_at');
            if ($oldestCreatedAt !== null) {
                $oldestPendingSeconds = max(0, now()->timestamp - (int) $oldestCreatedAt);
            }
        }

        $hasStuckJobs = $oldestPendingSeconds !== null && $oldestPendingSeconds >= ($timeoutMinutes * 60);

        if (! $isStale && ! $hasStuckJobs) {
            $hadWorkerAlert = SystemSetting::getValue('last_worker_alert_at') !== null;
            if ($hadWorkerAlert && $lastHeartbeatRaw !== null) {
                SystemSetting::setValue('last_worker_alert_at', null);
                $this->sendAlert(
                    title: 'Queue Worker Pulih',
                    severity: 'resolved',
                    summary: 'Background Queue Worker kembali memproses antrean dengan normal.',
                    details: [
                        'Last Heartbeat' => (string) $lastHeartbeatRaw,
                        'Waktu Pulih' => now()->toDateTimeString(),
                    ],
                );
            }

            return true;
        }

        if (! $this->canSendAlert('last_worker_alert_at')) {
            return false;
        }

        $sent = $this->sendAlert(
            title: 'Queue Worker Tidak Merespons / Antrean Macet',
            severity: 'critical',
            summary: "Background queue worker tidak memperbarui heartbeat atau terdapat antrean tertahan lebih dari {$timeoutMinutes} menit.",
            details: [
                'Last Heartbeat' => $lastHeartbeatRaw ? (string) $lastHeartbeatRaw : 'Belum pernah tercatat',
                'Timeout Threshold' => "{$timeoutMinutes} menit",
                'Antrean Tertua' => $oldestPendingSeconds !== null ? "{$oldestPendingSeconds} detik" : '0 detik',
                'Waktu Deteksi' => now()->toDateTimeString(),
            ],
        );

        if ($sent) {
            SystemSetting::setValue('last_worker_alert_at', now()->toIso8601String());
        }

        return false;
    }

    public function sendTestAlert(?string $overrideEmail = null): bool
    {
        $recipient = $overrideEmail && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)
            ? $overrideEmail
            : $this->getAlertEmail();

        return $this->sendAlert(
            title: 'Uji Coba Notifikasi Kesehatan Sistem',
            severity: 'info',
            summary: 'Ini adalah email uji coba untuk memastikan sistem alerting kesehatan Node & Worker WA Gateway berfungsi dengan baik.',
            details: [
                'Email Penerima' => $recipient,
                'App URL' => (string) config('app.url'),
                'Waktu Pengiriman' => now()->toDateTimeString(),
            ],
            overrideEmail: $recipient,
        );
    }

    protected function canSendAlert(string $settingKey): bool
    {
        $lastAlertRaw = SystemSetting::getValue($settingKey);
        if (! $lastAlertRaw) {
            return true;
        }

        try {
            $lastAlert = Carbon::parse((string) $lastAlertRaw);

            return $lastAlert->lte(now()->subMinutes($this->getCooldownMinutes()));
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * @param array<string, string|int|null> $details
     */
    protected function sendAlert(
        string $title,
        string $severity,
        string $summary,
        array $details = [],
        ?string $overrideEmail = null,
    ): bool {
        $recipient = $overrideEmail ?: $this->getAlertEmail();

        try {
            Mail::to($recipient)->send(new HealthAlertMail(
                alertTitle: $title,
                severity: $severity,
                summary: $summary,
                details: $details,
            ));

            return true;
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email alert kesehatan sistem', [
                'recipient' => $recipient,
                'title' => $title,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
