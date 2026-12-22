<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Exports\RekapProposalExport;
use App\Services\NotificationFlowService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminRekapitulasiProposalController extends Controller
{
    public function index(Request $request)
    {
        $startYear = 2019;
        $currentYear = date('Y');
        $years = range($currentYear + 1, $startYear);
        $selectedYear = $request->input('year', $currentYear);
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');
        $query = Proposal::with(['user', 'identitas', 'biaya', 'verificationChecklist'])
            ->where('tahun_pelaksanaan', $selectedYear);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        $data = [
            'proses' => (clone $query)->where('status_progress', '<', 4)
                ->where('status_progress', '!=', 99)
                ->latest()
                ->paginate($perPage, ['*'], 'page_p')
                ->withQueryString(),
            'didanai'  => (clone $query)->where('status_progress', 4)
                ->latest()
                ->paginate($perPage, ['*'], 'page_d')
                ->withQueryString(),
            'ditolak'  => (clone $query)->where('status_progress', 99)
                ->latest()
                ->paginate($perPage, ['*'], 'page_t')
                ->withQueryString(),
        ];
        return view('admin.admin_rekapitulasi_proposal', compact('data', 'years', 'selectedYear'));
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
            'status_keputusan' => ['required', 'in:Didanai,Tidak Didanai'],
            'catatan_keputusan' => ['required', 'string', 'max:5000'],
        ], [
            'status_keputusan.required' => 'Pilih status seleksi proposal.',
            'status_keputusan.in' => 'Status seleksi harus Didanai atau Tidak Didanai.',
            'catatan_keputusan.required' => 'Catatan penetapan wajib diisi.',
            'catatan_keputusan.string' => 'Catatan penetapan harus berupa teks.',
            'catatan_keputusan.max' => 'Catatan penetapan maksimal 5000 karakter.',
        ]);

        $proposal = DB::transaction(function () use ($request, $id, $validated): Proposal {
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

            if ($validated['status_keputusan'] === 'Didanai') {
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

                $pengesahRole = $proposal->kategori === 'Penelitian'
                    ? 'Wakil Dekan Penelitian'
                    : 'Wakil Dekan 3';

                $pengesahan->update([
                    'status_pengesahan' => 'menunggu_pengesahan',
                    'pengesah_role' => $pengesahRole,
                    'jalur_pengesahan' => $jalur,
                    'dialihkan_pada' => now(),
                ]);
            } else {
                $proposal->pengesahan()->lockForUpdate()->first()?->update([
                    'status_pengesahan' => 'tidak_didanai',
                    'pengesah_role' => null,
                    'jalur_pengesahan' => null,
                    'dialihkan_pada' => null,
                ]);
            }

            $proposal->update([
                'status_progress' => $validated['status_keputusan'] === 'Didanai' ? 4 : 99,
                'status_keputusan' => $validated['status_keputusan'],
                'catatan_keputusan' => $validated['catatan_keputusan'],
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
