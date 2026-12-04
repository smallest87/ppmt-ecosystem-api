<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Asset::query()
            ->with(['custodian:id,name', 'custodian.profile:id,user_id,display_name', 'creator:id,name'])
            ->orderByDesc('recorded_at')
            ->latest();

        if ($request->filled('ownership_type')) {
            $query->where('ownership_type', $request->string('ownership_type')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('condition_status')) {
            $query->where('condition_status', $request->string('condition_status')->toString());
        }

        if ($request->filled('acquisition_source')) {
            $query->where('acquisition_source', $request->string('acquisition_source')->toString());
        }

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('asset_code', 'like', "%{$term}%")
                    ->orWhere('custodian_name', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%")
                    ->orWhere('acquisition_detail', 'like', "%{$term}%");
            });
        }

        $items = $query->get()->map(function (Asset $asset) {
            return [
                'id' => $asset->id,
                'asset_code' => $asset->asset_code,
                'name' => $asset->name,
                'ownership_type' => $asset->ownership_type,
                'ownership_label' => $asset->ownership_label,
                'category' => $asset->category,
                'category_label' => $asset->category_label,
                'quantity' => (int) $asset->quantity,
                'estimated_value' => (int) $asset->estimated_value,
                'custodian_user_id' => $asset->custodian_user_id,
                'custodian_name' => $asset->custodian_name,
                'custodian_display' => $asset->custodian_display,
                'recorded_at' => $asset->recorded_at?->format('Y-m-d'),
                'recorded_at_formatted' => $asset->recorded_at?->translatedFormat('d M Y'),
                'condition_status' => $asset->condition_status,
                'condition_label' => $asset->condition_label,
                'acquisition_source' => $asset->acquisition_source,
                'acquisition_label' => $asset->acquisition_label,
                'acquisition_detail' => $asset->acquisition_detail,
                'location' => $asset->location,
                'notes' => $asset->notes,
                'created_by' => $asset->creator?->name,
            ];
        });

        return response()->json([
            'data' => $items,
            'meta' => [
                'ownership_options' => Asset::OWNERSHIP_LABELS,
                'category_options' => Asset::CATEGORY_LABELS,
                'condition_options' => Asset::CONDITION_LABELS,
                'acquisition_options' => Asset::ACQUISITION_LABELS,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAdminAccess()) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki wewenang mencatat aset lingkungan.',
            ], 403);
        }

        $validated = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:50', Rule::unique('assets', 'asset_code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:180'],
            'ownership_type' => ['required', Rule::in(array_keys(Asset::OWNERSHIP_LABELS))],
            'category' => ['required', Rule::in(array_keys(Asset::CATEGORY_LABELS))],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'estimated_value' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'custodian_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'custodian_name' => ['nullable', 'string', 'max:150'],
            'recorded_at' => ['required', 'date'],
            'condition_status' => ['required', Rule::in(array_keys(Asset::CONDITION_LABELS))],
            'acquisition_source' => ['required', Rule::in(array_keys(Asset::ACQUISITION_LABELS))],
            'acquisition_detail' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $asset = Asset::create([
            'asset_code' => ! empty($validated['asset_code']) ? trim($validated['asset_code']) : null,
            'name' => trim($validated['name']),
            'ownership_type' => $validated['ownership_type'],
            'category' => $validated['category'],
            'quantity' => (int) ($validated['quantity'] ?? 1),
            'estimated_value' => (int) ($validated['estimated_value'] ?? 0),
            'custodian_user_id' => $validated['custodian_user_id'] ?? null,
            'custodian_name' => ! empty($validated['custodian_name']) ? trim($validated['custodian_name']) : null,
            'recorded_at' => $validated['recorded_at'],
            'condition_status' => $validated['condition_status'],
            'acquisition_source' => $validated['acquisition_source'],
            'acquisition_detail' => ! empty($validated['acquisition_detail']) ? trim($validated['acquisition_detail']) : null,
            'location' => ! empty($validated['location']) ? trim($validated['location']) : null,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'created_by_user_id' => $actor->id,
        ]);

        return response()->json([
            'message' => 'Data aset berhasil dicatat.',
            'data' => $asset->fresh(['custodian.profile', 'creator']),
        ], 201);
    }

    public function update(Request $request, Asset $asset): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAdminAccess()) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki wewenang mengubah data aset.',
            ], 403);
        }

        $validated = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:50', Rule::unique('assets', 'asset_code')->ignore($asset->id)->whereNull('deleted_at')],
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'ownership_type' => ['sometimes', 'required', Rule::in(array_keys(Asset::OWNERSHIP_LABELS))],
            'category' => ['sometimes', 'required', Rule::in(array_keys(Asset::CATEGORY_LABELS))],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'estimated_value' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'custodian_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'custodian_name' => ['nullable', 'string', 'max:150'],
            'recorded_at' => ['sometimes', 'required', 'date'],
            'condition_status' => ['sometimes', 'required', Rule::in(array_keys(Asset::CONDITION_LABELS))],
            'acquisition_source' => ['sometimes', 'required', Rule::in(array_keys(Asset::ACQUISITION_LABELS))],
            'acquisition_detail' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        foreach (['asset_code', 'name', 'custodian_name', 'acquisition_detail', 'location', 'notes'] as $field) {
            if (array_key_exists($field, $validated) && is_string($validated[$field])) {
                $trimmed = trim($validated[$field]);
                $validated[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        $asset->update($validated);

        return response()->json([
            'message' => 'Data aset berhasil diperbarui.',
            'data' => $asset->fresh(['custodian.profile', 'creator']),
        ]);
    }

    public function destroy(Request $request, Asset $asset): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAdminAccess()) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki wewenang menghapus data aset.',
            ], 403);
        }

        $asset->delete();

        return response()->json([
            'message' => 'Data aset telah dihapus.',
        ]);
    }
}