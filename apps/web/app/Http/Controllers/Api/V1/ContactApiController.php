<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Device;
use App\Models\Tenant;
use App\Services\PhonebookSyncService;
use App\Services\PhoneNormalizer;
use App\Services\QuotaGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ContactApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $query = Contact::query()
            ->with('groups:id,name')
            ->where('tenant_id', $tenant->id)
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = (string) $request->query('search');
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate(min(100, max(1, (int) $request->query('per_page', 50))));

        return response()->json([
            'success' => true,
            'data' => collect($paginator->items())->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone_number' => $c->phone_number,
                'is_wa_registered' => $c->is_wa_registered,
                'groups' => $c->groups->pluck('name')->values(),
                'custom_attributes' => $c->custom_attributes,
                'notes' => $c->notes,
            ])->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request, QuotaGuardService $quotaGuard, PhonebookSyncService $syncService): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        /** @var Device|null $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30'],
            'groups' => ['nullable', 'array', 'max:20'],
            'groups.*' => ['required', 'string', 'max:80'],
            'custom_attributes' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $normalized = PhoneNormalizer::normalize($validated['phone_number']);
        if ($normalized === null) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_PHONE_NUMBER',
                    'message' => 'Nomor telepon tidak valid.',
                ],
            ], 422);
        }

        $existing = Contact::query()
            ->where('tenant_id', $tenant->id)
            ->where('phone_number', $normalized)
            ->first();

        if (! $existing) {
            try {
                $quotaGuard->ensureCanCreateContact($tenant, 1);
            } catch (QuotaExceededException $e) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'CONTACT_LIMIT_REACHED',
                        'message' => $e->getMessage(),
                    ],
                ], 429);
            }
        }

        $contact = Contact::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'phone_number' => $normalized,
            ],
            [
                'name' => $validated['name'],
                'custom_attributes' => $validated['custom_attributes'] ?? ($existing?->custom_attributes),
                'notes' => $validated['notes'] ?? ($existing?->notes),
            ],
        );

        if (! empty($validated['groups'])) {
            $groupIds = [];
            foreach ($validated['groups'] as $groupName) {
                $grp = ContactGroup::query()->firstOrCreate([
                    'tenant_id' => $tenant->id,
                    'name' => trim($groupName),
                ]);
                $groupIds[] = $grp->id;
            }
            $contact->groups()->syncWithoutDetaching($groupIds);
        }

        $sync = $syncService->pushContactToEngine($contact, $device);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $contact->id,
                'name' => $contact->name,
                'phone_number' => $contact->phone_number,
                'engine_synced' => $sync['engine_synced'],
            ],
        ], $existing ? 200 : 201);
    }

    public function sync(Request $request, PhonebookSyncService $syncService): JsonResponse
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('device');
        if (! $device) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DEVICE_NOT_FOUND',
                    'message' => 'Perangkat tidak ditemukan.',
                ],
            ], 404);
        }

        $savedOnly = $request->boolean('saved_only', true);

        try {
            $summary = $syncService->syncFromDevice($device, $savedOnly);

            return response()->json([
                'success' => true,
                'data' => $summary,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PHONEBOOK_SYNC_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }
    }
}
