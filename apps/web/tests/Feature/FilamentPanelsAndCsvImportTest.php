<?php

namespace Tests\Feature;

use App\Models\ContactGroup;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContactCsvImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPanelsAndCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_landing_page_and_all_filament_v5_app_and_admin_pages(): void
    {
        $this->seed();

        $this->get('/')->assertOk();

        /** @var User $owner */
        $owner = User::query()->where('is_super_admin', true)->firstOrFail();
        /** @var Tenant $tenant */
        $tenant = $owner->tenants()->firstOrFail();

        $this->actingAs($owner);

        // Uji seluruh halaman utama di Panel User (/app/{tenant})
        $this->get("/app/{$tenant->slug}")->assertOk();
        $this->get("/app/{$tenant->slug}/devices")->assertOk();
        $this->get("/app/{$tenant->slug}/devices/create")->assertOk();
        $this->get("/app/{$tenant->slug}/contacts")->assertOk();
        $this->get("/app/{$tenant->slug}/contact-groups")->assertOk();
        $this->get("/app/{$tenant->slug}/messages")->assertOk();
        $this->get("/app/{$tenant->slug}/webhook-deliveries")->assertOk();
        $this->get("/app/{$tenant->slug}/send-test-message")->assertOk();
        $this->get("/app/{$tenant->slug}/api-documentation")->assertOk();
        $this->get("/app/{$tenant->slug}/integration-guide")->assertOk();

        // Uji seluruh halaman utama di Panel Super Admin (/admin)
        $this->get('/admin')->assertOk();
        $this->get('/admin/wa-nodes')->assertOk();
        $this->get('/admin/plans')->assertOk();
        $this->get('/admin/tenants')->assertOk();
    }

    public function test_non_admin_member_is_forbidden_from_admin_but_can_access_own_app_workspace(): void
    {
        $this->seed();

        $member = User::factory()->create(['is_super_admin' => false]);
        $memberTenant = $member->tenants()->firstOrFail();

        $this->actingAs($member);
        $this->get('/admin')->assertForbidden();
        $this->get("/app/{$memberTenant->slug}")->assertOk();
    }

    public function test_imports_contacts_from_csv_and_normalizes_phone_numbers(): void
    {
        $this->seed();

        /** @var Tenant $tenant */
        $tenant = Tenant::query()->firstOrFail();
        $group = ContactGroup::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Pelanggan Baru',
        ]);

        $tmpCsv = tempnam(sys_get_temp_dir(), 'contacts_csv_');
        file_put_contents($tmpCsv, implode("\n", [
            'nama,nomor,catatan',
            'Andi Saputra,0812-1111-2222,Order pertama',
            'Siti Rahma,+62 857 3333 4444,Repeat buyer',
            'Invalid Row,123,Nomor terlalu pendek',
        ]));

        try {
            $summary = app(ContactCsvImportService::class)->importFromFile($tenant, $tmpCsv, [$group->id]);
        } finally {
            @unlink($tmpCsv);
        }

        $this->assertSame(2, $summary['imported']);
        $this->assertSame(0, $summary['updated']);
        $this->assertSame(1, $summary['skipped']);

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $tenant->id,
            'name' => 'Andi Saputra',
            'phone_number' => '6281211112222',
        ]);
        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $tenant->id,
            'name' => 'Siti Rahma',
            'phone_number' => '6285733334444',
        ]);
    }
}
