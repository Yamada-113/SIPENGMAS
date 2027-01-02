<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Exports\RekapProposalExport;
use App\Support\ProposalRecapFilters;
use Illuminate\Support\Facades\Gate;
use App\Services\NotificationFlowService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminRekapitulasiProposalController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewProposalRecap', Proposal::class);
        $filters = ProposalRecapFilters::validate($request, 10);

        $startYear = 2019;
        $currentYear = date('Y');
        $years = range($currentYear + 1, $startYear);
        $selectedYear = $filters['acuan_year'] ?? $filters['year'] ?? $currentYear;
        $perPage = $filters['per_page'];
        $search = $request->input('search');
        $query = Proposal::with(['user', 'identitas', 'biaya', 'verificationChecklist'])
            ->where('tahun_pelaksanaan', $selectedYear)
            ->when($filters['dosen_id'], fn ($q, $dosenId) => $q->where('user_id', $dosenId));
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        // Tanpa memilih kolom, pakai urutan awal.
        $sort = fn ($q) => $request->filled('sort_by')
            ? ProposalRecapFilters::applySort($q, $filters['sort_column'], $filters['sort_direction'])
            : $q->latest();

        $data = [
            'proses' => (clone $query)->where('status_progress', '<', 4)
                ->where('status_progress', '!=', 99)
                ->tap($sort)
                ->paginate($perPage, ['*'], 'page_p')
                ->withQueryString(),
            'didanai'  => (clone $query)->where('status_progress', 4)
                ->tap($sort)
                ->paginate($perPage, ['*'], 'page_d')
                ->withQueryString(),
            'ditolak'  => (clone $query)->where('status_progress', 99)
                ->tap($sort)
                ->paginate($perPage, ['*'], 'page_t')
                ->withQueryString(),
        ];
        return view('admin.admin_rekapitulasi_proposal', compact('data', 'years', 'selectedYear', 'filters'));
    }

    public function detail($id)
    {
        $detailProposal = Proposal::with([
            'identitas',
            'biaya',
            'atribut',
            'user',
            'anggotaDosen',
            'anggotaMahasiswa'
        ])->findOrFail($id);
        $ketua = (object) [
            'nama'  => $detailProposal->user->name ?? '-',
            'peran' => 'Ketua Pengusul',
            'tipe'  => 'Ketua'
        ];
        $anggota = collect([$ketua])
            ->merge($detailProposal->anggotaDosen)
            ->merge($detailProposal->anggotaMahasiswa);
        $lampiran = ProposalLampiran::where('proposal_id', $id)->get();
        return view('admin.admin_detail_proposal', compact('detailProposal', 'anggota', 'lampiran'));
    }

    public function updateKeputusan(Request $request, $id)
    {
        $validated = $request->validate([
            'status_keputusan' => ['required', Rule::in(['Didanai', 'Direvisi', 'Ditolak'])],
            'dana_disetujui' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf(fn () => $request->input('status_keputusan') === 'Didanai'),
            ],
            'masukan_reviewer' => ['nullable', 'string', 'max:5000'],
            'catatan_keputusan' => ['nullable', 'string', 'max:5000', 'required_without:masukan_reviewer'],
        ], [
            'status_keputusan.required' => 'Pilih status seleksi proposal.',
            'status_keputusan.in' => 'Status seleksi harus Didanai, Direvisi, atau Ditolak.',
            'dana_disetujui.required' => 'Jumlah dana yang disetujui wajib diisi jika status seleksi Didanai.',
            'dana_disetujui.numeric' => 'Jumlah dana yang disetujui harus berupa angka.',
            'dana_disetujui.min' => 'Jumlah dana yang disetujui tidak boleh negatif.',
            'masukan_reviewer.string' => 'Masukan reviewer harus berupa teks.',
            'masukan_reviewer.max' => 'Masukan reviewer maksimal 5000 karakter.',
            'catatan_keputusan.required' => 'Catatan penetapan wajib diisi.',
            'catatan_keputusan.required_without' => 'Catatan penetapan wajib diisi.',
            'catatan_keputusan.string' => 'Catatan penetapan harus berupa teks.',
            'catatan_keputusan.max' => 'Catatan penetapan maksimal 5000 karakter.',
        ]);

        $statusKeputusan = $validated['status_keputusan'];
        $masukanReviewer = $validated['masukan_reviewer'] ?? $validated['catatan_keputusan'] ?? null;
        $catatanKeputusan = $validated['catatan_keputusan'] ?? $masukanReviewer;

        $proposal = DB::transaction(function () use ($request, $id, $validated, $statusKeputusan, $masukanReviewer, $catatanKeputusan): Proposal {
            $proposal = Proposal::query()->lockForUpdate()->findOrFail($id);
            $verification = $proposal->verificationChecklist()->lockForUpdate()->first();

            if ($verification?->hasil !== 'lulus') {
                throw ValidationException::withMessages([
                    'status_keputusan' => 'Proposal harus lulus pemeriksaan administrasi sebelum keputusan akhir ditetapkan.',
                ]);
            }

            if ($proposal->status_keputusan !== null) {
                throw ValidationException::withMessages([
                    'status_keputusan' => 'Keputusan akhir proposal sudah ditetapkan.',
                ]);
            }

            if ($statusKeputusan === 'Didanai') {
                $jalur = trim($proposal->skala_pelaksanaan);
                if (! in_array($jalur, ['Prodi', 'Pusat'], true)) {
                    throw ValidationException::withMessages([
                        'status_keputusan' => 'Jalur kegiatan proposal tidak valid untuk antrean pengesahan.',
                    ]);
                }

                $pengesahan = $proposal->pengesahan()->lockForUpdate()->first();
                if (! $pengesahan) {
                    throw ValidationException::withMessages([
                        'status_keputusan' => 'Data pengesahan proposal belum tersedia.',
                    ]);
                }

                $pengesahRole = 'Wakil Dekan 3';

                $pengesahan->update([
                    'status_pengesahan' => 'menunggu_pengesahan',
                    'pengesah_role' => $pengesahRole,
                    'jalur_pengesahan' => $jalur,
                    'dialihkan_pada' => now(),
                ]);
            } else {
                $proposal->pengesahan()->lockForUpdate()->first()?->update([
                    'status_pengesahan' => $statusKeputusan === 'Ditolak' ? 'tidak_didanai' : 'revisi',
                    'pengesah_role' => null,
                    'jalur_pengesahan' => null,
                    'dialihkan_pada' => null,
                ]);
            }

            $statusProgress = match ($statusKeputusan) {
                'Didanai' => 4,
                'Direvisi' => 1,
                default => 99,
            };

            $proposal->update([
                'status_progress' => $statusProgress,
                'status_keputusan' => $statusKeputusan,
                'dana_disetujui' => $validated['dana_disetujui'] ?? null,
                'masukan_reviewer' => $masukanReviewer,
                'catatan_keputusan' => $catatanKeputusan,
                'keputusan_oleh' => $request->user()->id,
                'keputusan_pada' => now(),
            ]);

            NotificationFlowService::finalDecision($proposal);

            return $proposal;
        });

        return redirect()->back()->with('success', 'Keputusan akhir proposal berhasil disimpan.');
    }

    public function exportExcel(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $status = $request->input('status', 'proses');
        $fileName = 'Rekapitulasi_Proposal_' . ucfirst($status) . '_' . $year . '.xlsx';
        return Excel::download(new RekapProposalExport($year, $status), $fileName);
    }
}
