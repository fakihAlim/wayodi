<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaNode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Paket Internal Unlimited (Fase 1) + Paket Publik Siap SaaS (Fase 2)
        $internalPlan = Plan::query()->updateOrCreate(
            ['slug' => 'internal-unlimited'],
            [
                'name' => 'Internal Unlimited',
                'description' => 'Paket operasional internal tanpa batas kuota bulanan.',
                'price_monthly' => 0,
                'max_devices' => null,
                'monthly_message_limit' => null,
                'max_contacts' => null,
                'media_retention_days' => 14,
                'features' => [
                    'webhook' => true,
                    'media_send' => true,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => true,
                    'max_cs_agents' => null,
                ],
                'is_public' => false,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'description' => 'Text Only • 1.000 pesan/bulan, personal, grup, jadwal, autoreply, webhook & API.',
                'price_monthly' => 0,
                'max_devices' => 1,
                'monthly_message_limit' => 1000,
                'max_contacts' => 1000,
                'media_retention_days' => 3,
                'features' => [
                    'webhook' => true,
                    'media_send' => false,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => false,
                    'remove_watermark' => false,
                    'device_notification' => false,
                    'max_cs_agents' => 0,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'lite'],
            [
                'name' => 'Lite',
                'description' => 'Text Only • 1.000 pesan/bulan, tanpa watermark, notifikasi perangkat.',
                'price_monthly' => 25000,
                'max_devices' => 1,
                'monthly_message_limit' => 1000,
                'max_contacts' => 2500,
                'media_retention_days' => 7,
                'features' => [
                    'webhook' => true,
                    'media_send' => false,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => false,
                    'remove_watermark' => true,
                    'device_notification' => true,
                    'max_cs_agents' => 0,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'regular'],
            [
                'name' => 'Regular',
                'description' => 'Text Only • 10.000 pesan/bulan, autoreply spreadsheet & 2 CS Agent.',
                'price_monthly' => 66000,
                'max_devices' => 1,
                'monthly_message_limit' => 10000,
                'max_contacts' => 10000,
                'media_retention_days' => 7,
                'features' => [
                    'webhook' => true,
                    'media_send' => false,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => true,
                    'remove_watermark' => true,
                    'device_notification' => true,
                    'max_cs_agents' => 2,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'regular-pro'],
            [
                'name' => 'Regular Pro',
                'description' => 'Text Only • 25.000 pesan/bulan, autoreply spreadsheet & 2 CS Agent.',
                'price_monthly' => 110000,
                'max_devices' => 1,
                'monthly_message_limit' => 25000,
                'max_contacts' => 25000,
                'media_retention_days' => 14,
                'features' => [
                    'webhook' => true,
                    'media_send' => false,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => true,
                    'remove_watermark' => true,
                    'device_notification' => true,
                    'max_cs_agents' => 2,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'master'],
            [
                'name' => 'Master',
                'description' => 'Text Only • Unlimited pesan/bulan, autoreply spreadsheet & 4 CS Agent.',
                'price_monthly' => 175000,
                'max_devices' => 1,
                'monthly_message_limit' => null,
                'max_contacts' => null,
                'media_retention_days' => 14,
                'features' => [
                    'webhook' => true,
                    'media_send' => false,
                    'number_check' => true,
                    'csv_import' => true,
                    'autoreply_spreadsheet' => true,
                    'remove_watermark' => true,
                    'device_notification' => true,
                    'max_cs_agents' => 4,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        // Nonaktifkan paket placeholder lama agar daftar harga publik bersih mengikuti 5 tier di atas.
        Plan::query()->whereIn('slug', ['starter', 'pro-business'])->update(['is_public' => false, 'is_active' => false]);

        // 2. Seed Primary Local Go WA Engine Node
        $nodeCfg = config('wagateway.default_node');
        WaNode::query()->updateOrCreate(
            ['code' => $nodeCfg['code']],
            [
                'name' => $nodeCfg['name'],
                'base_url' => $nodeCfg['base_url'],
                'secret_key' => $nodeCfg['secret'],
                'max_sessions' => $nodeCfg['max_sessions'],
                'status' => 'online',
            ],
        );

        // 3. Seed Akun Pemilik (Super Admin + Default Workspace)
        $ownerCfg = config('wagateway.owner');
        $owner = User::query()->updateOrCreate(
            ['email' => $ownerCfg['email']],
            [
                'name' => $ownerCfg['name'],
                'password' => Hash::make($ownerCfg['password']),
                'is_super_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $tenant = Tenant::query()->firstOrCreate(
            ['owner_id' => $owner->id],
            [
                'name' => 'Workspace Utama',
                'slug' => 'utama',
                'is_active' => true,
            ],
        );

        $tenant->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner'],
        ]);

        Subscription::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'plan_id' => $internalPlan->id,
                'status' => 'active',
                'starts_at' => now(),
                'expires_at' => null,
                'messages_used' => 0,
                'period_resets_at' => now()->addMonth(),
            ],
        );
    }
}
