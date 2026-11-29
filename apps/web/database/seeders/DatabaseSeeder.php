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
                ],
                'is_public' => false,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'description' => 'Cocok untuk UMKM & notifikasi aplikasi ringan.',
                'price_monthly' => 50000,
                'max_devices' => 1,
                'monthly_message_limit' => 5000,
                'max_contacts' => 2500,
                'media_retention_days' => 7,
                'features' => [
                    'webhook' => true,
                    'media_send' => true,
                    'number_check' => true,
                    'csv_import' => true,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'pro-business'],
            [
                'name' => 'Pro Business',
                'description' => 'Multi-nomor WhatsApp untuk operasional bisnis skala menengah.',
                'price_monthly' => 150000,
                'max_devices' => 5,
                'monthly_message_limit' => 35000,
                'max_contacts' => 25000,
                'media_retention_days' => 14,
                'features' => [
                    'webhook' => true,
                    'media_send' => true,
                    'number_check' => true,
                    'csv_import' => true,
                ],
                'is_public' => true,
                'is_active' => true,
            ],
        );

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
