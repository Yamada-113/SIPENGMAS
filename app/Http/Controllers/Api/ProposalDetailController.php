<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Support\EvaluationSummary;
use App\Support\ProgressReportStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProposalDetailController extends Controller
{
    public function show(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewDetail', $proposal), 403);

        $proposal->load([
            'identitas',
            'biaya',
            'atribut',
            'skemaRef',
            'user',
            'anggotaDosen',
            'anggotaMahasiswa',
            'penanggungJawab',
            'verificationChecklist',
            'contract',
            'activityDocuments',
            'mediaLinks',
            'lampiran',
        ]);

        $data = [
            'proposal' => $this->proposalData($proposal),
            'status' => $this->statusData($proposal),
            'batas_laporan_kemajuan' => ProgressReportStatus::deadlineFor(
                $proposal,
                Deadline::progressReport()
            )?->toDateString(),
            'batas_laporan_akhir' => Deadline::finalReport()?->deadline_date?->toDateString(),
            'pengusul' => $this->pengusulData($proposal),
            'anggota' => $this->anggotaData($proposal),
            'penanggung_jawab' => $this->penanggungJawabData($proposal),
            'atribut' => $this->atributData($proposal),
            'biaya' => $this->biayaData($proposal),
            'berkas' => $this->berkasData($proposal),
            'kontrak' => $this->kontrakData($proposal),
            'media_links' => $this->mediaLinksData($proposal),
        ];

        if ($request->user()->can('viewEvaluation', $proposal)) {
            $data['evaluasi'] = $this->evaluationData($proposal);
        }

        return response()->json($data);
    }

    public function contract(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewContract', $proposal), 403);

        $proposal->load(['identitas', 'contract.uploader']);

        $contract = $proposal->contract;
        abort_if(! $contract, 404);

        return response()->json([
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
            ],
            'kontrak' => [
                'id' => $contract->id,
                'nomor' => $contract->contract_number,
                'tanggal_kontrak' => $contract->contract_date?->toDateString(),
                'tanggal_unggah' => $contract->created_at,
                'nama_berkas' => $contract->original_name,
                'ukuran_byte' => $contract->file_size,
                'mime' => $contract->mime_type,
                'url_unduh' => route('proposal.contract.show', $proposal),
                'pengunggah' => $contract->uploader ? [
                    'id' => $contract->uploader->id,
                    'nama' => $contract->uploader->name,
                    'role' => $contract->uploader->role,
                ] : null,
            ],
        ]);
    }

    public function evidence(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewEvidence', $proposal), 403);

        $proposal->load([
            'identitas',
            'assignmentLetter.uploader',
            'activityDocuments.uploader',
            'mediaLinks',
        ]);

        return response()->json([
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'kategori' => $proposal->kategori,
            ],
            'surat_tugas' => $this->assignmentLetterData($request, $proposal),
            'dokumentasi' => $this->activityDocumentsData($proposal),
            'video_url' => $proposal->video_url,
            'media_links' => $this->mediaLinksData($proposal),
        ]);
    }

    private function proposalData(Proposal $proposal): array
    {
        return [
            'id' => $proposal->id,
            'judul' => $proposal->identitas?->judul,
            'abstrak' => $proposal->identitas?->abstrak,
            'keyword' => $proposal->identitas?->keyword,
            'kategori' => $proposal->kategori,
            'tahun_pelaksanaan' => $proposal->tahun_pelaksanaan,
            'skala_pelaksanaan' => $proposal->skala_pelaksanaan,
            'periode_kegiatan' => $proposal->identitas?->periode_kegiatan,
            'bidang_fokus' => $proposal->identitas?->bidang_fokus,
            'skema' => $proposal->skemaRef ? [
                'id' => $proposal->skemaRef->id,
                'nama' => $proposal->skemaRef->nama,
                'label' => $proposal->skemaRef->label_dropdown,
            ] : null,
            'submitted_at' => $proposal->submitted_at,
            'video_url' => $proposal->video_url,
            'activity_completed_at' => $proposal->activity_completed_at,
        ];
    }

    private function statusData(Proposal $proposal): array
    {
        return [
            'kode' => $proposal->status_progress,
            'label' => $proposal->status_label,
            'warna' => $proposal->status_color,
            'keputusan' => $proposal->status_keputusan,
            'catatan_keputusan' => $proposal->catatan_keputusan,
            'keputusan_pada' => $proposal->keputusan_pada,
            'verifikasi' => [
                'hasil' => $proposal->verificationChecklist?->hasil,
                'catatan_revisi' => $proposal->verificationChecklist?->catatan_revisi,
                'diperiksa_pada' => $proposal->verificationChecklist?->updated_at,
            ],
        ];
    }

    /**
     * Ringkasan evaluasi dari penanggung jawab yang sedang aktif. Method ini
     * hanya dipanggil untuk pengguna yang lolos policy viewEvaluation.
     */
    private function evaluationData(Proposal $proposal): array
    {
        $evaluation = $proposal->penanggung_jawab_id
            ? $proposal->evaluationChecklists()
                ->with('evaluator')
                ->where('evaluator_id', $proposal->penanggung_jawab_id)
                ->first()
            : null;

        $ringkasan = EvaluationSummary::summarize($evaluation?->checklist_items);

        return [
            'sudah_dievaluasi' => $evaluation !== null,
            'keterangan' => $evaluation ? 'Sudah dievaluasi' : 'Belum dievaluasi',
            'persentase' => $ringkasan['persentase'],
            'ringkasan' => $ringkasan,
            'evaluator' => $evaluation?->evaluator ? [
                'id' => $evaluation->evaluator->id,
                'nama' => $evaluation->evaluator->name,
            ] : null,
            'catatan' => $evaluation?->catatan,
            'dievaluasi_pada' => $evaluation?->updated_at,
        ];
    }

    private function pengusulData(Proposal $proposal): ?array
    {
        if (! $proposal->user) {
            return null;
        }

        return [
            'id' => $proposal->user->id,
            'nama' => $proposal->user->name,
            'nidn' => $proposal->user->nidn,
            'prodi' => $proposal->user->prodi,
            'fakultas' => $proposal->user->fakultas,
        ];
    }

    private function anggotaData(Proposal $proposal): array
    {
        return [
            'dosen' => $proposal->anggotaDosen->map(fn ($anggota): array => [
                'nidn' => $anggota->nidn,
                'nama' => $anggota->nama,
                'fakultas' => $anggota->fakultas,
                'prodi' => $anggota->prodi,
                'peran' => $anggota->peran,
                'disetujui' => (bool) $anggota->is_approved_dosen,
            ])->values()->all(),
            'mahasiswa' => $proposal->anggotaMahasiswa->map(fn ($anggota): array => [
                'npm' => $anggota->npm,
                'nama' => $anggota->nama,
                'prodi' => $anggota->prodi,
                'peran' => $anggota->peran,
            ])->values()->all(),
        ];
    }

    private function penanggungJawabData(Proposal $proposal): ?array
    {
        if (! $proposal->penanggungJawab) {
            return null;
        }

        return [
            'id' => $proposal->penanggungJawab->id,
            'nama' => $proposal->penanggungJawab->name,
            'nidn' => $proposal->penanggungJawab->nidn,
        ];
    }

    private function atributData(Proposal $proposal): ?array
    {
        if (! $proposal->atribut) {
            return null;
        }

        return [
            'rumpun_ilmu' => $proposal->atribut->rumpun_ilmu,
            'nama_institusi_mitra' => $proposal->atribut->nama_institusi_mitra,
            'penanggung_jawab_mitra' => $proposal->atribut->penanggung_jawab_mitra,
            'alamat_mitra' => $proposal->atribut->alamat_mitra,
        ];
    }

    private function biayaData(Proposal $proposal): ?array
    {
        if (! $proposal->biaya) {
            return null;
        }

        return [
            'honor_output' => $proposal->biaya->honor_output,
            'belanja_non_operasional' => $proposal->biaya->belanja_non_operasional,
            'transportasi' => $proposal->biaya->transportasi,
            'lain_lain' => $proposal->biaya->lain_lain,
            'jumlah_tendik' => $proposal->biaya->jumlah_tendik,
            'jumlah_mahasiswa' => $proposal->biaya->jumlah_mahasiswa,
            'total_dana' => $proposal->total_dana,
        ];
    }

    private function berkasData(Proposal $proposal): array
    {
        return [
            'proposal' => $proposal->file_proposal ? [
                'nama' => $proposal->file_proposal_original_name,
                'ukuran_byte' => $proposal->file_proposal_size,
                'mime' => $proposal->file_proposal_mime_type,
                'url_unduh' => route('proposal.file.show', $proposal),
            ] : null,
            'lampiran' => $proposal->lampiran->map(fn ($document): array => [
                'id' => $document->id,
                'kategori' => $document->kategori,
                'judul' => $document->judul,
                'url_unduh' => route('proposal.attachment.show', [$proposal, $document]),
            ])->values()->all(),
            'dokumentasi_kegiatan' => $proposal->activityDocuments->map(fn ($document): array => [
                'id' => $document->id,
                'nama' => $document->original_name,
                'ukuran_byte' => $document->file_size,
                'mime' => $document->mime_type,
                'url_unduh' => request()->user()->can('downloadActivityDocument', $proposal)
                    ? route('dosen.proposal.activity_documents.download', [$proposal, $document])
                    : null,
            ])->values()->all(),
        ];
    }

    private function kontrakData(Proposal $proposal): ?array
    {
        if (! $proposal->contract) {
            return null;
        }

        return [
            'nomor' => $proposal->contract->contract_number,
            'tanggal' => $proposal->contract->contract_date?->toDateString(),
            'tanggal_kontrak' => $proposal->contract->contract_date?->toDateString(),
            'tanggal_unggah' => $proposal->contract->created_at,
            'nama_berkas' => $proposal->contract->original_name,
            'ukuran_byte' => $proposal->contract->file_size,
            'mime' => $proposal->contract->mime_type,
            'url_unduh' => route('proposal.contract.show', $proposal),
        ];
    }

    private function mediaLinksData(Proposal $proposal): array
    {
        return $proposal->mediaLinks
            ->map(fn ($link): array => [
                'id' => $link->id,
                'url' => $link->url,
            ])
            ->values()
            ->all();
    }

    private function assignmentLetterData(Request $request, Proposal $proposal): ?array
    {
        $letter = $proposal->assignmentLetter;
        if (! $letter) {
            return null;
        }

        $canDownload = $request->user()->can('downloadAssignmentLetter', $proposal);

        return [
            'id' => $letter->id,
            'nama_berkas' => $letter->original_name,
            'ukuran_byte' => $letter->file_size,
            'mime' => $letter->mime_type,
            'tanggal_unggah' => $letter->created_at,
            'url_unduh' => $canDownload ? route('dosen.proposal.assignment_letter.download', $proposal) : null,
            'pengunggah' => $letter->uploader ? [
                'id' => $letter->uploader->id,
                'nama' => $letter->uploader->name,
                'role' => $letter->uploader->role,
            ] : null,
        ];
    }

    private function activityDocumentsData(Proposal $proposal): array
    {
        return $proposal->activityDocuments
            ->sortBy('id')
            ->map(fn ($document): array => [
                'id' => $document->id,
                'nama_berkas' => $document->original_name,
                'ukuran_byte' => $document->file_size,
                'mime' => $document->mime_type,
                'tanggal_unggah' => $document->created_at,
                'pengunggah' => $document->uploader ? [
                    'id' => $document->uploader->id,
                    'nama' => $document->uploader->name,
                    'role' => $document->uploader->role,
                ] : null,
            ])
            ->values()
            ->all();
    }
}
