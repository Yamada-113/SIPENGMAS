<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KriteriaPenilaian;
use App\Models\Proposal;
use App\Models\ProposalPenilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProposalPenilaianController extends Controller
{
    public function show(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewScoring', $proposal), 403);

        $proposal->load(['penilaians', 'identitas', 'user:id,name']);

        return response()->json($this->present($proposal));
    }

    public function update(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('manageScoring', $proposal), 403);

        $entries = $this->parseEntries($request);
        if ($entries === []) {
            throw ValidationException::withMessages([
                'nilai' => 'Data nilai kriteria wajib diisi.',
            ]);
        }

        $messages = [];
        $updates = [];

        foreach ($entries as $index => $entry) {
            $kriteria = $this->resolveKriteria($entry['kriteria']);
            if ($kriteria === null) {
                $messages["items.$index.kriteria_penilaian_id"] = 'Kriteria penilaian tidak ditemukan.';
                continue;
            }

            $nilai = $entry['nilai'];
            if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
                $messages["items.$index.nilai"] = 'Nilai kriteria harus berupa angka.';
                continue;
            }

            $nilai = (float) $nilai;
            if ($nilai < 0 || $nilai > 100) {
                $messages["items.$index.nilai"] = 'Nilai kriteria harus di antara 0 sampai 100.';
                continue;
            }

            $updates[$kriteria->id] = [
                'nilai' => $nilai,
                'catatan' => $entry['catatan'],
            ];
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        DB::transaction(function () use ($proposal, $request, $updates): void {
            foreach ($updates as $kriteriaId => $data) {
                ProposalPenilaian::query()->updateOrCreate(
                    [
                        'proposal_id' => $proposal->id,
                        'kriteria_penilaian_id' => $kriteriaId,
                    ],
                    [
                        'nilai' => $data['nilai'],
                        'catatan' => $data['catatan'],
                        'dinilai_oleh' => $request->user()->id,
                    ]
                );
            }
        });

        $proposal->load(['penilaians', 'identitas', 'user:id,name']);

        return response()->json(array_merge(
            ['message' => 'Nilai proposal berhasil disimpan.'],
            $this->present($proposal)
        ));
    }

    public function nilaiAkhir(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewScoring', $proposal), 403);

        $proposal->load(['penilaians']);

        return response()->json([
            'proposal_id' => $proposal->id,
            'nilai_akhir' => $proposal->nilai_akhir,
            'total_skor' => $proposal->total_skor,
            'status' => $proposal->status_penilaian,
            'status_penilaian' => $proposal->status_penilaian,
        ]);
    }

    private function parseEntries(Request $request): array
    {
        $entries = [];
        $singleId = $request->input('kriteria_penilaian_id', $request->input('kriteria_id'));

        if ($singleId !== null) {
            $entries[] = [
                'kriteria' => $singleId,
                'nilai' => $request->input('nilai', $request->input('score')),
                'catatan' => $request->input('catatan'),
            ];

            return $entries;
        }

        if ($request->has('nilai') && is_array($request->input('nilai'))) {
            foreach ($request->input('nilai') as $key => $value) {
                if (is_array($value)) {
                    $entries[] = [
                        'kriteria' => $value['kriteria_penilaian_id'] ?? $value['kriteria_id'] ?? $value['id'] ?? $key,
                        'nilai' => $value['nilai'] ?? $value['score'] ?? null,
                        'catatan' => $value['catatan'] ?? null,
                    ];
                } else {
                    $entries[] = [
                        'kriteria' => $key,
                        'nilai' => $value,
                        'catatan' => null,
                    ];
                }
            }

            return $entries;
        }

        $list = $request->input('items', $request->input('penilaians', $request->input('kriteria', $request->input('data'))));
        if (is_array($list)) {
            foreach ($list as $key => $value) {
                if (is_array($value)) {
                    $entries[] = [
                        'kriteria' => $value['kriteria_penilaian_id'] ?? $value['kriteria_id'] ?? $value['id'] ?? $key,
                        'nilai' => $value['nilai'] ?? $value['score'] ?? null,
                        'catatan' => $value['catatan'] ?? null,
                    ];
                } else {
                    $entries[] = [
                        'kriteria' => $key,
                        'nilai' => $value,
                        'catatan' => null,
                    ];
                }
            }
        }

        return $entries;
    }

    private function resolveKriteria(mixed $value): ?KriteriaPenilaian
    {
        if ($value instanceof KriteriaPenilaian) {
            return $value;
        }

        if (is_numeric($value)) {
            return KriteriaPenilaian::find((int) $value);
        }

        if (is_string($value) && trim($value) !== '') {
            return KriteriaPenilaian::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower(trim($value))])
                ->first();
        }

        return null;
    }

    private function present(Proposal $proposal): array
    {
        $kriterias = KriteriaPenilaian::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $penilaians = $proposal->penilaians->keyBy('kriteria_penilaian_id');
        $totalBobot = (float) $kriterias->sum('bobot');

        $items = $kriterias->map(function (KriteriaPenilaian $kriteria) use ($penilaians, $totalBobot): array {
            $penilaian = $penilaians->get($kriteria->id);
            $nilai = $penilaian?->nilai;
            $kontribusi = ($nilai !== null && $totalBobot > 0)
                ? round((float) $nilai * (float) $kriteria->bobot / $totalBobot, 2)
                : 0;

            return [
                'kriteria_penilaian_id' => $kriteria->id,
                'kriteria_id' => $kriteria->id,
                'id' => $kriteria->id,
                'nama' => $kriteria->nama,
                'nama_kriteria' => $kriteria->nama,
                'bobot' => $kriteria->bobot,
                'nilai' => $nilai,
                'skor' => $nilai,
                'kontribusi' => $kontribusi,
                'catatan' => $penilaian?->catatan,
            ];
        })->values();

        $nilaiAkhir = $proposal->nilai_akhir;
        $status = $proposal->status_penilaian;

        return [
            'proposal_id' => $proposal->id,
            'nilai_akhir' => $nilaiAkhir,
            'total_skor' => $nilaiAkhir,
            'status' => $status,
            'status_penilaian' => $status,
            'total_bobot' => $totalBobot,
            'kriteria' => $items,
            'items' => $items,
            'data' => [
                'proposal_id' => $proposal->id,
                'nilai_akhir' => $nilaiAkhir,
                'total_skor' => $nilaiAkhir,
                'status' => $status,
                'status_penilaian' => $status,
                'total_bobot' => $totalBobot,
                'kriteria' => $items,
            ],
        ];
    }
}
