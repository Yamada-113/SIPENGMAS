<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalLampiran;

class AdminDetailProposalController extends Controller
{
    public function show($id)
    {
        $detailProposal = Proposal::with([
            'identitas',
            'biaya',
            'atribut',
            'user',
            'anggotaDosen',
            'anggotaMahasiswa',
            'members',
            'verificationChecklist',
            'contract',
        ])->findOrFail($id);
        $ketua = (object) [
            'nama' => $detailProposal->user->name ?? '-',
            'peran' => 'Ketua Pengusul',
            'tipe' => 'Ketua',
        ];
        $anggotaNonDosen = $detailProposal->members->map(fn ($member) => (object) [
            'nama' => $member->nama,
            'instansi' => $member->instansi,
            'peran' => $member->peran,
            'tipe' => 'Non-Dosen',
        ]);
        $anggota = collect([$ketua])
            ->merge($detailProposal->anggotaDosen)
            ->merge($detailProposal->anggotaMahasiswa)
            ->merge($anggotaNonDosen);
        $lampiran = ProposalLampiran::where('proposal_id', $id)->get();

        return view('admin.admin_detail_proposal', compact(
            'detailProposal',
            'anggota',
            'lampiran',
        ));
    }
}
