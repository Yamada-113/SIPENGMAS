<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Models\User;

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
            'verificationChecklist',
            'penanggungJawab',
            'penanggungJawabHistories' => fn ($query) => $query->latest(),
            'contract',
        ])->findOrFail($id);
        $ketua = (object) [
            'nama' => $detailProposal->user->name ?? '-',
            'peran' => 'Ketua Pengusul',
            'tipe' => 'Ketua',
        ];
        $anggota = collect([$ketua])
            ->merge($detailProposal->anggotaDosen)
            ->merge($detailProposal->anggotaMahasiswa);
        $lampiran = ProposalLampiran::where('proposal_id', $id)->get();
        $penanggungJawabUsers = User::query()
            ->where('role', 'Dosen Penanggung Jawab')
            ->orderBy('name')
            ->get(['id', 'name', 'nidn']);

        return view('admin.admin_detail_proposal', compact(
            'detailProposal',
            'anggota',
            'lampiran',
            'penanggungJawabUsers',
        ));
    }
}
