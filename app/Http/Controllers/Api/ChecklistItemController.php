<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChecklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChecklistItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $items = ChecklistItem::query()
            ->when($request->filled('skema'), fn ($query) => $query->where('skema', (string) $request->input('skema')))
            ->when($request->filled('tahap'), fn ($query) => $query->where('tahap', (string) $request->input('tahap')))
            ->when($request->filled('aktif'), fn ($query) => $query->where('is_active', $request->boolean('aktif')))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $items->map(fn (ChecklistItem $item): array => $this->present($item))->values(),
            'items' => $items->map(fn (ChecklistItem $item): array => $this->present($item))->values(),
            'total' => $items->count(),
        ]);
    }

    public function show(Request $request, ChecklistItem $checklistItem): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        return response()->json(['data' => $this->present($checklistItem)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $this->normalizeInput($request);
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'skema' => ['nullable', 'string', 'max:100'],
            'tahap' => ['nullable', 'string', 'max:100'],
            'urutan' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama.required' => 'Nama item checklist wajib diisi.',
            'nama.max' => 'Nama item checklist maksimal 255 karakter.',
        ]);

        $nama = trim($validated['nama']);
        $skema = $this->normalizeScope($validated['skema'] ?? null);
        $tahap = $this->normalizeScope($validated['tahap'] ?? null);
        $this->ensureUniqueItem($nama, $skema, $tahap);

        $item = ChecklistItem::create([
            'nama' => $nama,
            'label' => $nama,
            'kode' => isset($validated['kode']) ? trim($validated['kode']) : null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'skema' => $skema,
            'tahap' => $tahap,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return response()->json([
            'message' => 'Item checklist berhasil ditambahkan.',
            'data' => $this->present($item),
        ], 201);
    }

    public function update(Request $request, ChecklistItem $checklistItem): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $this->normalizeInput($request);
        $validated = $request->validate([
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'kode' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'skema' => ['nullable', 'string', 'max:100'],
            'tahap' => ['nullable', 'string', 'max:100'],
            'urutan' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama.required' => 'Nama item checklist wajib diisi.',
            'nama.max' => 'Nama item checklist maksimal 255 karakter.',
        ]);

        $nama = array_key_exists('nama', $validated) ? trim($validated['nama']) : $checklistItem->nama;
        $skema = array_key_exists('skema', $validated)
            ? $this->normalizeScope($validated['skema'])
            : $checklistItem->skema;
        $tahap = array_key_exists('tahap', $validated)
            ? $this->normalizeScope($validated['tahap'])
            : $checklistItem->tahap;

        $this->ensureUniqueItem($nama, $skema, $tahap, $checklistItem->id);

        $checklistItem->update([
            'nama' => $nama,
            'label' => $nama,
            'kode' => array_key_exists('kode', $validated) ? ($validated['kode'] !== null ? trim($validated['kode']) : null) : $checklistItem->kode,
            'deskripsi' => array_key_exists('deskripsi', $validated) ? $validated['deskripsi'] : $checklistItem->deskripsi,
            'skema' => $skema,
            'tahap' => $tahap,
            'urutan' => array_key_exists('urutan', $validated) ? (int) $validated['urutan'] : $checklistItem->urutan,
            'is_active' => array_key_exists('is_active', $validated) ? $request->boolean('is_active') : $checklistItem->is_active,
        ]);

        return response()->json([
            'message' => 'Item checklist berhasil diperbarui.',
            'data' => $this->present($checklistItem->refresh()),
        ]);
    }

    public function destroy(Request $request, ChecklistItem $checklistItem): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $checklistItem->delete();

        return response()->json([
            'message' => 'Item checklist berhasil dihapus.',
            'success' => true,
        ]);
    }

    private function normalizeInput(Request $request): void
    {
        if (! $request->filled('nama')) {
            foreach (['label', 'nama_item', 'item', 'label_item'] as $alias) {
                if ($request->filled($alias)) {
                    $value = $request->input($alias);
                    $request->merge(['nama' => is_string($value) ? trim($value) : $value]);
                    break;
                }
            }
        } elseif (is_string($request->input('nama'))) {
            $request->merge(['nama' => trim((string) $request->input('nama'))]);
        }

        if (! $request->exists('skema') && $request->exists('skema_id')) {
            $request->merge(['skema' => $request->input('skema_id')]);
        }

        if (! $request->exists('tahap')) {
            foreach (['tahap_proposal', 'tahap_id'] as $alias) {
                if ($request->exists($alias)) {
                    $request->merge(['tahap' => $request->input($alias)]);
                    break;
                }
            }
        }

        if (! $request->exists('is_active') && $request->exists('aktif')) {
            $request->merge(['is_active' => $request->input('aktif')]);
        }
    }

    private function normalizeScope(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }

    private function ensureUniqueItem(string $nama, ?string $skema, ?string $tahap, ?int $ignoreId = null): void
    {
        $duplicate = ChecklistItem::query()
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->where(function ($query) use ($skema): void {
                $skema === null
                    ? $query->whereNull('skema')
                    : $query->where('skema', $skema);
            })
            ->where(function ($query) use ($tahap): void {
                $tahap === null
                    ? $query->whereNull('tahap')
                    : $query->where('tahap', $tahap);
            })
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama' => 'Nama item checklist sudah ada pada skema/tahap yang sama.',
                'label' => 'Nama item checklist sudah ada pada skema/tahap yang sama.',
            ]);
        }
    }

    private function present(ChecklistItem $item): array
    {
        return [
            'id' => $item->id,
            'nama' => $item->nama,
            'nama_item' => $item->nama,
            'label' => $item->label ?? $item->nama,
            'kode' => $item->kode,
            'key' => $item->kode ?? (string) $item->id,
            'deskripsi' => $item->deskripsi,
            'skema' => $item->skema,
            'tahap' => $item->tahap,
            'urutan' => (int) $item->urutan,
            'is_active' => (bool) $item->is_active,
            'aktif' => (bool) $item->is_active,
            'created_at' => $item->created_at,
            'updated_at' => $item->updated_at,
        ];
    }
}
