<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KriteriaPenilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KriteriaPenilaianController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $query = KriteriaPenilaian::query()->orderBy('id');
        if ($request->filled('aktif')) {
            $query->where('is_active', $request->boolean('aktif'));
        }

        $kriterias = $query->get();

        return response()->json([
            'data' => $kriterias->map(fn (KriteriaPenilaian $kriteria): array => $this->present($kriteria))->values(),
            'kriteria' => $kriterias->map(fn (KriteriaPenilaian $kriteria): array => $this->present($kriteria))->values(),
            'total_bobot' => (float) $kriterias->where('is_active', true)->sum('bobot'),
            'total' => $kriterias->count(),
        ]);
    }

    public function show(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        return response()->json(['data' => $this->present($kriteriaPenilaian)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $this->normalizeInput($request);
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('kriteria_penilaians', 'nama')],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'bobot' => ['required', 'numeric', 'gt:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama.required' => 'Nama kriteria wajib diisi.',
            'nama.unique' => 'Nama kriteria sudah ada.',
            'bobot.required' => 'Bobot penilaian wajib diisi.',
            'bobot.numeric' => 'Bobot penilaian harus berupa angka.',
            'bobot.gt' => 'Bobot penilaian harus berupa angka positif.',
            'bobot.max' => 'Bobot penilaian tidak boleh melebihi 100%.',
        ]);

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;
        $this->ensureTotalBobotValid((float) $validated['bobot'], $isActive);

        $kriteria = KriteriaPenilaian::create([
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'bobot' => (float) $validated['bobot'],
            'is_active' => $isActive,
        ]);

        return response()->json([
            'message' => 'Kriteria penilaian berhasil ditambahkan.',
            'data' => $this->present($kriteria),
        ], 201);
    }

    public function update(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $this->normalizeInput($request);
        $validated = $request->validate([
            'nama' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('kriteria_penilaians', 'nama')->ignore($kriteriaPenilaian->id),
            ],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'bobot' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama.required' => 'Nama kriteria wajib diisi.',
            'nama.unique' => 'Nama kriteria sudah ada.',
            'bobot.required' => 'Bobot penilaian wajib diisi.',
            'bobot.numeric' => 'Bobot penilaian harus berupa angka.',
            'bobot.gt' => 'Bobot penilaian harus berupa angka positif.',
            'bobot.max' => 'Bobot penilaian tidak boleh melebihi 100%.',
        ]);

        $bobot = array_key_exists('bobot', $validated)
            ? (float) $validated['bobot']
            : (float) $kriteriaPenilaian->bobot;
        $isActive = array_key_exists('is_active', $validated)
            ? $request->boolean('is_active')
            : (bool) $kriteriaPenilaian->is_active;

        $this->ensureTotalBobotValid($bobot, $isActive, $kriteriaPenilaian->id);

        $kriteriaPenilaian->update([
            'nama' => array_key_exists('nama', $validated) ? trim($validated['nama']) : $kriteriaPenilaian->nama,
            'deskripsi' => array_key_exists('deskripsi', $validated) ? $validated['deskripsi'] : $kriteriaPenilaian->deskripsi,
            'bobot' => $bobot,
            'is_active' => $isActive,
        ]);

        return response()->json([
            'message' => 'Kriteria penilaian berhasil diperbarui.',
            'data' => $this->present($kriteriaPenilaian->refresh()),
        ]);
    }

    public function destroy(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $kriteriaPenilaian->delete();

        return response()->json([
            'message' => 'Kriteria penilaian berhasil dihapus.',
            'success' => true,
        ]);
    }

    public function updateBobot(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'Admin', 403);

        $raw = $request->input(
            'items',
            $request->input('kriteria', $request->input('data', $request->input('bobot', $request->input('weights', $request->all()))))
        );
        $entries = [];

        if (is_array($raw)) {
            foreach ($raw as $key => $value) {
                if (is_array($value)) {
                    $id = $value['id'] ?? $value['kriteria_penilaian_id'] ?? $value['kriteria_id'] ?? (is_numeric($key) ? $key : null);
                    $bobot = $value['bobot'] ?? $value['weight'] ?? null;
                } else {
                    $id = is_numeric($key) ? $key : null;
                    $bobot = $value;
                }

                if ($id === null) {
                    continue;
                }

                $entries[] = ['id' => $id, 'bobot' => $bobot];
            }
        }

        if ($entries === []) {
            throw ValidationException::withMessages([
                'bobot' => 'Data bobot penilaian wajib diisi.',
            ]);
        }

        $messages = [];
        $totalAktif = 0.0;
        $updates = [];

        foreach ($entries as $index => $entry) {
            $kriteria = KriteriaPenilaian::find($entry['id']);
            if ($kriteria === null) {
                $messages["items.$index.id"] = 'Kriteria penilaian tidak ditemukan.';
                continue;
            }

            if (! is_numeric($entry['bobot']) || (float) $entry['bobot'] <= 0 || (float) $entry['bobot'] > 100) {
                $messages["items.$index.bobot"] = 'Bobot penilaian harus berupa angka positif dan tidak melebihi 100%.';
                continue;
            }

            if ($kriteria->is_active) {
                $totalAktif += (float) $entry['bobot'];
            }
            $updates[$kriteria->id] = (float) $entry['bobot'];
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        $aktifLain = (float) KriteriaPenilaian::query()
            ->where('is_active', true)
            ->whereNotIn('id', array_keys($updates))
            ->sum('bobot');

        if ($aktifLain + $totalAktif > 100.00001) {
            throw ValidationException::withMessages([
                'bobot' => 'Total keseluruhan bobot kriteria aktif tidak boleh melebihi 100%.',
            ]);
        }

        DB::transaction(function () use ($updates): void {
            foreach ($updates as $id => $bobot) {
                KriteriaPenilaian::whereKey($id)->update(['bobot' => $bobot]);
            }
        });

        $kriterias = KriteriaPenilaian::orderBy('id')->get();

        return response()->json([
            'message' => 'Bobot penilaian berhasil diperbarui.',
            'data' => $kriterias->map(fn (KriteriaPenilaian $kriteria): array => $this->present($kriteria))->values(),
            'total_bobot' => (float) $kriterias->where('is_active', true)->sum('bobot'),
        ]);
    }

    private function normalizeInput(Request $request): void
    {
        if (! $request->filled('nama')) {
            $alias = $request->input('nama_kriteria', $request->input('kriteria', $request->input('label')));
            if ($alias !== null) {
                $request->merge(['nama' => is_string($alias) ? trim($alias) : $alias]);
            }
        } elseif (is_string($request->input('nama'))) {
            $request->merge(['nama' => trim((string) $request->input('nama'))]);
        }

        if (! $request->exists('bobot')) {
            foreach (['persentase', 'weight', 'nilai_bobot'] as $alias) {
                if ($request->exists($alias)) {
                    $request->merge(['bobot' => $request->input($alias)]);
                    break;
                }
            }
        }

        if (! $request->exists('is_active') && $request->exists('aktif')) {
            $request->merge(['is_active' => $request->input('aktif')]);
        }
    }

    private function ensureTotalBobotValid(float $bobot, bool $isActive, ?int $ignoreId = null): void
    {
        if (! $isActive) {
            return;
        }

        $totalLain = (float) KriteriaPenilaian::query()
            ->where('is_active', true)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->sum('bobot');

        if ($totalLain + $bobot > 100.00001) {
            throw ValidationException::withMessages([
                'bobot' => 'Total keseluruhan bobot kriteria aktif tidak boleh melebihi 100%.',
            ]);
        }
    }

    private function present(KriteriaPenilaian $kriteria): array
    {
        return [
            'id' => $kriteria->id,
            'nama' => $kriteria->nama,
            'nama_kriteria' => $kriteria->nama,
            'label' => $kriteria->nama,
            'deskripsi' => $kriteria->deskripsi,
            'bobot' => $kriteria->bobot,
            'persentase' => $kriteria->bobot,
            'is_active' => (bool) $kriteria->is_active,
            'aktif' => (bool) $kriteria->is_active,
            'created_at' => $kriteria->created_at,
            'updated_at' => $kriteria->updated_at,
        ];
    }
}
