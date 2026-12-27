<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Models\JenisKegiatan;
use App\Models\Prodi;
use App\Models\Skala;
use App\Models\Skema;
use App\Services\ReportArrearsService;
use Illuminate\Http\Request;

class DosenPengajuanSkemaDanForm extends Controller
{
    public function showSkema(Request $request)
    {
        $skalaOptions = Skala::active()
            ->orderBy('nama')
            ->pluck('nama');
        $kategori = $request->query('kategori') === 'Penelitian' ? 'Penelitian' : 'Pengabdian';

        return view('dosen.dosen_pengajuan_skema', compact('skalaOptions', 'kategori'));
    }

    public function showForm(Request $request, $year, $skemaId, $role)
    {
        $dataFakultas = Fakultas::query()
            ->select(['id', 'nama'])
            ->with(['prodis:id,fakultas_id,nama'])
            ->get();
        $skema = Skema::query()
            ->select(['id', 'nama', 'pagu_maksimum'])
            ->where('is_active', true)
            ->whereHas('skala', fn ($query) => $query->where('is_active', true))
            ->findOrFail($skemaId);
        $namaSkema = $skema->nama;
        $paguMaksimum = $skema->pagu_maksimum;
        $prodis = Prodi::query()->get(['nama']);
        $jenisKegiatan = JenisKegiatan::active()->orderBy('nama')->get(['id', 'nama']);
        $kategori = $request->query('kategori') === 'Penelitian' ? 'Penelitian' : 'Pengabdian';
        $reportWarnings = ReportArrearsService::forUser($request->user()?->id);
        $reportWarningMessages = array_column($reportWarnings, 'message');

        return view('dosen.dosen_pengajuan_proposal', [
            'skemaId' => $skemaId,
            'selectedYear' => $year,
            'selectedRole' => $role,
            'namaSkema' => $namaSkema,
            'paguMaksimum' => $paguMaksimum,
            'prodis' => $prodis,
            'dataFakultas' => $dataFakultas,
            'jenisKegiatan' => $jenisKegiatan,
            'kategori' => $kategori,
            'reportWarnings' => $reportWarnings,
            'reportWarningMessages' => $reportWarningMessages,
            'tanggunganLaporan' => $reportWarnings,
            'peringatanLaporan' => $reportWarnings,
        ]);
    }
}
