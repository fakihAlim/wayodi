<?php

namespace App\Filament\App\Resources\DeviceResource\Pages;

use App\Filament\App\Resources\DeviceResource;
use App\Models\Device;
use App\Services\QrCodeSvgService;
use App\Services\WaEngineClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Throwable;

class ConnectDevice extends Page
{
    use InteractsWithRecord;

    protected static string $resource = DeviceResource::class;

    protected static ?string $title = 'Tautkan Nomor WhatsApp';

    protected string $view = 'filament.app.resources.device-resource.pages.connect-device';

    public string $pairingPhone = '';

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
        if ($this->record instanceof Device && ! empty($this->record->phone_number)) {
            $this->pairingPhone = $this->record->phone_number;
        }

        $this->refreshFromEngine(silent: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar Perangkat')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => DeviceResource::getUrl('index')),
        ];
    }

    public function startQrSession(WaEngineClient $engine): void
    {
        /** @var Device $device */
        $device = $this->getRecord();

        try {
            $snap = $engine->connectQr($device);
            $device->update([
                'status' => $snap['status'] ?? 'qr_waiting',
                'last_qr_code' => $snap['qr_code'] ?? $device->last_qr_code,
                'last_pairing_code' => null,
            ]);
            Notification::make()->title('QR Code siap dipindai')->success()->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menghubungi WA Engine')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function requestPairingCode(WaEngineClient $engine): void
    {
        $this->validate([
            'pairingPhone' => ['required', 'string', 'min:8', 'max:25'],
        ]);

        /** @var Device $device */
        $device = $this->getRecord();

        try {
            $snap = $engine->connectPairingCode($device, $this->pairingPhone);
            $device->update([
                'status' => $snap['status'] ?? 'pairing_waiting',
                'last_pairing_code' => $snap['pairing_code'] ?? null,
                'last_qr_code' => null,
            ]);
            Notification::make()
                ->title('Pairing Code 8-digit berhasil dibuat')
                ->body('Masukkan kode tersebut di aplikasi WhatsApp ponsel Anda.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal membuat Pairing Code')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function refreshFromEngine(bool $silent = false): void
    {
        /** @var Device $device */
        $device = $this->getRecord();
        $device->refresh();

        try {
            $snap = app(WaEngineClient::class)->getSession($device);
            if (! empty($snap['status'])) {
                $updates = ['status' => $snap['status']];
                if ($snap['status'] === 'connected') {
                    $updates['last_qr_code'] = null;
                    $updates['last_pairing_code'] = null;
                    $updates['phone_number'] = $snap['phone_number'] ?? $device->phone_number;
                    $updates['wa_jid'] = $snap['jid'] ?? $device->wa_jid;
                    $updates['push_name'] = $snap['push_name'] ?? $device->push_name;
                    $updates['last_connected_at'] = $device->last_connected_at ?? now();
                } elseif (! empty($snap['qr_code'])) {
                    $updates['last_qr_code'] = $snap['qr_code'];
                } elseif (! empty($snap['pairing_code'])) {
                    $updates['last_pairing_code'] = $snap['pairing_code'];
                }
                $device->update($updates);
            }
        } catch (Throwable $e) {
            if (! $silent) {
                Notification::make()
                    ->title('Engine lokal belum merespons')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();
            }
        }
    }

    public function getQrSvgProperty(): ?string
    {
        /** @var Device $device */
        $device = $this->getRecord();

        return app(QrCodeSvgService::class)->render($device->last_qr_code);
    }
}
