<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChecklistItem;
use App\Models\ChecklistVerification;
use App\Models\Proposal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProposalChecklistController extends Controller
{
    public function show(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewChecklist', $proposal), 403);

        return response()->json($this->present($proposal, $request));
    }

    public function update(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('verifyChecklist', $proposal), 403);

        $entries = $this->parseEntries($request);
        if ($entries === []) {
            throw ValidationException::withMessages([
                'status' => 'Status checklist wajib diisi.',
                'checklist_items' => 'Status checklist wajib diisi.',
            ]);
        }

        $messages = [];
        $updates = [];

        foreach ($entries as $index => $entry) {
            $item = $this->resolveItem($entry['item']);
            if ($item === null) {
                $messages["items.$index.checklist_item_id"] = 'Item checklist tidak ditemukan.';
                continue;
            }

            $status = $this->normalizeStatus($entry['status']);
            if ($status === null) {
                $messages["items.$index.status"] = 'Status checklist harus sesuai, tidak_sesuai, atau belum_diperiksa.';
                if (count($entries) === 1) {
                    $messages['status'] = 'Status checklist harus sesuai, tidak_sesuai, atau belum_diperiksa.';
                }
                continue;
            }

            if ($entry['catatan'] !== null && ! is_string($entry['catatan'])) {
                $messages["items.$index.catatan"] = 'Catatan checklist harus berupa teks.';
                continue;
            }

            if (is_string($entry['catatan']) && mb_strlen($entry['catatan']) > 5000) {
                $messages["items.$index.catatan"] = 'Catatan checklist maksimal 5000 karakter.';
                continue;
            }

            $updates[$item->id] = [
                'status' => $status,
                'catatan' => $entry['catatan'],
            ];
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        DB::transaction(function () use ($proposal, $request, $updates): void {
            foreach ($updates as $itemId => $data) {
                ChecklistVerification::query()->updateOrCreate(
                    [
                        'proposal_id' => $proposal->id,
                        'checklist_item_id' => $itemId,
                    ],
                    [
                        'status' => $data['status'],
                        'catatan' => $data['catatan'],
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                    ]
                );
            }
        });

        return response()->json(array_merge(
            ['message' => 'Status checklist berhasil disimpan.'],
            $this->present($proposal->refresh(), $request)
        ));
    }

    public function updateItem(Request $request, Proposal $proposal, ChecklistItem $checklistItem): JsonResponse
    {
        if (! $request->has('checklist_item_id') && ! $request->has('item_id')) {
            $request->merge(['checklist_item_id' => $checklistItem->id]);
        }

        return $this->update($request, $proposal);
    }

    private function parseEntries(Request $request): array
    {
        $entries = [];

        if ($request->has('items') && is_array($request->input('items'))) {
            $itemsInput = $request->input('items');
            if (array_key_exists('status', $itemsInput) || array_key_exists('hasil', $itemsInput)) {
                $entries[] = [
                    'item' => $itemsInput['checklist_item_id'] ?? $itemsInput['item_id'] ?? $itemsInput['id'] ?? null,
                    'status' => $itemsInput['status'] ?? $itemsInput['hasil'] ?? null,
                    'catatan' => $itemsInput['catatan'] ?? $itemsInput['catatan_opsional'] ?? $itemsInput['keterangan'] ?? null,
                ];

                return $entries;
            }

            foreach ($itemsInput as $index => $value) {
                if (! is_array($value)) {
                    $isItemIdKey = is_numeric($index) && (int) $index > 0 && is_string($value);
                    $entries[] = [
                        'item' => $isItemIdKey ? $index : $value,
                        'status' => $isItemIdKey ? $value : null,
                        'catatan' => null,
                    ];
                    continue;
                }

                $entries[] = [
                    'item' => $value['checklist_item_id'] ?? $value['item_id'] ?? $value['id'] ?? $value['kode'] ?? $index,
                    'status' => $value['status'] ?? $value['hasil'] ?? null,
                    'catatan' => $value['catatan'] ?? $value['catatan_opsional'] ?? $value['keterangan'] ?? $value['note'] ?? null,
                ];
            }

            return $entries;
        }

        $map = $request->input('checklist_items', $request->input('hasil'));
        if (is_array($map)) {
            foreach ($map as $key => $value) {
                if (is_array($value)) {
                    $entries[] = [
                        'item' => $value['checklist_item_id'] ?? $value['item_id'] ?? $value['id'] ?? $key,
                        'status' => $value['status'] ?? $value['hasil'] ?? null,
                        'catatan' => $value['catatan'] ?? $value['catatan_opsional'] ?? $value['keterangan'] ?? $value['note'] ?? null,
                    ];
                } else {
                    $entries[] = [
                        'item' => $key,
                        'status' => $value,
                        'catatan' => null,
                    ];
                }
            }

            return $entries;
        }

        $singleId = $request->input('checklist_item_id', $request->input('item_id'));
        if ($singleId !== null) {
            $entries[] = [
                'item' => $singleId,
                'status' => $request->input('status', $request->input('hasil')),
                'catatan' => $request->input('catatan', $request->input('catatan_opsional', $request->input('keterangan'))),
            ];
        }

        return $entries;
    }

    private function resolveItem(mixed $value): ?ChecklistItem
    {
        if ($value instanceof ChecklistItem) {
            return $value;
        }

        if (is_numeric($value)) {
            return ChecklistItem::find((int) $value);
        }

        if (is_string($value) && trim($value) !== '') {
            $value = trim($value);

            $item = ChecklistItem::query()
                ->where(function ($query) use ($value): void {
                    $query->where('kode', $value)
                        ->orWhereRaw('LOWER(nama) = ?', [mb_strtolower($value)])
                        ->orWhereRaw('LOWER(label) = ?', [mb_strtolower($value)]);
                })
                ->first();

            if ($item !== null) {
                return $item;
            }

            $normalized = str_replace('-', '_', \Illuminate\Support\Str::slug($value));

            return ChecklistItem::query()->get()->first(function (ChecklistItem $item) use ($normalized): bool {
                return str_replace('-', '_', \Illuminate\Support\Str::slug((string) $item->nama)) === $normalized;
            });
        }

        return null;
    }

    private function normalizeStatus(mixed $status): ?string
    {
        if (! is_string($status)) {
            return null;
        }

        $normalized = strtolower(trim($status));
        $normalized = preg_replace('/[\s-]+/', '_', $normalized);

        return match ($normalized) {
            'sesuai' => ChecklistVerification::STATUS_SESUAI,
            'tidak_sesuai' => ChecklistVerification::STATUS_TIDAK_SESUAI,
            'belum_diperiksa', 'belum' => ChecklistVerification::STATUS_BELUM_DIPERIKSA,
            default => null,
        };
    }

    private function present(Proposal $proposal, Request $request): array
    {
        $items = ChecklistItem::query()
            ->where('is_active', true)
            ->when($request->filled('skema'), fn ($query) => $query->where('skema', (string) $request->input('skema')))
            ->when($request->filled('tahap'), fn ($query) => $query->where('tahap', (string) $request->input('tahap')))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $verifications = $proposal->checklistVerifications()
            ->get()
            ->keyBy('checklist_item_id');

        $checklist = $items->map(function (ChecklistItem $item) use ($verifications): array {
            $verification = $verifications->get($item->id);
            $status = $verification?->status ?? ChecklistVerification::STATUS_BELUM_DIPERIKSA;

            return [
                'id' => $item->id,
                'checklist_item_id' => $item->id,
                'item_id' => $item->id,
                'kode' => $item->kode,
                'key' => $item->kode ?? (string) $item->id,
                'nama' => $item->nama,
                'label' => $item->label ?? $item->nama,
                'skema' => $item->skema,
                'tahap' => $item->tahap,
                'status' => $status,
                'hasil' => $status,
                'catatan' => $verification?->catatan,
                'catatan_opsional' => $verification?->catatan,
                'verified_by' => $verification?->verified_by,
                'verified_at' => $verification?->verified_at,
            ];
        })->values();

        $counts = [
            'total' => $checklist->count(),
            'sesuai' => $checklist->where('status', ChecklistVerification::STATUS_SESUAI)->count(),
            'tidak_sesuai' => $checklist->where('status', ChecklistVerification::STATUS_TIDAK_SESUAI)->count(),
            'belum_diperiksa' => $checklist->where('status', ChecklistVerification::STATUS_BELUM_DIPERIKSA)->count(),
        ];

        $verifiedCount = $counts['sesuai'] + $counts['tidak_sesuai'];
        if ($checklist->isEmpty() || $verifiedCount === 0) {
            $overall = ChecklistVerification::STATUS_BELUM_DIPERIKSA;
        } elseif ($counts['belum_diperiksa'] > 0) {
            $overall = 'sebagian';
        } elseif ($counts['tidak_sesuai'] > 0) {
            $overall = ChecklistVerification::STATUS_TIDAK_SESUAI;
        } else {
            $overall = ChecklistVerification::STATUS_SESUAI;
        }

        $proposal->loadMissing(['identitas', 'user:id,name']);

        return [
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'pengusul' => $proposal->user?->name,
            ],
            'checklist' => $checklist,
            'items' => $checklist,
            'data' => $checklist,
            'status' => $overall,
            'hasil' => $overall,
            'ringkasan' => $counts,
            'nilai_akhir' => $proposal->nilai_akhir,
        ];
    }
}
