<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JenisKegiatan;
use App\Models\Proposal;
use App\Models\ProposalCoreAnggotaDosen;
use App\Models\ProposalCoreAnggotaMahasiswa;
use App\Models\ProposalCoreAtribut;
use App\Models\ProposalCoreBiaya;
use App\Models\ProposalCorePengesahan;
use App\Models\ProposalCoreUraian;
use App\Models\ProposalMember;
use App\Models\Skala;
use App\Models\Skema;
use App\Services\MahasiswaDirectoryService;
use App\Services\NotificationFlowService;
use App\Services\ReportArrearsService;
use App\Support\PdfSignature;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DosenPengajuanProposalController extends Controller
{
    public function store(Request $request, MahasiswaDirectoryService $directory)
    {
        $input = $request->all();
        if (! array_key_exists('skema_id', $input) && array_key_exists('skema', $input)) {
            $request->merge(['skema_id' => $input['skema']]);
        }

        // Kompatibilitas nama field anggota non-dosen dari berbagai frontend.
        if (! array_key_exists('anggota_non_dosen', $input)) {
            foreach (['non_dosen_members', 'anggota_lain', 'anggota_masyarakat'] as $alias) {
                if (array_key_exists($alias, $input)) {
                    $request->merge(['anggota_non_dosen' => $input[$alias]]);
                    break;
                }
            }
        }

        $nonDosenInput = $request->input('anggota_non_dosen');
        if (is_array($nonDosenInput)
            && (array_key_exists('nama', $nonDosenInput)
                || array_key_exists('instansi', $nonDosenInput)
                || array_key_exists('peran', $nonDosenInput))) {
            $request->merge(['anggota_non_dosen' => [$nonDosenInput]]);
        }

        $reportWarnings = ReportArrearsService::forUser(Auth::id());

        $validated = $request->validate([
            'tahun_pelaksanaan' => 'required|integer|min:2019|max:2100',
            'skala_pelaksanaan' => [
                'required',
                'string',
                'max:50',
                Rule::exists('skalas', 'nama')->where('is_active', true),
            ],
            'skema_id' => [
                'required',
                'integer',
                Rule::exists('skemas', 'id')
                    ->where('is_active', true)
                    ->where('skala_id', Skala::active()
                        ->where('nama', $request->input('skala_pelaksanaan'))
                        ->value('id') ?? 0),
            ],
            'kategori' => ['required', 'in:Penelitian,Pengabdian'],
            'file_proposal' => ['required', 'file', 'mimetypes:application/pdf', 'mimes:pdf', 'max:10240'],
            'judul' => 'required|string|max:300',
            'abstrak' => 'required|string|max:500',
            'keyword' => 'required|string|max:150',
            'periode_kegiatan' => 'required|integer',
            'jenis_kegiatan_id' => [
                'required',
                'integer',
                Rule::exists('jenis_kegiatans', 'id')->where('is_active', true),
            ],
            'bidang_fokus' => 'required|string|max:50',
            'rumpun_ilmu' => 'required|string|max:50',
            'nama_institusi_mitra' => 'required|string|max:50',
            'penanggung_jawab_mitra' => 'nullable|string|max:50',
            'alamat_mitra' => 'required|string|max:250',
            // 'objek_pengabdian' => 'required|string|max:50',
            // 'instansi_terlibat' => 'nullable|string|max:50',
            // 'lokasi_pengabdian' => 'required|string|max:250',
            // 'temuan_ditargetkan' => 'required|string|max:50',
            'anggota_dosen' => 'required|array|min:1',
            'anggota_dosen.*.nidn' => 'required|string|max:20',
            'anggota_dosen.*.nama' => 'required|string|max:100',
            'anggota_dosen.*.prodi_dosen' => 'required|string|max:100',
            'anggota_dosen.*.fakultas_dosen' => 'required|string|max:100',
            'anggota_dosen.*.peran' => 'required|string|max:50',
            'anggota_mhs' => 'required|array|min:1',
            'anggota_mhs.*.npm' => ['required', 'string', 'regex:/^\d{10}$/', 'distinct'],
            'anggota_mhs.*.nama' => 'nullable|string|max:100',
            'anggota_mhs.*.prodi' => 'required|string|max:100',
            'anggota_mhs.*.peran' => 'required|string|max:50',
            'anggota_non_dosen' => 'nullable|array',
            'anggota_non_dosen.*.nama' => 'required|string|max:100',
            'anggota_non_dosen.*.instansi' => 'required|string|max:100',
            'anggota_non_dosen.*.peran' => 'required|string|max:50',
            'anggota_non_dosen.*.jenis' => ['sometimes', Rule::in(['non_dosen'])],
            'honor' => ['required', 'string', 'regex:/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/'],
            'biaya_inovasi' => ['required', 'string', 'regex:/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/'],
            // 'bahan_habis_pakai' => 'required|string',
            'perjalanan_transportasi' => ['required', 'string', 'regex:/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/'],
            'luaran' => ['required', 'string', 'regex:/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/'],
            'kota_pengesahan' => 'required|string|max:20',
            'mengetahui_jabatan' => 'required|string|max:50',
            'mengetahui_nama' => 'required|string|max:100',
            'mengetahui_nip' => 'required|string|max:20',
            'menyetujui_jabatan' => 'required|string|max:50',
            'menyetujui_nama' => 'required|string|max:100',
            'menyetujui_nip' => 'required|string|max:20',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'anggota_mhs.required' => 'Minimal 1 anggota mahasiswa wajib ditambahkan',
            'string' => 'Kolom :attribute harus berupa teks.',
            'integer' => 'Kolom :attribute harus berupa angka bulat.',
            'array' => 'Data :attribute tidak valid.',
            'anggota_mhs.min' => 'Minimal 1 anggota mahasiswa wajib ditambahkan',
            'min.array' => 'Tambahkan minimal :min :attribute.',
            'min.numeric' => 'Nilai :attribute minimal :min.',
            'max.string' => 'Panjang kolom :attribute maksimal :max karakter.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',
            'max.numeric' => 'Nilai :attribute maksimal :max.',
            'file' => ':attribute tidak valid.',
            'uploaded' => ':attribute gagal diunggah. Silakan coba kembali.',
            'mimes' => 'Format :attribute harus berupa: :values.',
            'exists' => 'Pilihan :attribute tidak valid atau sudah tidak aktif.',
            'regex' => 'NPM anggota mahasiswa harus terdiri dari tepat 10 digit angka.',
            'distinct' => 'NPM anggota mahasiswa tidak boleh duplikat dalam satu proposal.',
            'file_proposal.required' => 'Berkas proposal wajib diunggah.',
            'file_proposal.file' => 'Berkas proposal tidak valid.',
            'file_proposal.mimetypes' => 'Berkas proposal harus berupa PDF yang valid.',
            'file_proposal.mimes' => 'Format berkas proposal harus PDF.',
            'file_proposal.max' => 'Ukuran berkas proposal maksimal 10 MB.',
            'honor.regex' => 'Format nominal anggaran honor tidak valid.',
            'biaya_inovasi.regex' => 'Format nominal biaya inovasi tidak valid.',
            'perjalanan_transportasi.regex' => 'Format nominal biaya perjalanan atau transportasi tidak valid.',
            'luaran.regex' => 'Format nominal biaya luaran tidak valid.',
        ], [
            'tahun_pelaksanaan' => 'tahun pelaksanaan',
            'skala_pelaksanaan' => 'skala pelaksanaan',
            'skema_id' => 'skema',
            'file_proposal' => 'berkas proposal',
            'judul' => 'judul',
            'abstrak' => 'abstrak',
            'keyword' => 'keyword',
            'periode_kegiatan' => 'periode kegiatan',
            'jenis_kegiatan_id' => 'jenis kegiatan',
            'bidang_fokus' => 'bidang fokus',
            'rumpun_ilmu' => 'rumpun ilmu',
            'nama_institusi_mitra' => 'nama institusi mitra',
            'penanggung_jawab_mitra' => 'penanggung jawab mitra',
            'alamat_mitra' => 'alamat mitra',
            'anggota_dosen' => 'anggota dosen',
            'anggota_dosen.*.nidn' => 'NIP anggota dosen',
            'anggota_dosen.*.nama' => 'nama anggota dosen',
            'anggota_dosen.*.prodi_dosen' => 'program studi anggota dosen',
            'anggota_dosen.*.fakultas_dosen' => 'fakultas anggota dosen',
            'anggota_dosen.*.peran' => 'peran anggota dosen',
            'anggota_mhs' => 'anggota mahasiswa',
            'anggota_mhs.*.npm' => 'NPM anggota mahasiswa',
            'anggota_mhs.*.nama' => 'nama anggota mahasiswa',
            'anggota_mhs.*.prodi' => 'program studi anggota mahasiswa',
            'anggota_mhs.*.peran' => 'peran anggota mahasiswa',
            'anggota_non_dosen' => 'anggota non-dosen',
            'anggota_non_dosen.*.nama' => 'nama anggota non-dosen',
            'anggota_non_dosen.*.instansi' => 'instansi anggota non-dosen',
            'anggota_non_dosen.*.peran' => 'peran anggota non-dosen',
            'anggota_non_dosen.*.jenis' => 'jenis anggota non-dosen',
            'honor' => 'honor',
            'biaya_inovasi' => 'biaya inovasi',
            'perjalanan_transportasi' => 'biaya perjalanan atau transportasi',
            'luaran' => 'biaya luaran',
            'kota_pengesahan' => 'kota pengesahan',
            'mengetahui_jabatan' => 'jabatan pihak yang mengetahui',
            'mengetahui_nama' => 'nama pihak yang mengetahui',
            'mengetahui_nip' => 'NIP pihak yang mengetahui',
            'menyetujui_jabatan' => 'jabatan pihak yang menyetujui',
            'menyetujui_nama' => 'nama pihak yang menyetujui',
            'menyetujui_nip' => 'NIP pihak yang menyetujui',
        ]);

        if (! PdfSignature::isValid($request->file('file_proposal'))) {
            throw ValidationException::withMessages([
                'file_proposal' => 'Berkas proposal harus berupa PDF yang valid.',
            ]);
        }

        $maximumBudget = (int) Skema::query()
            ->whereKey($validated['skema_id'])
            ->value('pagu_maksimum');
        $totalBudget = 0;
        foreach (['honor', 'biaya_inovasi', 'perjalanan_transportasi', 'luaran'] as $budgetField) {
            $amount = ltrim(str_replace('.', '', $validated[$budgetField]), '0');
            $amount = $amount === '' ? '0' : $amount;
            $maximumBudgetString = (string) $maximumBudget;

            if (
                strlen($amount) > strlen($maximumBudgetString)
                || (strlen($amount) === strlen($maximumBudgetString) && strcmp($amount, $maximumBudgetString) > 0)
            ) {
                $this->throwBudgetLimitValidation($maximumBudget);
            }

            $amount = (int) $amount;
            if ($amount > $maximumBudget - $totalBudget) {
                $this->throwBudgetLimitValidation($maximumBudget);
            }

            $totalBudget += $amount;
        }

        try {
            $students = $directory->findByNpm(array_column($validated['anggota_mhs'], 'npm'));
        } catch (Exception $e) {
            Log::error('Gagal memvalidasi NPM mahasiswa melalui LDAP: '.$e->getMessage());
            $errorMessage = 'Server direktori LDAP sedang tidak dapat dihubungi. Coba kembali beberapa saat lagi.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 503);
            }

            return back()->withInput()->with('error', $errorMessage);
        }

        $npmErrors = [];
        foreach ($validated['anggota_mhs'] as $index => &$member) {
            $npm = $member['npm'];
            if (! isset($students[$npm])) {
                $npmErrors["anggota_mhs.$index.npm"] = 'NPM tidak ditemukan pada data direktori mahasiswa.';

                continue;
            }

            $member['nama'] = $students[$npm];
        }
        unset($member);

        if ($npmErrors !== []) {
            throw ValidationException::withMessages($npmErrors);
        }

        $filePath = null;

        try {
            DB::beginTransaction();

            $file = $request->file('file_proposal');
            $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
            $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?: 'proposal.pdf';
            $originalName = mb_substr($originalName, 0, 255);
            $filePath = $file->store('proposal_files', 'local');
            if ($filePath === false) {
                throw new \RuntimeException('Gagal menyimpan berkas proposal.');
            }

            $proposal = Proposal::create([
                'user_id' => Auth::id(),
                'tahun_pelaksanaan' => $request->tahun_pelaksanaan,
                'skala_pelaksanaan' => $request->skala_pelaksanaan,
                'skema' => $validated['skema_id'],
                'kategori' => $validated['kategori'],
                'status_progress' => 1,
                'submitted_at' => now(),
                'file_proposal' => $filePath,
                'file_proposal_original_name' => $originalName,
                'file_proposal_size' => $file->getSize(),
                'file_proposal_mime_type' => $file->getMimeType(),
            ]);

            $jenisKegiatan = JenisKegiatan::active()->findOrFail($validated['jenis_kegiatan_id']);

            $proposal->identitas()->create([
                'judul' => $validated['judul'],
                'abstrak' => $validated['abstrak'],
                'keyword' => $validated['keyword'],
                'periode_kegiatan' => $validated['periode_kegiatan'],
                'bidang_fokus' => $validated['bidang_fokus'],
                'jenis_kegiatan_id' => $jenisKegiatan->id,
                'jenis_kegiatan_nama' => $jenisKegiatan->nama,
            ]);

            ProposalCoreAtribut::create([
                'proposal_id' => $proposal->id,
                'rumpun_ilmu' => $validated['rumpun_ilmu'],
                'nama_institusi_mitra' => $validated['nama_institusi_mitra'],
                'penanggung_jawab_mitra' => $validated['penanggung_jawab_mitra'] ?? null,
                'alamat_mitra' => $validated['alamat_mitra'],
            ]);

            // ProposalCoreUraian::create(array_merge(['proposal_id' => $proposal->id], $request->only(['objek_pengabdian', 'instansi_terlibat', 'lokasi_pengabdian', 'temuan_ditargetkan'])));

            $listAnggotaBerhasilDisimpan = [];
            foreach ($validated['anggota_dosen'] as $item) {
                $anggotaBaru = ProposalCoreAnggotaDosen::create([
                    'proposal_id' => $proposal->id,
                    'nidn' => $item['nidn'],
                    'nama' => $item['nama'],
                    'fakultas' => $item['fakultas_dosen'],
                    'prodi' => $item['prodi_dosen'],
                    'peran' => $item['peran'],
                    'is_approved_dosen' => 0,
                ]);
                $listAnggotaBerhasilDisimpan[] = $anggotaBaru;
            }

            $mhsData = [];
            foreach ($validated['anggota_mhs'] as $item) {
                $mhsData[] = [
                    'proposal_id' => $proposal->id,
                    'npm' => $item['npm'],
                    'nama' => $item['nama'],
                    'prodi' => $item['prodi'],
                    'peran' => $item['peran'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            ProposalCoreAnggotaMahasiswa::insert($mhsData);

            foreach (($validated['anggota_non_dosen'] ?? []) as $item) {
                ProposalMember::create([
                    'proposal_id' => $proposal->id,
                    'jenis' => 'non_dosen',
                    'nama' => trim($item['nama']),
                    'instansi' => trim($item['instansi']),
                    'peran' => trim($item['peran']),
                ]);
            }

            ProposalCoreBiaya::create([
                'proposal_id' => $proposal->id,
                'honor_output' => (int) str_replace(['.', ','], '', $validated['honor']),
                'belanja_non_operasional' => (int) str_replace(['.', ','], '', $validated['biaya_inovasi']),
                // 'bahan_habis_pakai' => (int) str_replace(['.', ','], '', $request->bahan_habis_pakai),
                'transportasi' => (int) str_replace(['.', ','], '', $validated['perjalanan_transportasi']),
                'lain_lain' => (int) str_replace(['.', ','], '', $validated['luaran']),
                'jumlah_tendik' => (int) str_replace(['.', ','], '', $request->jumlah_tendik ?? 0),
                'jumlah_mahasiswa' => (int) str_replace(['.', ','], '', $request->jumlah_mahasiswa ?? 0),
            ]);

            ProposalCorePengesahan::create([
                'proposal_id' => $proposal->id,
                'kota' => $validated['kota_pengesahan'],
                'jabatan_mengetahui' => $validated['mengetahui_jabatan'],
                'nama_mengetahui' => $validated['mengetahui_nama'],
                'nip_mengetahui' => $validated['mengetahui_nip'],
                'jabatan_menyetujui' => $validated['menyetujui_jabatan'],
                'nama_menyetujui' => $validated['menyetujui_nama'],
                'nip_menyetujui' => $validated['menyetujui_nip'],
            ]);

            DB::commit();

            try {
                NotificationFlowService::sendInvitation($listAnggotaBerhasilDisimpan, $proposal);
            } catch (Exception $notifError) {
                Log::error('Gagal kirim notifikasi: '.$notifError->getMessage());
            }

            $successMessage = 'Proposal berhasil disimpan! Undangan telah dikirim ke anggota.';
            $reportWarningMessages = array_column($reportWarnings, 'message');
            $warningMessage = $reportWarningMessages !== []
                ? implode(' ', $reportWarningMessages)
                : null;

            if ($request->expectsJson()) {
                session()->flash('success', $successMessage);
                if ($warningMessage !== null) {
                    session()->flash('warning', $warningMessage);
                }

                return response()->json([
                    'success' => true,
                    'redirect' => $validated['kategori'] === 'Penelitian'
                        ? route('dosen.penelitian')
                        : route('dosen.pengabdian'),
                    'warnings' => $reportWarningMessages,
                    'peringatan' => $reportWarningMessages,
                    'report_warnings' => $reportWarningMessages,
                    'warning_details' => $reportWarnings,
                    'peringatan_detail' => $reportWarnings,
                    'tanggungan_laporan' => $reportWarnings,
                    'warning' => $warningMessage,
                ]);
            }

            $redirectRoute = $validated['kategori'] === 'Penelitian'
                ? 'dosen.penelitian'
                : 'dosen.pengabdian';

            $redirect = redirect()->route($redirectRoute)
                ->with('success', $successMessage)
                ->with('report_warnings', $reportWarnings);

            if ($warningMessage !== null) {
                $redirect->with('warning', $warningMessage);
            }

            return $redirect;
        } catch (Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            Log::error('Gagal simpan proposal: '.$e->getMessage());

            $errorMessage = 'Pengajuan belum tersimpan karena terjadi kesalahan. Data formulir tetap tersedia; silakan coba lagi.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 500);
            }

            return back()->withInput()->with('error', $errorMessage);
        }
    }

    private function throwBudgetLimitValidation(int $maximumBudget): never
    {
        $formattedMaximum = number_format($maximumBudget, 0, ',', '.');

        throw ValidationException::withMessages([
            'honor' => ["Total anggaran proposal tidak boleh melebihi pagu maksimum Rp{$formattedMaximum}."],
        ]);
    }
}
