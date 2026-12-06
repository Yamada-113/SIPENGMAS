<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Models\JenisKegiatan;
use App\Models\Prodi;
use App\Models\Skala;
use App\Models\Skema;

class DosenPengajuanSkemaDanForm extends Controller
{
    public function showSkema()
    {
        $skalaOptions = Skala::active()
            ->orderBy('nama')
            ->pluck('nama');

        return view('dosen.dosen_pengajuan_skema', compact('skalaOptions'));
    }

    public function showForm($year, $skemaId, $role)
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

        return view('dosen.dosen_pengajuan_proposal', [
            'skemaId' => $skemaId,
            'selectedYear' => $year,
            'selectedRole' => $role,
            'namaSkema' => $namaSkema,
            'paguMaksimum' => $paguMaksimum,
            'prodis' => $prodis,
            'dataFakultas' => $dataFakultas,
            'jenisKegiatan' => $jenisKegiatan,
        ]);
    }
}
